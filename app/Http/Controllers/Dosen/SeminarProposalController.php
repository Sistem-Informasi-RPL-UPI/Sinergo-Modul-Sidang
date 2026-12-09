<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SeminarProposalController extends Controller
{
    public function index(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $assignments = $isEmptyPreview
            ? []
            : $repository->getStageAssignments($request, 'sempro');

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $assignments = array_values(array_filter(
                $assignments,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Pengujian/SeminarProposal/Index', [
            'lecturer' => $lecturer,
            'assignments' => $assignments,
            'search' => $search,
            'isEmptyState' => $isEmptyPreview,
        ]);
    }

    public function show(Request $request, string $nim, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $assignment = $this->findAssignmentOrFail($request, $nim, $repository);

        return Inertia::render('Dosen/Pengujian/SeminarProposal/Show', [
            'lecturer' => $lecturer,
            'assignment' => $assignment,
        ]);
    }

    public function storeEvaluation(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $this->findAssignmentOrFail($request, $nim, $repository);

        $validated = $request->validate([
            'relevance' => ['required', 'numeric', 'min:0', 'max:100'],
            'problem_analysis' => ['required', 'numeric', 'min:0', 'max:100'],
            'literature_gap' => ['required', 'numeric', 'min:0', 'max:100'],
            'methodology' => ['required', 'numeric', 'min:0', 'max:100'],
            'writing_quality' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['required', 'string', 'min:10', 'max:3500'],
            'decision' => ['required', 'in:pass_no_revision,pass_with_revision,fail_reapply'],
        ], [
            'note.required' => 'Catatan kritis & rekomendasi perbaikan wajib diisi.',
            'decision.required' => 'Keputusan rekomendasi kelayakan wajib dipilih.',
        ]);

        $scores = [
            'relevance' => round((float) $validated['relevance'], 2),
            'problemAnalysis' => round((float) $validated['problem_analysis'], 2),
            'literatureGap' => round((float) $validated['literature_gap'], 2),
            'methodology' => round((float) $validated['methodology'], 2),
            'writingQuality' => round((float) $validated['writing_quality'], 2),
        ];
        $finalScore = DosenWorkspaceState::calculateSemproScore($scores);

        $repository->storeSemproEvaluation(
            $request,
            $nim,
            $scores,
            $finalScore,
            (string) $validated['note'],
            (string) $validated['decision']
        );

        return redirect()
            ->route('dosen.pengujian.sempro.show', ['nim' => $nim])
            ->with('success', 'Penilaian Desk Evaluation Seminar Proposal berhasil disimpan dan dikunci.');
    }

    public function verifyRevision(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $assignment = $this->findAssignmentOrFail($request, $nim, $repository);

        if ($assignment['revision'] === null) {
            abort(404);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'lecturer_feedback' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $repository->verifyStageRevision(
            $request,
            'sempro',
            $nim,
            (string) $validated['decision'],
            (string) $validated['lecturer_feedback']
        );

        $message = $validated['decision'] === 'approved'
            ? 'Berkas perbaikan proposal disetujui. Tahap Bimbingan & Sidang Kelayakan mahasiswa siap dibuka.'
            : 'Permintaan perbaikan ulang proposal telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.pengujian.sempro.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadDocument(Request $request, string $nim, string $type, DosenPortalRepository $repository): SymfonyResponse
    {
        $assignment = $this->findAssignmentOrFail($request, $nim, $repository);

        $allowed = [
            'proposal' => [
                'filename' => $assignment['proposalFileName'],
                'title' => 'NASKAH PROPOSAL SKRIPSI — SEMINAR PROPOSAL',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Judul : {$assignment['thesisTitle']}",
                    "Bidang : {$assignment['researchField']}",
                ],
            ],
            'turnitin' => [
                'filename' => $assignment['turnitinFileName'],
                'title' => 'LAPORAN SIMILARITY TURNITIN — SEMINAR PROPOSAL',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Berkas : {$assignment['turnitinFileName']} ({$assignment['turnitinFileSize']})",
                ],
            ],
            'revisi' => [
                'filename' => $assignment['revision']['fileName'] ?? ('Perbaikan_Proposal_' . $nim . '.rtf'),
                'title' => 'BERKAS PERBAIKAN PROPOSAL SKRIPSI',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    'Catatan Mahasiswa : ' . ($assignment['revision']['studentNote'] ?? 'Telah melakukan revisi sesuai catatan penguji.'),
                ],
            ],
        ];

        if (! isset($allowed[$type])) {
            abort(404);
        }

        if ($type === 'revisi' && $assignment['revision'] === null) {
            abort(404);
        }

        $uploadedFile = $repository->resolveUploadedFilePath($request, 'sempro', $nim, $type);
        if ($uploadedFile !== null) {
            return app(UploadStorageService::class)->download(
                $uploadedFile['path'],
                $uploadedFile['downloadName']
            );
        }

        $doc = $allowed[$type];
        $content = DosenWorkspaceState::buildRtfDocument($doc['title'], $doc['lines']);
        $safeFilename = FilenameSanitizer::sanitize((string) $doc['filename'], 'Dokumen_Sempro.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findAssignmentOrFail(Request $request, string $nim, DosenPortalRepository $repository): array
    {
        foreach ($repository->getStageAssignments($request, 'sempro') as $item) {
            if ($item['nim'] === $nim) {
                return $item;
            }
        }

        abort(404);
    }
}
