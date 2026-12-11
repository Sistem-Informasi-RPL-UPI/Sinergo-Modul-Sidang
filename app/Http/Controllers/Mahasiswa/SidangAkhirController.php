<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Services\OfficialDocumentGenerator;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SidangAkhirController extends Controller
{
    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['sidang-akhir']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Sidang Akhir masih terkunci. Selesaikan Sidang Kelayakan terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $kelayakanRegistration = $repository->getStageRegistration($request, 'kelayakan');
        $semproRegistration = $repository->getStageRegistration($request, 'sempro');
        $registration = $repository->getStageRegistration($request, 'sidang-akhir');
        $revisionSubmission = $repository->getStageRevision($request, 'sidang-akhir');
        $revisionSubmitted = $repository->isSidangAkhirRevisionSubmitted($request);
        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);

        $supervisors = array_map(
            fn (array $sup): string => $sup['name'],
            $guidanceSummary['supervisors']
        );

        $kelayakanCompleted = $repository->isStageCompleted($request, 'kelayakan') || $repository->getFastTrackState($request)['rank'] >= 3;
        $initialView = ($registration !== null && ($registration['status'] ?? '') !== 'failed')
            ? 'status'
            : 'form';

        $fastTrackTitle = $repository->getFastTrackState($request)['title'];
        $prefilledTitle = 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web';
        if (is_array($registration) && ! empty($registration['title'])) {
            $prefilledTitle = $registration['title'];
        } elseif (is_array($kelayakanRegistration) && ! empty($kelayakanRegistration['title'])) {
            $prefilledTitle = $kelayakanRegistration['title'];
        } elseif (is_array($semproRegistration) && ! empty($semproRegistration['title'])) {
            $prefilledTitle = $semproRegistration['title'];
        } elseif (is_string($fastTrackTitle) && trim($fastTrackTitle) !== '') {
            $prefilledTitle = $fastTrackTitle;
        }

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
            ],
            'finalScore' => '85,3',
            'gradeLetter' => 'A-',
            'conclusionLabel' => 'Lulus dengan perbaikan kecil/minor',
            'conclusionTone' => 'passed',
            'canReapply' => false,
            'revisionBadge' => $revisionSubmitted ? 'Konfirmasi perbaikan diajukan' : 'Revisi minor, sisa 9 hari',
            'revisionSubmitted' => $revisionSubmitted,
            'schedule' => [
                'dateLabel' => 'Senin, 12 Juni 2025',
                'timeSlot' => '08:30 - 10:00 WIB',
                'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
            ],
            'supervisors' => $supervisors,
            'confirmations' => [
                ['roleLabel' => 'Pembimbing 1', 'status' => 'done', 'statusLabel' => 'Selesai'],
                ['roleLabel' => 'Pembimbing 2', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
                ['roleLabel' => 'Penguji 1', 'status' => 'done', 'statusLabel' => 'Selesai'],
                ['roleLabel' => 'Penguji 2', 'status' => 'done', 'statusLabel' => 'Selesai'],
                ['roleLabel' => 'Penguji 3', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
                ['roleLabel' => 'Ketua TPPS', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
            ],
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Nama Dosen 1',
                    'tataTulis' => 'Perbaiki penomoran tabel pada Bab III dan sesuaikan format sitasi daftar pustaka dengan pedoman terbaru.',
                    'penguasaanKonsep' => 'Pemahaman arsitektur sistem sudah baik, pertegas kembali landasan teori pemilihan metode pengujian.',
                    'substansiPenelitian' => 'Rumusan masalah dan tujuan penelitian selaras. Tambahkan batasan skenario uji pada bagian metodologi.',
                ],
                [
                    'order' => 2,
                    'name' => 'Nama Dosen 2',
                    'tataTulis' => 'Konsistensi istilah teknis bahasa asing perlu dimiringkan di seluruh naskah Bab I hingga Bab III.',
                    'penguasaanKonsep' => 'Mampu menjelaskan alur data dengan jelas saat sesi tanya jawab berlangsung.',
                    'substansiPenelitian' => 'Perjelas metrik evaluasi performa yang akan digunakan untuk mengukur keberhasilan implementasi.',
                ],
                [
                    'order' => 3,
                    'name' => 'Nama Dosen 3',
                    'tataTulis' => 'Struktur penulisan rapi, hanya perlu merapikan resolusi diagram alir agar lebih terbaca.',
                    'penguasaanKonsep' => 'Cukup menguasai konsep dasar rekayasa perangkat lunak yang diterapkan pada rancangan sistem.',
                    'substansiPenelitian' => 'Lampirkan contoh instrumen validasi pengguna secara ringkas pada bagian lampiran skripsi.',
                ],
            ],
            'downloads' => [
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 1',
                    'fileName' => 'Revisi_Sidang_Akhir_Penguji_1.docx',
                    'subtitle' => 'Form Perbaikan Sidang Akhir Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-akhir/dokumen/revisi-penguji-1',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 2',
                    'fileName' => 'Revisi_Sidang_Akhir_Penguji_2.docx',
                    'subtitle' => 'Form Perbaikan Sidang Akhir Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-akhir/dokumen/revisi-penguji-2',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 3',
                    'fileName' => 'Revisi_Sidang_Akhir_Penguji_3.docx',
                    'subtitle' => 'Form Perbaikan Sidang Akhir Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-akhir/dokumen/revisi-penguji-3',
                ],
            ],
        ];

        return Inertia::render('Mahasiswa/SidangAkhir/Index', [
            'student' => $student,
            'kelayakanCompleted' => $kelayakanCompleted,
            'prefilledTitle' => $prefilledTitle,
            'supervisors' => $supervisors,
            'registration' => $registration,
            'revisionSubmission' => $revisionSubmission,
            'initialView' => $initialView,
            'legacyArchive' => $repository->buildLegacyArchiveInfo($request, 'sidang-akhir'),
            'requirements' => [
                ['label' => 'Periode Pendaftaran dibuka', 'met' => true],
                ['label' => 'Sidang Kelayakan lulus', 'met' => $kelayakanCompleted],
                ['label' => 'Konfirmasi Penguji dan Pembimbing', 'met' => $kelayakanCompleted],
            ],
            'statusData' => $repository->buildSidangAkhirStatusData($request, $supervisors, $revisionSubmitted, $fallbackStatusData),
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if (! $repository->isStageCompleted($request, 'kelayakan') && $repository->getFastTrackState($request)['rank'] < 3) {
            throw ValidationException::withMessages([
                'kelayakan' => 'Sidang Kelayakan harus diselesaikan sebelum mendaftar Sidang Akhir.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'sias_screenshot_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'akmawa_doc_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'revision_form_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'ptesol_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'competency_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'title.required' => 'Judul skripsi wajib diisi.',
            'title.min' => 'Judul skripsi minimal 10 karakter.',
            'draft_file.required' => 'Softfile Skripsi (PDF) wajib diunggah.',
            'draft_file.mimes' => 'Softfile Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Turn It In File Skripsi (kurang dari 20%) wajib diunggah.',
            'turnitin_file.mimes' => 'Turn It In File Skripsi harus berformat PDF.',
            'sias_screenshot_file.required' => 'Screenshot Pendaftaran pada SIAS wajib diunggah.',
            'sias_screenshot_file.mimes' => 'Screenshot Pendaftaran SIAS harus berformat JPG, PNG, JPEG, atau PDF.',
            'akmawa_doc_file.required' => 'Dokumentasi Pendaftaran di Akmawa wajib diunggah.',
            'akmawa_doc_file.mimes' => 'Dokumentasi Pendaftaran Akmawa harus berformat JPG, PNG, JPEG, atau PDF.',
            'revision_form_file.required' => 'Form Revisi yang ditandatangani Pembimbing, Penguji, dan Ketua TPPS wajib diunggah.',
            'revision_form_file.mimes' => 'Form Revisi harus berformat PDF, JPG, JPEG, atau PNG.',
            'ptesol_file.required' => 'Sertifikat PTESOL/TOEFL atau sejenisnya wajib diunggah.',
            'ptesol_file.mimes' => 'Sertifikat PTESOL/TOEFL harus berformat PDF, JPG, JPEG, atau PNG.',
            'competency_file.required' => 'Sertifikat Kompetensi wajib diunggah.',
            'competency_file.mimes' => 'Sertifikat Kompetensi harus berformat PDF, JPG, JPEG, atau PNG.',
        ]);

        $draftFile = $request->file('draft_file');
        $turnitinFile = $request->file('turnitin_file');
        $siasScreenshotFile = $request->file('sias_screenshot_file');
        $akmawaDocFile = $request->file('akmawa_doc_file');
        $revisionFormFile = $request->file('revision_form_file');
        $ptesolFile = $request->file('ptesol_file');
        $competencyFile = $request->file('competency_file');

        $storage = app(UploadStorageService::class);
        $draftPath = $storage->putFileAs(
            'sidang-akhir',
            $draftFile,
            Str::uuid()->toString().'.'.($draftFile->extension() ?: 'pdf')
        );
        $turnitinPath = $storage->putFileAs(
            'sidang-akhir',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $siasScreenshotPath = $storage->putFileAs(
            'sidang-akhir',
            $siasScreenshotFile,
            Str::uuid()->toString().'.'.($siasScreenshotFile->extension() ?: 'png')
        );
        $akmawaDocPath = $storage->putFileAs(
            'sidang-akhir',
            $akmawaDocFile,
            Str::uuid()->toString().'.'.($akmawaDocFile->extension() ?: 'png')
        );
        $revisionFormPath = $storage->putFileAs(
            'sidang-akhir',
            $revisionFormFile,
            Str::uuid()->toString().'.'.($revisionFormFile->extension() ?: 'pdf')
        );
        $ptesolPath = $storage->putFileAs(
            'sidang-akhir',
            $ptesolFile,
            Str::uuid()->toString().'.'.($ptesolFile->extension() ?: 'pdf')
        );
        $competencyPath = $storage->putFileAs(
            'sidang-akhir',
            $competencyFile,
            Str::uuid()->toString().'.'.($competencyFile->extension() ?: 'pdf')
        );

        $repository->saveStageRegistration($request, 'sidang-akhir', [
            'title' => $validated['title'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'draftFileName' => FilenameSanitizer::sanitize($draftFile->getClientOriginalName(), 'naskah_akhir.pdf'),
            'draftFileSize' => $this->formatBytes((int) $draftFile->getSize()),
            'draftPath' => $draftPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin_akhir.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'siasScreenshotFileName' => FilenameSanitizer::sanitize($siasScreenshotFile->getClientOriginalName(), 'sias_sidang_akhir.png'),
            'siasScreenshotFileSize' => $this->formatBytes((int) $siasScreenshotFile->getSize()),
            'siasScreenshotPath' => $siasScreenshotPath,
            'akmawaDocFileName' => FilenameSanitizer::sanitize($akmawaDocFile->getClientOriginalName(), 'akmawa_sidang_akhir.png'),
            'akmawaDocFileSize' => $this->formatBytes((int) $akmawaDocFile->getSize()),
            'akmawaDocPath' => $akmawaDocPath,
            'revisionFormFileName' => FilenameSanitizer::sanitize($revisionFormFile->getClientOriginalName(), 'form_revisi_kelayakan.pdf'),
            'revisionFormFileSize' => $this->formatBytes((int) $revisionFormFile->getSize()),
            'revisionFormPath' => $revisionFormPath,
            'ptesolFileName' => FilenameSanitizer::sanitize($ptesolFile->getClientOriginalName(), 'ptesol.pdf'),
            'ptesolFileSize' => $this->formatBytes((int) $ptesolFile->getSize()),
            'ptesolPath' => $ptesolPath,
            'competencyFileName' => FilenameSanitizer::sanitize($competencyFile->getClientOriginalName(), 'kompetensi.pdf'),
            'competencyFileSize' => $this->formatBytes((int) $competencyFile->getSize()),
            'competencyPath' => $competencyPath,
        ], $validated['title']);

        return redirect()
            ->route('mahasiswa.sidang-akhir.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Sidang Akhir berhasil dikirim.');
    }

    public function storeRevision(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'sidang-akhir') === null) {
            throw ValidationException::withMessages([
                'revision_file' => 'Anda belum memiliki pendaftaran Sidang Akhir yang aktif.',
            ]);
        }

        $request->validate([
            'revision_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'revision_file.required' => 'File perbaikan skripsi (PDF) wajib diunggah.',
            'revision_file.mimes' => 'File perbaikan skripsi harus berformat PDF.',
        ]);

        $revisionFile = $request->file('revision_file');
        $revisionPath = app(UploadStorageService::class)->putFileAs(
            'sidang-akhir/revisions',
            $revisionFile,
            Str::uuid()->toString().'.'.($revisionFile->extension() ?: 'pdf')
        );

        $repository->saveStageRevision($request, 'sidang-akhir', [
            'fileName' => FilenameSanitizer::sanitize($revisionFile->getClientOriginalName(), 'perbaikan_sidang_akhir.pdf'),
            'fileSize' => $this->formatBytes((int) $revisionFile->getSize()),
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'filePath' => $revisionPath,
        ]);

        return redirect()
            ->route('mahasiswa.sidang-akhir.index', ['tab' => 'status'])
            ->with('success', 'Berkas perbaikan skripsi Sidang Akhir berhasil dikirim.');
    }

    public function submitRevisionConfirmation(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'sidang-akhir') === null) {
            throw ValidationException::withMessages([
                'revision' => 'Anda belum memiliki pendaftaran Sidang Akhir yang aktif.',
            ]);
        }

        $repository->markSidangAkhirRevisionSubmitted($request);

        return redirect()
            ->route('mahasiswa.sidang-akhir.index', ['tab' => 'status'])
            ->with('success', 'Pengajuan konfirmasi perbaikan berhasil dikirim ke pembimbing dan penguji.');
    }

    public function downloadDocument(
        Request $request,
        string $type,
        MahasiswaPortalRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $filenameMap = [
            'revisi-penguji-1' => 'Revisi_Sidang_Akhir_Penguji_1.docx',
            'revisi-penguji-2' => 'Revisi_Sidang_Akhir_Penguji_2.docx',
            'revisi-penguji-3' => 'Revisi_Sidang_Akhir_Penguji_3.docx',
            'form-revisi' => 'Form_Catatan_Perbaikan_Sidang_Akhir.docx',
        ];

        if (! array_key_exists($type, $filenameMap)) {
            abort(404);
        }

        $student = DashboardController::resolveStudentSummary($request);
        $registration = $repository->getStageRegistration($request, 'sidang-akhir');
        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        $supervisors = array_map(
            static fn (array $sup): string => $sup['name'],
            $guidanceSummary['supervisors']
        );

        $title = is_array($registration) && isset($registration['title'])
            ? (string) $registration['title']
            : 'Rancangan Judul Skripsi Tugas Akhir';

        $statusData = $repository->buildSidangAkhirStatusData($request, $supervisors, false, [
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Penguji 1',
                    'tataTulis' => 'Perbaiki penomoran tabel Bab III.',
                    'penguasaanKonsep' => 'Pertegas landasan teori pengujian.',
                    'substansiPenelitian' => 'Tambahkan batasan skenario uji.',
                ],
                [
                    'order' => 2,
                    'name' => 'Penguji 2',
                    'tataTulis' => 'Konsistensi istilah asing.',
                    'penguasaanKonsep' => 'Alur data jelas.',
                    'substansiPenelitian' => 'Perjelas metrik evaluasi performa.',
                ],
                [
                    'order' => 3,
                    'name' => 'Penguji 3',
                    'tataTulis' => 'Rapikan resolusi diagram alir.',
                    'penguasaanKonsep' => 'Baik.',
                    'substansiPenelitian' => 'Lampirkan instrumen validasi pengguna.',
                ],
            ],
            'downloads' => [],
        ]);

        $examinersByOrder = collect($statusData['examiners'] ?? [])->keyBy('order');
        $examinerRows = [];
        for ($order = 1; $order <= 3; $order++) {
            $item = $examinersByOrder->get($order, []);
            $parts = [];
            foreach (['Tata Tulis' => 'tataTulis', 'Konsep' => 'penguasaanKonsep', 'Substansi' => 'substansiPenelitian'] as $label => $key) {
                $val = trim((string) ($item[$key] ?? ''));
                if ($val !== '') {
                    $parts[] = "{$label}: {$val}";
                }
            }

            $examinerRows[] = [
                'name' => (string) ($item['name'] ?? 'Penguji '.$order),
                'notes' => $parts !== [] ? implode("\n", $parts) : '-',
            ];
        }

        $binary = $generator->buildFormRevisiSidangAkhir([
            'studentName' => $student['name'],
            'nim' => $student['nim'],
            'title' => $title,
            'examiners' => $examinerRows,
        ]);

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$filenameMap[$type].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024))).' KB';
    }
}
