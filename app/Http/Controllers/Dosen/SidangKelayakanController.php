<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\ThesisProject;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use App\Services\OfficialDocumentGenerator;
use App\Services\StageDocumentBuilder;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SidangKelayakanController extends Controller
{
    public function index(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $assignments = $isEmptyPreview
            ? []
            : $repository->getStageAssignments($request, 'kelayakan');

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $assignments = array_values(array_filter(
                $assignments,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Pengujian/SidangKelayakan/Index', [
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

        return Inertia::render('Dosen/Pengujian/SidangKelayakan/Show', [
            'lecturer' => $lecturer,
            'assignment' => $assignment,
        ]);
    }

    public function storeEvaluation(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $this->findAssignmentOrFail($request, $nim, $repository);

        $validated = $request->validate([
            'tata_tulis' => ['required', 'numeric', 'min:0', 'max:100'],
            'penguasaan_konsep' => ['required', 'numeric', 'min:0', 'max:100'],
            'substansi_penelitian' => ['required', 'numeric', 'min:0', 'max:100'],
            'note_tata_tulis' => ['required', 'string', 'min:5', 'max:2000'],
            'note_penguasaan_konsep' => ['required', 'string', 'min:5', 'max:2000'],
            'note_substansi_penelitian' => ['required', 'string', 'min:5', 'max:2000'],
            'decision' => [
                'required',
                'in:layak_tanpa_perbaikan,layak_perbaikan_minor,layak_perbaikan_mayor,tidak_layak',
            ],
        ], [
            'tata_tulis.required' => 'Nilai Tata Tulis wajib diisi.',
            'tata_tulis.numeric' => 'Nilai Tata Tulis harus berupa angka.',
            'tata_tulis.min' => 'Nilai Tata Tulis minimal 0.',
            'tata_tulis.max' => 'Nilai Tata Tulis maksimal 100.',
            'penguasaan_konsep.required' => 'Nilai Penguasaan Konsep/Teori Dasar wajib diisi.',
            'penguasaan_konsep.numeric' => 'Nilai Penguasaan Konsep/Teori Dasar harus berupa angka.',
            'penguasaan_konsep.min' => 'Nilai Penguasaan Konsep/Teori Dasar minimal 0.',
            'penguasaan_konsep.max' => 'Nilai Penguasaan Konsep/Teori Dasar maksimal 100.',
            'substansi_penelitian.required' => 'Nilai Substansi Penelitian wajib diisi.',
            'substansi_penelitian.numeric' => 'Nilai Substansi Penelitian harus berupa angka.',
            'substansi_penelitian.min' => 'Nilai Substansi Penelitian minimal 0.',
            'substansi_penelitian.max' => 'Nilai Substansi Penelitian maksimal 100.',
            'note_tata_tulis.required' => 'Catatan Tata Tulis wajib diisi.',
            'note_tata_tulis.min' => 'Catatan Tata Tulis minimal 5 karakter.',
            'note_penguasaan_konsep.required' => 'Catatan Penguasaan Konsep/Teori Dasar wajib diisi.',
            'note_penguasaan_konsep.min' => 'Catatan Penguasaan Konsep/Teori Dasar minimal 5 karakter.',
            'note_substansi_penelitian.required' => 'Catatan Substansi Penelitian wajib diisi.',
            'note_substansi_penelitian.min' => 'Catatan Substansi Penelitian minimal 5 karakter.',
            'decision.required' => 'Keputusan rekomendasi kelayakan wajib dipilih.',
            'decision.in' => 'Pilihan keputusan rekomendasi kelayakan tidak valid.',
        ]);

        $scores = [
            'tataTulis' => round((float) $validated['tata_tulis'], 2),
            'penguasaanKonsep' => round((float) $validated['penguasaan_konsep'], 2),
            'substansiPenelitian' => round((float) $validated['substansi_penelitian'], 2),
        ];
        $finalScore = DosenWorkspaceState::calculateKelayakanScore($scores);
        $notes = [
            'tataTulis' => (string) $validated['note_tata_tulis'],
            'penguasaanKonsep' => (string) $validated['note_penguasaan_konsep'],
            'substansiPenelitian' => (string) $validated['note_substansi_penelitian'],
        ];

        $repository->storeKelayakanEvaluation(
            $request,
            $nim,
            $scores,
            $finalScore,
            $notes,
            (string) $validated['decision']
        );

        return redirect()
            ->route('dosen.pengujian.kelayakan.show', ['nim' => $nim])
            ->with('success', 'Penilaian Sidang Kelayakan berhasil disimpan dan dikunci. Hasil kini dapat ditinjau mahasiswa.');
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
            'kelayakan',
            $nim,
            (string) $validated['decision'],
            $feedback
        );

        $message = $validated['decision'] === 'approved'
            ? 'Berkas perbaikan Sidang Kelayakan disetujui. Akses Sidang Akhir mahasiswa siap dibuka.'
            : 'Permintaan perbaikan ulang Sidang Kelayakan telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.pengujian.kelayakan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadDocument(
        Request $request,
        string $nim,
        string $type,
        DosenPortalRepository $repository,
        StageDocumentBuilder $builder,
        OfficialDocumentGenerator $generator
    ): SymfonyResponse {
        $assignment = $this->findAssignmentOrFail($request, $nim, $repository);

        if ($type === 'form-revisi') {
            $binary = null;
            if ($repository->isPersistedDosen($request->user())) {
                $project = ThesisProject::query()
                    ->whereHas('student', fn ($q) => $q->where('nim', $nim))
                    ->first();
                if ($project !== null) {
                    $binary = $builder->buildFormRevisiKelayakan($project);
                }
            }

            if ($binary === null) {
                $binary = $generator->buildFormRevisiKelayakan([
                    'studentName' => (string) $assignment['studentName'],
                    'nim' => (string) $assignment['nim'],
                    'title' => (string) $assignment['thesisTitle'],
                    'defenseDate' => (string) ($assignment['schedule']['dateLabel'] ?? '-'),
                    'supervisor1' => (string) ($assignment['supervisors'][0]['name'] ?? '-'),
                    'supervisor2' => (string) ($assignment['supervisors'][1]['name'] ?? '-'),
                    'statusLabel' => 'Layak dengan perbaikan kecil/minor',
                    'examiners' => [],
                ]);
            }

            $safeName = FilenameSanitizer::sanitize("Form_Catatan_Perbaikan_Sidang_Kelayakan_{$nim}.docx", 'Form_Catatan_Perbaikan_Sidang_Kelayakan.docx');

            return response($binary, 200, [
                'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
                'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $allowed = [
            'draft' => [
                'filename' => $assignment['files']['draftName'],
                'title' => 'DRAFT SKRIPSI — SIDANG KELAYAKAN',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Judul : {$assignment['thesisTitle']}",
                ],
            ],
            'turnitin' => [
                'filename' => $assignment['files']['turnitinName'],
                'title' => 'LAPORAN SIMILARITY TURNITIN — SIDANG KELAYAKAN',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Berkas : {$assignment['files']['turnitinName']} ({$assignment['files']['turnitinSize']})",
                ],
            ],
            'kartu-bimbingan' => [
                'filename' => $assignment['files']['guidanceCardName'],
                'title' => 'KARTU BIMBINGAN — SYARAT SIDANG KELAYAKAN',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Status Bimbingan : {$assignment['files']['guidanceCardSize']}",
                ],
            ],
            'transkrip' => [
                'filename' => $assignment['files']['transcriptName'],
                'title' => 'TRANSKRIP NILAI SEMENTARA',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Berkas : {$assignment['files']['transcriptName']} ({$assignment['files']['transcriptSize']})",
                ],
            ],
            'revisi' => [
                'filename' => $assignment['revision']['fileName'] ?? ('Perbaikan_Kelayakan_' . $nim . '.rtf'),
                'title' => 'BERKAS PERBAIKAN SKRIPSI — SIDANG KELAYAKAN',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    'Catatan Mahasiswa : ' . ($assignment['revision']['studentNote'] ?? 'Telah melakukan revisi sesuai catatan dewan penguji.'),
                ],
            ],
        ];

        if (! isset($allowed[$type])) {
            abort(404);
        }

        if ($type === 'revisi' && $assignment['revision'] === null) {
            abort(404);
        }

        $uploadedFile = $repository->resolveUploadedFilePath($request, 'kelayakan', $nim, $type);
        if ($uploadedFile !== null) {
            return app(UploadStorageService::class)->download(
                $uploadedFile['path'],
                $uploadedFile['downloadName']
            );
        }

        if ($type === 'kartu-bimbingan' && $repository->isPersistedDosen($request->user())) {
            $project = ThesisProject::query()
                ->whereHas('student', fn ($q) => $q->where('nim', $nim))
                ->first();
            if ($project !== null) {
                $safeCardName = FilenameSanitizer::sanitize("Kartu_Bimbingan_{$nim}.docx", 'Kartu_Bimbingan.docx');

                return response($builder->buildKartuBimbingan($project), 200, [
                    'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
                    'Content-Disposition' => 'attachment; filename="'.$safeCardName.'"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        $doc = $allowed[$type];
        $content = DosenWorkspaceState::buildRtfDocument($doc['title'], $doc['lines']);
        $safeFilename = FilenameSanitizer::sanitize((string) $doc['filename'], 'Dokumen_Kelayakan.rtf');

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
        foreach ($repository->getStageAssignments($request, 'kelayakan') as $item) {
            if ($item['nim'] === $nim) {
                return $item;
            }
        }

        abort(404);
    }
}
