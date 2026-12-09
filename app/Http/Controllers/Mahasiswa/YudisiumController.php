<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class YudisiumController extends Controller
{
    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['yudisium']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Yudisium masih terkunci. Selesaikan Sidang Akhir terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $sidangAkhirRegistration = $repository->getStageRegistration($request, 'sidang-akhir');
        $kelayakanRegistration = $repository->getStageRegistration($request, 'kelayakan');
        $semproRegistration = $repository->getStageRegistration($request, 'sempro');
        $registration = $repository->getYudisiumRegistration($request);

        $fastTrack = $repository->getFastTrackState($request);
        $sidangAkhirCompleted = $repository->isStageCompleted($request, 'sidang-akhir') || $fastTrack['rank'] >= 4;
        $initialView = $registration !== null ? 'status' : 'form';

        $thesisTitle = 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web';
        if (is_array($sidangAkhirRegistration) && ! empty($sidangAkhirRegistration['title'])) {
            $thesisTitle = $sidangAkhirRegistration['title'];
        } elseif (is_array($kelayakanRegistration) && ! empty($kelayakanRegistration['title'])) {
            $thesisTitle = $kelayakanRegistration['title'];
        } elseif (is_array($semproRegistration) && ! empty($semproRegistration['title'])) {
            $thesisTitle = $semproRegistration['title'];
        } elseif (is_string($fastTrack['title']) && trim($fastTrack['title']) !== '') {
            $thesisTitle = $fastTrack['title'];
        }

        $fallbackThesisSummary = [
            'title' => $thesisTitle,
            'defenseDate' => 'Rabu, 18 Juni 2025',
            'finalGradeLabel' => '89 / A- (Sangat Memuaskan)',
            'boardMembers' => [
                ['role' => 'Pembimbing Utama (I)', 'name' => 'Dr. Hendra Gunawan, M.T.', 'nip' => '197805122003121001', 'statusLabel' => 'Disetujui'],
                ['role' => 'Pembimbing Pendamping (II)', 'name' => 'Rina Fitriyani, M.Kom.', 'nip' => '198509202008122003', 'statusLabel' => 'Disetujui'],
                ['role' => 'Ketua Penguji', 'name' => 'Prof. Dr. Ir. Asep Supriatna, M.Sc.', 'nip' => '196903151994031002', 'statusLabel' => 'Disetujui'],
                ['role' => 'Anggota Penguji I', 'name' => 'Dian Anggraini, S.T., M.Cs.', 'nip' => '198711042012122001', 'statusLabel' => 'Disetujui'],
                ['role' => 'Anggota Penguji II', 'name' => 'Budi Santoso, M.Kom.', 'nip' => '199002142015041002', 'statusLabel' => 'Disetujui'],
            ],
        ];

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 3, 'label' => 'Rapat Pleno Yudisium', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 4, 'label' => 'SK Yudisium', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 5, 'label' => 'Ujian dan Wisuda', 'statusLabel' => 'Selesai', 'completed' => true],
            ],
            'graduationStatus' => 'Lulus Sidang & Yudisium Sah',
            'predicateLabel' => 'Dengan Pujian (Cum Laude)',
            'yudisiumWave' => 'Yudisium III',
            'gpa' => '3.84',
            'gpaNote' => 'Standar Cum Laude ≥ 3.76',
            'totalCredits' => '144',
            'creditsNote' => '100% Syarat Kelulusan RPL',
            'registrationNumber' => 'YUD-RPL-2025-042',
            'submittedAt' => is_array($registration) && isset($registration['submittedAt'])
                ? $registration['submittedAt']
                : '30 Juni 2025, 14:20 WIB',
            'studyDuration' => '3 Tahun 10 Bulan (7.8 Sem.)',
            'skNumber' => 'SK/0000/UN40.C/2025',
            'ceremony' => [
                'monthShort' => 'AGS',
                'day' => '20',
                'title' => 'Upacara Wisuda UPI Gelombang II Tahun 2025',
                'location' => 'Gymnasium Kampus Bumi Siliwangi, UPI Bandung',
                'sessionTime' => 'Sesi Pagi: 07.30 - 12.00 WIB',
                'togaInfo' => 'Gd. Cibiru · 12–15 Agu',
                'parentQuota' => 'Kuota: 2 Pendamping',
                'guideUrl' => '/mahasiswa/yudisium/dokumen/panduan-wisuda',
            ],
            'documents' => [
                [
                    'key' => 'skl-sementara',
                    'title' => 'Surat Keterangan Lulus (SKL) Sementara',
                    'badgeLabel' => 'Tersedia',
                    'badgeTone' => 'primary',
                    'description' => 'Sah bertandatangan elektronik Dekan & tera QR Code resmi UPI. Berlaku sah hingga Ijazah asli terbit.',
                    'meta' => 'Nomor: 1842/UN40.C/AK/2025 · Diterbitkan 05 Juli 2025',
                    'available' => true,
                    'buttonLabel' => 'Unduh SKL (.rtf)',
                    'downloadUrl' => '/mahasiswa/yudisium/dokumen/skl-sementara',
                ],
                [
                    'key' => 'transkrip-final',
                    'title' => 'Transkrip Nilai Akademik Final',
                    'badgeLabel' => 'Dalam Proses',
                    'badgeTone' => 'warning',
                    'description' => 'Sedang menunggu penetapan Penomoran Ijazah Nasional (PIN) dari Kemendiktisaintek.',
                    'meta' => 'Perkiraan siap unduh: 08 Juli 2025 bersamaan dengan salinan SK Yudisium.',
                    'available' => false,
                    'buttonLabel' => 'Belum Tersedia',
                    'downloadUrl' => null,
                ],
                [
                    'key' => 'lembar-pengesahan',
                    'title' => 'Lembar Pengesahan Naskah Skripsi Resmi',
                    'badgeLabel' => 'Sah Digital',
                    'badgeTone' => 'primary',
                    'description' => 'Memuat barcode validasi keabsahan penguji & dewan sidang untuk arsip penjilidan mandiri.',
                    'meta' => 'Tervalidasi UPI E-Sign',
                    'available' => true,
                    'buttonLabel' => 'Unduh Lembar',
                    'downloadUrl' => '/mahasiswa/yudisium/dokumen/lembar-pengesahan',
                ],
            ],
        ];

        $yudisiumViewData = $repository->buildYudisiumViewData(
            $request,
            $thesisTitle,
            $fallbackThesisSummary,
            $fallbackStatusData
        );

        return Inertia::render('Mahasiswa/Yudisium/Index', [
            'student' => $student,
            'sidangAkhirCompleted' => $sidangAkhirCompleted,
            'registration' => $registration,
            'initialView' => $initialView,
            'requirements' => [
                ['label' => 'Periode Pendaftaran dibuka', 'met' => true],
                ['label' => 'Sidang Akhir lulus', 'met' => $sidangAkhirCompleted],
                ['label' => 'Konfirmasi Penguji dan Pembimbing', 'met' => $sidangAkhirCompleted],
            ],
            'thesisSummary' => $yudisiumViewData['thesisSummary'],
            'statusData' => $yudisiumViewData['statusData'],
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if (! $repository->isStageCompleted($request, 'sidang-akhir') && $repository->getFastTrackState($request)['rank'] < 4) {
            throw ValidationException::withMessages([
                'sidang_akhir' => 'Sidang Akhir harus diselesaikan sebelum mendaftar Yudisium.',
            ]);
        }

        $validated = $request->validate([
            'git_repo_url' => ['required', 'url:http,https', 'max:255'],
            'declaration_accepted' => ['accepted'],
            'final_thesis_file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'repository_receipt_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'library_clearance_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'diploma_birth_cert_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'graduation_photo_file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'finance_clearance_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'ptesol_screenshot_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'git_repo_url.required' => 'URL repositori source code aplikasi (GitHub/GitLab) wajib diisi.',
            'git_repo_url.url' => 'URL repositori harus diawali http:// atau https://.',
            'declaration_accepted.accepted' => 'Anda harus menyetujui pernyataan kebenaran data yudisium.',
            'final_thesis_file.required' => 'Softfile Naskah Skripsi Final (PDF) wajib diunggah.',
            'final_thesis_file.mimes' => 'Naskah Skripsi Final harus berformat PDF.',
            'repository_receipt_file.required' => 'Bukti Unggah Repositori Perpustakaan UPI wajib diunggah.',
            'repository_receipt_file.mimes' => 'Bukti Unggah Repositori harus berformat PDF.',
            'library_clearance_file.required' => 'Surat Bebas Pustaka Universitas & Fakultas wajib diunggah.',
            'library_clearance_file.mimes' => 'Surat Bebas Pustaka harus berformat PDF.',
            'diploma_birth_cert_file.required' => 'Ijazah Terakhir / Akta Kelahiran Legalisir wajib diunggah.',
            'diploma_birth_cert_file.mimes' => 'Ijazah / Akta Kelahiran harus berformat PDF.',
            'graduation_photo_file.required' => 'Pasfoto Wisuda Formal (JPG/PNG) wajib diunggah.',
            'graduation_photo_file.mimes' => 'Pasfoto Wisuda harus berformat JPG, JPEG, atau PNG.',
            'finance_clearance_file.required' => 'Bukti Bebas Tunggakan IKK / Keuangan UPI wajib diunggah.',
            'finance_clearance_file.mimes' => 'Bukti Bebas Tunggakan harus berformat PDF.',
            'ptesol_screenshot_file.required' => 'Tangkapan layar (screenshot) skor PTESOL / TOEFL wajib diunggah.',
            'ptesol_screenshot_file.mimes' => 'Tangkapan layar PTESOL / TOEFL harus berformat JPG, PNG, atau PDF.',
        ]);

        $finalThesisFile = $request->file('final_thesis_file');
        $repoReceiptFile = $request->file('repository_receipt_file');
        $libraryClearanceFile = $request->file('library_clearance_file');
        $diplomaBirthCertFile = $request->file('diploma_birth_cert_file');
        $graduationPhotoFile = $request->file('graduation_photo_file');
        $financeClearanceFile = $request->file('finance_clearance_file');
        $ptesolScreenshotFile = $request->file('ptesol_screenshot_file');

        $storage = app(UploadStorageService::class);
        $finalThesisPath = $storage->putFileAs(
            'yudisium',
            $finalThesisFile,
            Str::uuid()->toString().'.'.($finalThesisFile->extension() ?: 'pdf')
        );
        $repoReceiptPath = $storage->putFileAs(
            'yudisium',
            $repoReceiptFile,
            Str::uuid()->toString().'.'.($repoReceiptFile->extension() ?: 'pdf')
        );
        $libraryClearancePath = $storage->putFileAs(
            'yudisium',
            $libraryClearanceFile,
            Str::uuid()->toString().'.'.($libraryClearanceFile->extension() ?: 'pdf')
        );
        $diplomaBirthCertPath = $storage->putFileAs(
            'yudisium',
            $diplomaBirthCertFile,
            Str::uuid()->toString().'.'.($diplomaBirthCertFile->extension() ?: 'pdf')
        );
        $graduationPhotoPath = $storage->putFileAs(
            'yudisium',
            $graduationPhotoFile,
            Str::uuid()->toString().'.'.($graduationPhotoFile->extension() ?: 'png')
        );
        $financeClearancePath = $storage->putFileAs(
            'yudisium',
            $financeClearanceFile,
            Str::uuid()->toString().'.'.($financeClearanceFile->extension() ?: 'pdf')
        );
        $ptesolScreenshotPath = $storage->putFileAs(
            'yudisium',
            $ptesolScreenshotFile,
            Str::uuid()->toString().'.'.($ptesolScreenshotFile->extension() ?: 'png')
        );

        $repository->saveYudisiumRegistration($request, [
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'gitRepoUrl' => $validated['git_repo_url'],
            'finalThesisFileName' => FilenameSanitizer::sanitize($finalThesisFile->getClientOriginalName(), 'naskah_final.pdf'),
            'finalThesisFileSize' => $this->formatBytes((int) $finalThesisFile->getSize()),
            'finalThesisPath' => $finalThesisPath,
            'repositoryReceiptFileName' => FilenameSanitizer::sanitize($repoReceiptFile->getClientOriginalName(), 'repositori.pdf'),
            'repositoryReceiptFileSize' => $this->formatBytes((int) $repoReceiptFile->getSize()),
            'repositoryReceiptPath' => $repoReceiptPath,
            'libraryClearanceFileName' => FilenameSanitizer::sanitize($libraryClearanceFile->getClientOriginalName(), 'bebas_pustaka.pdf'),
            'libraryClearanceFileSize' => $this->formatBytes((int) $libraryClearanceFile->getSize()),
            'libraryClearancePath' => $libraryClearancePath,
            'diplomaBirthCertFileName' => FilenameSanitizer::sanitize($diplomaBirthCertFile->getClientOriginalName(), 'ijazah_akta.pdf'),
            'diplomaBirthCertFileSize' => $this->formatBytes((int) $diplomaBirthCertFile->getSize()),
            'diplomaBirthCertPath' => $diplomaBirthCertPath,
            'graduationPhotoFileName' => FilenameSanitizer::sanitize($graduationPhotoFile->getClientOriginalName(), 'pasfoto.png'),
            'graduationPhotoFileSize' => $this->formatBytes((int) $graduationPhotoFile->getSize()),
            'graduationPhotoPath' => $graduationPhotoPath,
            'financeClearanceFileName' => FilenameSanitizer::sanitize($financeClearanceFile->getClientOriginalName(), 'bebas_ikk.pdf'),
            'financeClearanceFileSize' => $this->formatBytes((int) $financeClearanceFile->getSize()),
            'financeClearancePath' => $financeClearancePath,
            'ptesolScreenshotFileName' => FilenameSanitizer::sanitize($ptesolScreenshotFile->getClientOriginalName(), 'screenshot_ptesol.png'),
            'ptesolScreenshotFileSize' => $this->formatBytes((int) $ptesolScreenshotFile->getSize()),
            'ptesolScreenshotPath' => $ptesolScreenshotPath,
        ]);

        return redirect()
            ->route('mahasiswa.yudisium.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Yudisium berhasil dikirim.');
    }

    public function downloadDocument(Request $request, string $type, MahasiswaPortalRepository $repository): HttpResponse
    {
        $student = DashboardController::resolveStudentSummary($request);
        $sidangAkhirRegistration = $repository->getStageRegistration($request, 'sidang-akhir');
        $title = is_array($sidangAkhirRegistration) && isset($sidangAkhirRegistration['title'])
            ? $sidangAkhirRegistration['title']
            : 'Rancangan Judul Skripsi Tugas Akhir';

        $contentMap = [
            'skl-sementara' => [
                'filename' => 'SKL_Sementara_Yudisium_RPL.rtf',
                'heading' => 'SURAT KETERANGAN LULUS (SKL) SEMENTARA',
                'body' => "Nomor: 1842/UN40.C/AK/2025\\par\nMenyatakan mahasiswa tersebut di atas telah dinyatakan LULUS Yudisium Sarjana Komputer (S.Kom.) dengan IPK 3.84 (Dengan Pujian / Cum Laude).",
            ],
            'lembar-pengesahan' => [
                'filename' => 'Lembar_Pengesahan_Skripsi_Resmi.rtf',
                'heading' => 'LEMBAR PENGESAHAN NASKAH SKRIPSI RESMI',
                'body' => "Tervalidasi secara digital oleh Ketua Program Studi Rekayasa Perangkat Lunak, Pembimbing I, Pembimbing II, dan Dewan Penguji Sidang Akhir.",
            ],
            'panduan-wisuda' => [
                'filename' => 'Panduan_Teknis_Wisuda_UPI.rtf',
                'heading' => 'PANDUAN TEKNIS UPACARA WISUDA UPI GELOMBANG II TAHUN 2025',
                'body' => "Lokasi: Gymnasium Kampus Bumi Siliwangi, UPI Bandung.\\par\nTanggal: 20 Agustus 2025 (Sesi Pagi 07.30 - 12.00 WIB).\\par\nKuota Pendamping: 2 Orang Tua/Wali.",
            ],
        ];

        if (! array_key_exists($type, $contentMap)) {
            abort(404);
        }

        $doc = $contentMap[$type];
        $safeName = str_replace(['\\', '{', '}'], '', $student['name']);
        $safeNim = str_replace(['\\', '{', '}'], '', $student['nim']);
        $safeTitle = str_replace(['\\', '{', '}'], '', $title);

        $rtf = <<<RTF
{\\rtf1\\ansi\\deff0
{\\fonttbl{\\f0 Times New Roman;}}
\\fs24
\\qc\\b {$doc['heading']}\\b0\\par
\\qc Program Studi Rekayasa Perangkat Lunak - UPI Kampus Cibiru\\par
\\par
\\ql Nama  : {$safeName}\\par
NIM   : {$safeNim}\\par
Judul : {$safeTitle}\\par
\\par
{$doc['body']}\\par
}
RTF;

        return response($rtf, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$doc['filename'].'"',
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
