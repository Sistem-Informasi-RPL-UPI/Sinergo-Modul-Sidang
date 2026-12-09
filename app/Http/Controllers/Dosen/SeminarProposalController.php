<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
            'note' => ['required', 'string', 'min:5', 'max:3500'],
            'decision' => ['required', 'in:pass_no_revision,pass_with_revision,fail_reapply'],
        ], [
            'relevance.required' => 'Nilai Kesesuaian Masalah & Roadmap Prodi wajib diisi.',
            'relevance.numeric' => 'Nilai Kesesuaian Masalah & Roadmap Prodi harus berupa angka.',
            'relevance.min' => 'Nilai Kesesuaian Masalah & Roadmap Prodi minimal 0.',
            'relevance.max' => 'Nilai Kesesuaian Masalah & Roadmap Prodi maksimal 100.',
            'problem_analysis.required' => 'Nilai Ketajaman Rumusan Masalah & Tujuan wajib diisi.',
            'problem_analysis.numeric' => 'Nilai Ketajaman Rumusan Masalah & Tujuan harus berupa angka.',
            'problem_analysis.min' => 'Nilai Ketajaman Rumusan Masalah & Tujuan minimal 0.',
            'problem_analysis.max' => 'Nilai Ketajaman Rumusan Masalah & Tujuan maksimal 100.',
            'literature_gap.required' => 'Nilai Kajian Literatur & Research Gap wajib diisi.',
            'literature_gap.numeric' => 'Nilai Kajian Literatur & Research Gap harus berupa angka.',
            'literature_gap.min' => 'Nilai Kajian Literatur & Research Gap minimal 0.',
            'literature_gap.max' => 'Nilai Kajian Literatur & Research Gap maksimal 100.',
            'methodology.required' => 'Nilai Ketepatan Metodologi & Tahap Awal wajib diisi.',
            'methodology.numeric' => 'Nilai Ketepatan Metodologi & Tahap Awal harus berupa angka.',
            'methodology.min' => 'Nilai Ketepatan Metodologi & Tahap Awal minimal 0.',
            'methodology.max' => 'Nilai Ketepatan Metodologi & Tahap Awal maksimal 100.',
            'writing_quality.required' => 'Nilai Tata Tulis & Orisinalitas Ide wajib diisi.',
            'writing_quality.numeric' => 'Nilai Tata Tulis & Orisinalitas Ide harus berupa angka.',
            'writing_quality.min' => 'Nilai Tata Tulis & Orisinalitas Ide minimal 0.',
            'writing_quality.max' => 'Nilai Tata Tulis & Orisinalitas Ide maksimal 100.',
            'note.required' => 'Catatan kritis & rekomendasi perbaikan wajib diisi.',
            'note.min' => 'Catatan penguji minimal 5 karakter.',
            'note.max' => 'Catatan penguji maksimal 3500 karakter.',
            'decision.required' => 'Keputusan rekomendasi kelayakan wajib dipilih.',
            'decision.in' => 'Pilihan keputusan rekomendasi kelayakan tidak valid.',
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
            'lecturer_feedback' => ['nullable', 'string', 'max:1000'],
        ], [
            'decision.required' => 'Keputusan verifikasi revisi wajib dipilih.',
            'lecturer_feedback.max' => 'Catatan verifikasi maksimal 1000 karakter.',
        ]);

        $feedback = trim((string) ($validated['lecturer_feedback'] ?? ''));
        if ($validated['decision'] === 'rejected' && mb_strlen($feedback) < 5) {
            throw ValidationException::withMessages([
                'lecturer_feedback' => 'Catatan penguji minimal 5 karakter saat meminta perbaikan ulang.',
            ]);
        }

        if ($validated['decision'] === 'approved' && $feedback === '') {
            $feedback = 'Berkas revisi disetujui oleh Dewan Penguji.';
        }

        $repository->verifyStageRevision(
            $request,
            'sempro',
            $nim,
            (string) $validated['decision'],
            $feedback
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
