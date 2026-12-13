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

class SidangAkhirController extends Controller
{
    public function index(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $assignments = $isEmptyPreview
            ? []
            : $repository->getStageAssignments($request, 'sidang-akhir');

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $assignments = array_values(array_filter(
                $assignments,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Pengujian/SidangAkhir/Index', [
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

        return Inertia::render('Dosen/Pengujian/SidangAkhir/Show', [
            'lecturer' => $lecturer,
            'assignment' => $assignment,
        ]);
    }

    public function storeEvaluation(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $this->findAssignmentOrFail($request, $nim, $repository);

        $validated = $request->validate([
            'perbaikan_isi' => ['required', 'numeric', 'min:0', 'max:100'],
            'penyajian' => ['required', 'numeric', 'min:0', 'max:100'],
            'mempertahankan' => ['required', 'numeric', 'min:0', 'max:100'],
            'etika_bahasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'note_tata_tulis' => ['required', 'string', 'min:5', 'max:2000'],
            'note_penguasaan_konsep' => ['required', 'string', 'min:5', 'max:2000'],
            'note_substansi_penelitian' => ['required', 'string', 'min:5', 'max:2000'],
            'decision' => [
                'required',
                'in:lulus_tanpa_perbaikan,lulus_dengan_perbaikan,tidak_lulus',
            ],
        ], [
            'perbaikan_isi.required' => 'Nilai Perbaikan Isi Skripsi wajib diisi.',
            'perbaikan_isi.numeric' => 'Nilai Perbaikan Isi Skripsi harus berupa angka.',
            'perbaikan_isi.min' => 'Nilai Perbaikan Isi Skripsi minimal 0.',
            'perbaikan_isi.max' => 'Nilai Perbaikan Isi Skripsi maksimal 100.',
            'penyajian.required' => 'Nilai Penyajian Skripsi wajib diisi.',
            'penyajian.numeric' => 'Nilai Penyajian Skripsi harus berupa angka.',
            'penyajian.min' => 'Nilai Penyajian Skripsi minimal 0.',
            'penyajian.max' => 'Nilai Penyajian Skripsi maksimal 100.',
            'mempertahankan.required' => 'Nilai Mempertahankan Skripsi wajib diisi.',
            'mempertahankan.numeric' => 'Nilai Mempertahankan Skripsi harus berupa angka.',
            'mempertahankan.min' => 'Nilai Mempertahankan Skripsi minimal 0.',
            'mempertahankan.max' => 'Nilai Mempertahankan Skripsi maksimal 100.',
            'etika_bahasa.required' => 'Nilai Etika dan Berbahasa Indonesia wajib diisi.',
            'etika_bahasa.numeric' => 'Nilai Etika dan Berbahasa Indonesia harus berupa angka.',
            'etika_bahasa.min' => 'Nilai Etika dan Berbahasa Indonesia minimal 0.',
            'etika_bahasa.max' => 'Nilai Etika dan Berbahasa Indonesia maksimal 100.',
            'note_tata_tulis.required' => 'Catatan Tata Tulis & Sistematika wajib diisi.',
            'note_tata_tulis.min' => 'Catatan Tata Tulis & Sistematika minimal 5 karakter.',
            'note_penguasaan_konsep.required' => 'Catatan Penguasaan Konsep & Implementasi wajib diisi.',
            'note_penguasaan_konsep.min' => 'Catatan Penguasaan Konsep & Implementasi minimal 5 karakter.',
            'note_substansi_penelitian.required' => 'Catatan Substansi & Simpulan wajib diisi.',
            'note_substansi_penelitian.min' => 'Catatan Substansi & Simpulan minimal 5 karakter.',
            'decision.required' => 'Keputusan kelulusan Sidang Akhir wajib dipilih.',
            'decision.in' => 'Pilihan keputusan kelulusan Sidang Akhir tidak valid.',
        ]);

        $scores = [
            'perbaikanIsi' => round((float) $validated['perbaikan_isi'], 2),
            'penyajian' => round((float) $validated['penyajian'], 2),
            'mempertahankan' => round((float) $validated['mempertahankan'], 2),
            'etikaBahasa' => round((float) $validated['etika_bahasa'], 2),
        ];
        $notes = [
            'tataTulis' => (string) $validated['note_tata_tulis'],
            'penguasaanKonsep' => (string) $validated['note_penguasaan_konsep'],
            'substansiPenelitian' => (string) $validated['note_substansi_penelitian'],
        ];

        $repository->storeSidangAkhirEvaluation(
            $request,
            $nim,
            $scores,
            $notes,
            (string) $validated['decision']
        );

        return redirect()
            ->route('dosen.pengujian.akhir.show', ['nim' => $nim])
            ->with('success', 'Penilaian Sidang Akhir berhasil disimpan dan dikunci. Hasil kini tersedia di Portal Mahasiswa.');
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
            'sidang-akhir',
            $nim,
            (string) $validated['decision'],
            $feedback
        );

        $message = $validated['decision'] === 'approved'
            ? 'Berkas perbaikan akhir disetujui. Mahasiswa kini dapat melanjutkan pendaftaran Yudisium.'
            : 'Permintaan perbaikan ulang Sidang Akhir telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.pengujian.akhir.show', ['nim' => $nim])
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
                    $binary = $builder->buildFormRevisiSidangAkhir($project);
                }
            }

            if ($binary === null) {
                $binary = $generator->buildFormRevisiSidangAkhir([
                    'studentName' => (string) $assignment['studentName'],
                    'nim' => (string) $assignment['nim'],
                    'title' => (string) $assignment['thesisTitle'],
                    'examiners' => [],
                ]);
            }

            $safeName = FilenameSanitizer::sanitize("Form_Perbaikan_Sidang_Akhir_{$nim}.docx", 'Form_Perbaikan_Sidang_Akhir.docx');

            return response($binary, 200, [
                'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
                'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $allowed = [
            'skripsi' => [
                'filename' => $assignment['files']['thesisName'],
                'title' => 'NASKAH SKRIPSI FINAL — SIDANG AKHIR',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Judul : {$assignment['thesisTitle']}",
                ],
            ],
            'turnitin' => [
                'filename' => $assignment['files']['turnitinName'],
                'title' => 'LAPORAN SIMILARITY TURNITIN — SIDANG AKHIR',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Berkas : {$assignment['files']['turnitinName']} ({$assignment['files']['turnitinSize']})",
                ],
            ],
            'ptesol' => [
                'filename' => $assignment['files']['ptesolName'],
                'title' => 'SERTIFIKAT PTESOL',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Detail : {$assignment['files']['ptesolSize']}",
                ],
            ],
            'kompetensi' => [
                'filename' => $assignment['files']['competencyName'],
                'title' => 'SERTIFIKAT KOMPETENSI KEAHLIAN',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Detail : {$assignment['files']['competencySize']}",
                ],
            ],
            'revisi' => [
                'filename' => $assignment['revision']['fileName'] ?? ('Perbaikan_Akhir_' . $nim . '.rtf'),
                'title' => 'BERKAS PERBAIKAN FINAL — SIDANG AKHIR',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    'Catatan Mahasiswa : ' . ($assignment['revision']['studentNote'] ?? 'Telah melakukan perbaikan final sesuai arahan penguji.'),
                ],
            ],
        ];

        if (! isset($allowed[$type])) {
            abort(404);
        }

        if ($type === 'revisi' && $assignment['revision'] === null) {
            abort(404);
        }

        $uploadedFile = $repository->resolveUploadedFilePath($request, 'sidang-akhir', $nim, $type);
        if ($uploadedFile !== null) {
            return app(UploadStorageService::class)->download(
                $uploadedFile['path'],
                $uploadedFile['downloadName']
            );
        }

        $doc = $allowed[$type];
        $content = DosenWorkspaceState::buildRtfDocument($doc['title'], $doc['lines']);
        $safeFilename = FilenameSanitizer::sanitize((string) $doc['filename'], 'Dokumen_Sidang_Akhir.rtf');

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
        foreach ($repository->getStageAssignments($request, 'sidang-akhir') as $item) {
            if ($item['nim'] === $nim) {
                return $item;
            }
        }

        abort(404);
    }
}
