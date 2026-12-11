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
                ['number' => 2, 'label' => 'Verifikasi & Jadwal Yudisium', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 3, 'label' => 'Pelaksanaan Yudisium', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 4, 'label' => 'ACC & Hasil Yudisium', 'statusLabel' => 'Selesai', 'completed' => true],
            ],
            'status' => 'approved',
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
            'yudisiumSchedule' => [
                'status' => 'approved',
                'dateLabel' => 'Kamis, 10 Jul 2025',
                'statusLabel' => 'Yudisium Terlaksana & Di-ACC Kaprodi',
                'plannedPredicate' => 'Dengan Pujian (Cum Laude)',
                'note' => 'Hasil Yudisium telah resmi ditetapkan dan disahkan oleh Ketua Program Studi.',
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
            'git_repo_url' => ['nullable', 'required_without:source_code_zip', 'url:http,https', 'max:255'],
            'source_code_zip' => ['nullable', 'required_without:git_repo_url', 'file', 'mimes:zip', 'max:51200'],
            'declaration_accepted' => ['accepted'],
            'final_thesis_file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'repository_receipt_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'revision_form_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'ieee_article_file' => ['required', 'file', 'mimes:doc,docx,pdf', 'max:15360'],
            'article_submit_proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'linkedin_screenshot_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'library_handover_photo_file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'alumni_donation_proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'git_repo_url.required_without' => 'Isi URL repositori Git atau unggah Source Code Aplikasi (.zip).',
            'git_repo_url.url' => 'URL repositori harus diawali http:// atau https://.',
            'source_code_zip.required_without' => 'Unggah Source Code Aplikasi (.zip) atau isi URL repositori Git.',
            'source_code_zip.mimes' => 'Berkas source code aplikasi harus berformat ZIP (.zip).',
            'source_code_zip.max' => 'Ukuran file source code (.zip) maksimal 50 MB.',
            'declaration_accepted.accepted' => 'Anda harus menyetujui pernyataan kebenaran data yudisium.',
            'final_thesis_file.required' => 'Softfile Skripsi lengkap TTD & pernyataan tidak plagiarisme bermaterai (PDF) wajib diunggah.',
            'final_thesis_file.mimes' => 'Softfile Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Turn It In File Skripsi (PDF) wajib diunggah.',
            'turnitin_file.mimes' => 'Turn It In File Skripsi harus berformat PDF.',
            'repository_receipt_file.required' => 'Screenshot Unggah Mandiri File Skripsi di Repository UPI wajib diunggah.',
            'repository_receipt_file.mimes' => 'Screenshot Repository UPI harus berformat JPG, PNG, JPEG, atau PDF.',
            'revision_form_file.required' => 'Form Revisi yang ditandatangani Para Penguji dan Kaprodi wajib diunggah.',
            'revision_form_file.mimes' => 'Form Revisi harus berformat PDF, JPG, JPEG, atau PNG.',
            'ieee_article_file.required' => 'Draft Artikel Format IEEE (.docx/.doc/.pdf) wajib diunggah.',
            'ieee_article_file.mimes' => 'Draft Artikel harus berformat DOCX, DOC, atau PDF.',
            'article_submit_proof_file.required' => 'Bukti Submit Artikel wajib diunggah.',
            'article_submit_proof_file.mimes' => 'Bukti Submit Artikel harus berformat PDF, JPG, JPEG, atau PNG.',
            'linkedin_screenshot_file.required' => 'Screenshot Akun LinkedIn wajib diunggah.',
            'linkedin_screenshot_file.mimes' => 'Screenshot LinkedIn harus berformat JPG, PNG, JPEG, atau PDF.',
            'library_handover_photo_file.required' => 'Foto bukti penyerahan 1 rangkap skripsi fisik ke Perpustakaan (Jilid Biru Navy) wajib diunggah.',
            'library_handover_photo_file.mimes' => 'Foto penyerahan ke Perpustakaan harus berformat JPG, JPEG, atau PNG.',
            'alumni_donation_proof_file.required' => 'Bukti Donasi Kontribusi Alumni via QRIS RPL UPI wajib diunggah.',
            'alumni_donation_proof_file.mimes' => 'Bukti Donasi QRIS harus berformat JPG, PNG, JPEG, atau PDF.',
        ]);

        $finalThesisFile = $request->file('final_thesis_file');
        $turnitinFile = $request->file('turnitin_file');
        $repoReceiptFile = $request->file('repository_receipt_file');
        $revisionFormFile = $request->file('revision_form_file');
        $ieeeArticleFile = $request->file('ieee_article_file');
        $articleSubmitProofFile = $request->file('article_submit_proof_file');
        $linkedinScreenshotFile = $request->file('linkedin_screenshot_file');
        $sourceCodeZipFile = $request->file('source_code_zip');
        $libraryHandoverPhotoFile = $request->file('library_handover_photo_file');
        $alumniDonationProofFile = $request->file('alumni_donation_proof_file');

        $storage = app(UploadStorageService::class);
        $finalThesisPath = $storage->putFileAs(
            'yudisium',
            $finalThesisFile,
            Str::uuid()->toString().'.'.($finalThesisFile->extension() ?: 'pdf')
        );
        $turnitinPath = $storage->putFileAs(
            'yudisium',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $repoReceiptPath = $storage->putFileAs(
            'yudisium',
            $repoReceiptFile,
            Str::uuid()->toString().'.'.($repoReceiptFile->extension() ?: 'png')
        );
        $revisionFormPath = $storage->putFileAs(
            'yudisium',
            $revisionFormFile,
            Str::uuid()->toString().'.'.($revisionFormFile->extension() ?: 'pdf')
        );
        $ieeeArticlePath = $storage->putFileAs(
            'yudisium',
            $ieeeArticleFile,
            Str::uuid()->toString().'.'.($ieeeArticleFile->extension() ?: 'docx')
        );
        $articleSubmitProofPath = $storage->putFileAs(
            'yudisium',
            $articleSubmitProofFile,
            Str::uuid()->toString().'.'.($articleSubmitProofFile->extension() ?: 'pdf')
        );
        $linkedinScreenshotPath = $storage->putFileAs(
            'yudisium',
            $linkedinScreenshotFile,
            Str::uuid()->toString().'.'.($linkedinScreenshotFile->extension() ?: 'png')
        );
        $sourceCodeZipPath = $sourceCodeZipFile !== null
            ? $storage->putFileAs('yudisium', $sourceCodeZipFile, Str::uuid()->toString().'.zip')
            : null;
        $libraryHandoverPhotoPath = $storage->putFileAs(
            'yudisium',
            $libraryHandoverPhotoFile,
            Str::uuid()->toString().'.'.($libraryHandoverPhotoFile->extension() ?: 'jpg')
        );
        $alumniDonationProofPath = $storage->putFileAs(
            'yudisium',
            $alumniDonationProofFile,
            Str::uuid()->toString().'.'.($alumniDonationProofFile->extension() ?: 'png')
        );

        $repository->saveYudisiumRegistration($request, [
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'gitRepoUrl' => trim((string) ($validated['git_repo_url'] ?? '')),
            'finalThesisFileName' => FilenameSanitizer::sanitize($finalThesisFile->getClientOriginalName(), 'skripsi_final_ttd.pdf'),
            'finalThesisFileSize' => $this->formatBytes((int) $finalThesisFile->getSize()),
            'finalThesisPath' => $finalThesisPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin_skripsi.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'repositoryReceiptFileName' => FilenameSanitizer::sanitize($repoReceiptFile->getClientOriginalName(), 'ss_repository_upi.png'),
            'repositoryReceiptFileSize' => $this->formatBytes((int) $repoReceiptFile->getSize()),
            'repositoryReceiptPath' => $repoReceiptPath,
            'revisionFormFileName' => FilenameSanitizer::sanitize($revisionFormFile->getClientOriginalName(), 'form_revisi_yudisium.pdf'),
            'revisionFormFileSize' => $this->formatBytes((int) $revisionFormFile->getSize()),
            'revisionFormPath' => $revisionFormPath,
            'ieeeArticleFileName' => FilenameSanitizer::sanitize($ieeeArticleFile->getClientOriginalName(), 'draft_artikel_ieee.docx'),
            'ieeeArticleFileSize' => $this->formatBytes((int) $ieeeArticleFile->getSize()),
            'ieeeArticlePath' => $ieeeArticlePath,
            'articleSubmitProofFileName' => FilenameSanitizer::sanitize($articleSubmitProofFile->getClientOriginalName(), 'bukti_submit_artikel.pdf'),
            'articleSubmitProofFileSize' => $this->formatBytes((int) $articleSubmitProofFile->getSize()),
            'articleSubmitProofPath' => $articleSubmitProofPath,
            'linkedinScreenshotFileName' => FilenameSanitizer::sanitize($linkedinScreenshotFile->getClientOriginalName(), 'ss_linkedin.png'),
            'linkedinScreenshotFileSize' => $this->formatBytes((int) $linkedinScreenshotFile->getSize()),
            'linkedinScreenshotPath' => $linkedinScreenshotPath,
            'sourceCodeZipFileName' => $sourceCodeZipFile !== null
                ? FilenameSanitizer::sanitize($sourceCodeZipFile->getClientOriginalName(), 'source_code_aplikasi.zip')
                : null,
            'sourceCodeZipFileSize' => $sourceCodeZipFile !== null
                ? $this->formatBytes((int) $sourceCodeZipFile->getSize())
                : null,
            'sourceCodeZipPath' => $sourceCodeZipPath,
            'libraryHandoverPhotoFileName' => FilenameSanitizer::sanitize($libraryHandoverPhotoFile->getClientOriginalName(), 'foto_serah_perpus.jpg'),
            'libraryHandoverPhotoFileSize' => $this->formatBytes((int) $libraryHandoverPhotoFile->getSize()),
            'libraryHandoverPhotoPath' => $libraryHandoverPhotoPath,
            'alumniDonationProofFileName' => FilenameSanitizer::sanitize($alumniDonationProofFile->getClientOriginalName(), 'bukti_donasi_qris.png'),
            'alumniDonationProofFileSize' => $this->formatBytes((int) $alumniDonationProofFile->getSize()),
            'alumniDonationProofPath' => $alumniDonationProofPath,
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
