<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\KaprodiPortalRepository;
use App\Services\KaprodiWorkspaceState;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StudentManagementController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const ARCHIVE_STAGES = ['sempro', 'kelayakan', 'sidang-akhir'];

    public function index(Request $request, KaprodiPortalRepository $repository): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $students = $repository->getManagedStudents($request);
        $lecturers = $repository->lecturersCatalog($request);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'fast_track', 'normal'], true)) {
            $filter = 'all';
        }

        $filtered = $students;
        if ($filter === 'fast_track') {
            $filtered = array_values(array_filter(
                $filtered,
                static fn (array $item): bool => ! empty($item['fastTrackStage'])
            ));
        } elseif ($filter === 'normal') {
            $filtered = array_values(array_filter(
                $filtered,
                static fn (array $item): bool => empty($item['fastTrackStage'])
            ));
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = array_values(array_filter(
                $filtered,
                static fn (array $item): bool => str_contains(mb_strtolower((string) $item['name']), $needle)
                    || str_contains(mb_strtolower((string) $item['nim']), $needle)
                    || str_contains(mb_strtolower((string) ($item['title'] ?? '')), $needle)
            ));
        }

        $fastTrackCount = count(array_filter($students, static fn (array $item): bool => ! empty($item['fastTrackStage'])));
        $missingArchiveCount = 0;
        foreach ($students as $student) {
            foreach ($student['archives'] ?? [] as $archive) {
                if (empty($archive['uploaded'])) {
                    $missingArchiveCount++;
                    break;
                }
            }
        }

        return Inertia::render('Kaprodi/Mahasiswa/Index', [
            'kaprodi' => $kaprodi,
            'students' => $filtered,
            'lecturers' => $lecturers,
            'filter' => $filter,
            'search' => $search,
            'summary' => [
                'totalStudents' => count($students),
                'fastTrackCount' => $fastTrackCount,
                'pendingArchivesCount' => $missingArchiveCount,
            ],
        ]);
    }

    public function updatePlacement(Request $request, string $nim, KaprodiPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'fast_track_stage' => ['nullable', 'string', Rule::in(['sempro', 'kelayakan', 'sidang-akhir', 'yudisium'])],
            'fast_track_note' => ['nullable', 'string', 'max:500'],
            'title' => ['nullable', 'string', 'max:255'],
            'supervisor_1' => ['nullable', 'string', 'max:150'],
            'supervisor_2' => [
                'nullable',
                'string',
                'max:150',
                Rule::when(
                    filled($request->input('supervisor_1')) && filled($request->input('supervisor_2')),
                    ['different:supervisor_1']
                ),
            ],
            'supervisor_sk_number' => ['nullable', 'string', 'max:120'],
        ], [
            'fast_track_stage.in' => 'Tahap penempatan fast-track tidak valid.',
            'supervisor_2.different' => 'Pembimbing 1 dan Pembimbing 2 harus merupakan dosen yang berbeda.',
        ]);

        $studentName = $repository->updateStudentPlacement($request, $nim, [
            'fast_track_stage' => $validated['fast_track_stage'] ?? null,
            'fast_track_note' => $validated['fast_track_note'] ?? null,
            'title' => $validated['title'] ?? null,
            'supervisor_1' => $validated['supervisor_1'] ?? null,
            'supervisor_2' => $validated['supervisor_2'] ?? null,
            'supervisor_sk_number' => $validated['supervisor_sk_number'] ?? null,
        ]);

        return redirect()
            ->route('kaprodi.mahasiswa.index')
            ->with('success', "Penempatan tahap & pembimbing untuk {$studentName} ({$nim}) berhasil diperbarui.");
    }

    public function downloadArchive(
        Request $request,
        string $nim,
        string $stage,
        KaprodiPortalRepository $repository
    ): SymfonyResponse {
        if (! in_array($stage, self::ARCHIVE_STAGES, true)) {
            abort(404);
        }

        $archive = $repository->findStudentLegacyArchive($request, $nim, $stage);
        if ($archive === null || empty($archive['storedPath'])) {
            abort(404);
        }

        $path = (string) $archive['storedPath'];
        $safeName = FilenameSanitizer::sanitize(
            (string) ($archive['fileName'] ?? "arsip-{$nim}-{$stage}.pdf"),
            "arsip-{$nim}-{$stage}.pdf"
        );

        return app(UploadStorageService::class)->download($path, $safeName);
    }
}
