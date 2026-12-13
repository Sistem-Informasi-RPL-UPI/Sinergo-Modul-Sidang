<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use App\Services\KaprodiPortalRepository;
use App\Services\KaprodiWorkspaceState;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PlottingController extends Controller
{
    public function index(Request $request, KaprodiPortalRepository $repository): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $stage = (string) $request->query('stage', 'all');
        if (! in_array($stage, ['all', 'sempro', 'kelayakan', 'sidang-akhir'], true)) {
            $stage = 'all';
        }
        $search = trim((string) $request->query('q', ''));

        $allItems = $repository->getPlottingItems($request);
        $lecturerLoads = KaprodiWorkspaceState::calculateLecturerLoads(
            $allItems,
            $repository->lecturersCatalog($request)
        );

        $filtered = $allItems;
        if ($stage !== 'all') {
            $filtered = array_values(array_filter(
                $filtered,
                fn (array $item): bool => $item['stage'] === $stage
            ));
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = array_values(array_filter(
                $filtered,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Kaprodi/Plotting/Index', [
            'kaprodi' => $kaprodi,
            'items' => $filtered,
            'lecturerLoads' => $lecturerLoads,
            'stage' => $stage,
            'search' => $search,
        ]);
    }

    public function verify(Request $request, string $stage, string $nim, KaprodiPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'note.required' => 'Catatan verifikasi berkas wajib diisi.',
            'note.min' => 'Catatan verifikasi berkas minimal 5 karakter.',
            'note.max' => 'Catatan verifikasi berkas maksimal 1000 karakter.',
        ]);

        $repository->verifyRegistration(
            $request,
            $stage,
            $nim,
            (string) $validated['decision'],
            (string) $validated['note']
        );

        $message = $validated['decision'] === 'approved'
            ? 'Berkas pendaftaran terverifikasi dan siap untuk plotting dewan penguji.'
            : 'Pendaftaran dikembalikan kepada mahasiswa untuk melengkapi berkas.';

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => $stage])
            ->with('success', $message);
    }

    public function assignBoard(Request $request, string $stage, string $nim, KaprodiPortalRepository $repository): RedirectResponse
    {
        $lecturerNames = array_map(
            fn (array $lecturer): string => $lecturer['name'],
            $repository->lecturersCatalog($request)
        );

        $rules = [
            'examiner_1' => ['required', Rule::in($lecturerNames)],
            'examiner_2' => ['required', Rule::in($lecturerNames)],
            'supervisor_1' => ['nullable', Rule::in($lecturerNames)],
            'supervisor_2' => ['nullable', Rule::in($lecturerNames)],
        ];

        if ($stage !== 'sempro') {
            $rules['examiner_3'] = ['required', Rule::in($lecturerNames)];
        }

        $validated = $request->validate($rules, [
            'examiner_1.required' => 'Dewan Penguji I wajib dipilih.',
            'examiner_2.required' => 'Dewan Penguji II wajib dipilih.',
            'examiner_3.required' => 'Dewan Penguji III wajib dipilih.',
        ]);

        $items = $repository->getPlottingItems($request);
        $target = null;
        foreach ($items as $item) {
            if ($item['stage'] === $stage && $item['nim'] === $nim) {
                $target = $item;
                break;
            }
        }

        if ($target === null) {
            abort(404);
        }

        $supervisors = $target['supervisors'];

        if (! empty($validated['supervisor_1']) && ! empty($validated['supervisor_2'])) {
            if ($validated['supervisor_1'] === $validated['supervisor_2']) {
                throw ValidationException::withMessages([
                    'supervisors' => 'Pembimbing I dan Pembimbing II harus dua dosen yang berbeda.',
                ]);
            }
            $supervisors = [$validated['supervisor_1'], $validated['supervisor_2']];
        }

        $examiners = $stage === 'sempro'
            ? [$validated['examiner_1'], $validated['examiner_2']]
            : [$validated['examiner_1'], $validated['examiner_2'], $validated['examiner_3']];

        if (count(array_unique($examiners)) !== count($examiners)) {
            throw ValidationException::withMessages([
                'examiners' => 'Setiap kursi Dewan Penguji wajib diisi oleh dosen yang berbeda (tidak boleh duplikat).',
            ]);
        }

        $conflicts = array_values(array_intersect($examiners, $supervisors));
        if (count($conflicts) > 0) {
            $conflictNames = implode(', ', $conflicts);
            throw ValidationException::withMessages([
                'examiners' => "Dosen Pembimbing ({$conflictNames}) tidak diperbolehkan menjadi Dewan Penguji untuk mahasiswa yang sama.",
            ]);
        }

        $studentName = $repository->assignBoard($request, $stage, $nim, $supervisors, $examiners);

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => $stage])
            ->with('success', "Dewan Penguji untuk {$studentName} berhasil ditetapkan.");
    }

    public function assignSupervisors(Request $request, string $nim, KaprodiPortalRepository $repository): RedirectResponse
    {
        $lecturerNames = array_map(
            fn (array $lecturer): string => $lecturer['name'],
            $repository->lecturersCatalog($request)
        );

        $validated = $request->validate([
            'supervisor_1' => ['required', Rule::in($lecturerNames)],
            'supervisor_2' => ['required', Rule::in($lecturerNames)],
            'sk_number' => ['required', 'string', 'min:5', 'max:100'],
        ], [
            'supervisor_1.required' => 'Pembimbing I wajib dipilih.',
            'supervisor_2.required' => 'Pembimbing II wajib dipilih.',
            'sk_number.required' => 'Nomor SK Pembimbing wajib diisi.',
            'sk_number.min' => 'Nomor SK Pembimbing minimal 5 karakter.',
            'sk_number.max' => 'Nomor SK Pembimbing maksimal 100 karakter.',
        ]);

        if ($validated['supervisor_1'] === $validated['supervisor_2']) {
            throw ValidationException::withMessages([
                'supervisors' => 'Pembimbing I dan Pembimbing II harus dua dosen yang berbeda.',
            ]);
        }

        $studentName = $repository->assignSupervisors(
            $request,
            $nim,
            (string) $validated['supervisor_1'],
            (string) $validated['supervisor_2'],
            (string) $validated['sk_number']
        );

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => 'sempro'])
            ->with('success', "Pembimbing I & II beserta {$validated['sk_number']} untuk {$studentName} berhasil diterbitkan.");
    }

    public function document(
        Request $request,
        string $stage,
        string $nim,
        string $docKey,
        KaprodiPortalRepository $repository
    ): SymfonyResponse {
        $resolved = $repository->resolvePlottingDocument($request, $stage, $nim, $docKey);
        if ($resolved === null) {
            abort(404);
        }

        if (! empty($resolved['binary'])) {
            $safeFilename = FilenameSanitizer::sanitize($resolved['downloadName'], 'Dokumen_Pendaftaran.docx');

            return response($resolved['binary'], 200, [
                'Content-Type' => $resolved['mime'] ?? 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $inline = $request->boolean('inline');
        if ($resolved['path'] !== null) {
            return app(UploadStorageService::class)->serve(
                $resolved['path'],
                $resolved['downloadName'],
                $inline
            );
        }

        $content = DosenWorkspaceState::buildRtfDocument($resolved['fallbackTitle'], $resolved['fallbackLines']);
        $safeFilename = FilenameSanitizer::sanitize($resolved['downloadName'], 'Dokumen_Pendaftaran.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
