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

class SidangKelayakanController extends Controller
{
    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['kelayakan']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Sidang Kelayakan masih terkunci. Selesaikan Seminar Proposal terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $semproRegistration = $repository->getStageRegistration($request, 'sempro');
        $fastTrack = $repository->getFastTrackState($request);
        $fastTrackBypassedSempro = $fastTrack['rank'] >= 2;
        $semproCompleted = ($repository->isStageCompleted($request, 'sempro') && $repository->hasAssignedSupervisors($request))
            || $fastTrackBypassedSempro;
        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        $registration = $repository->getStageRegistration($request, 'kelayakan');
        $revisionSubmission = $repository->getStageRevision($request, 'kelayakan');

        $initialView = ($registration !== null && ($registration['status'] ?? '') !== 'failed')
            ? 'status'
            : 'form';

        $supervisors = array_map(
            fn (array $sup): string => $sup['name'],
            $guidanceSummary['supervisors']
        );

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
            ],
            'finalScore' => '85,3',
            'conclusionLabel' => 'Layak dengan perbaikan kecil/minor',
            'conclusionTone' => 'passed',
            'canReapply' => false,
            'schedule' => [
                'dateLabel' => 'Senin, 12 Mei 2025',
                'timeSlot' => '08:30 - 10:00 WIB',
                'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                'mode' => 'Tatap Muka (Offline)',
            ],
            'supervisors' => $supervisors,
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
                    'substansiPenelitian' => 'Lampirkan contoh instrumen validasi pengguna secara ringkas pada bagian lampiran proposal.',
                ],
            ],
            'downloads' => [
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 1',
                    'fileName' => 'Revisi_Kelayakan_Penguji_1.docx',
                    'subtitle' => 'Form Catatan Perbaikan Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-1',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 2',
                    'fileName' => 'Revisi_Kelayakan_Penguji_2.docx',
                    'subtitle' => 'Form Catatan Perbaikan Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-2',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 3',
                    'fileName' => 'Revisi_Kelayakan_Penguji_3.docx',
                    'subtitle' => 'Form Catatan Perbaikan Resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-3',
                ],
            ],
        ];

        return Inertia::render('Mahasiswa/SidangKelayakan/Index', [
            'student' => $student,
            'semproCompleted' => $semproCompleted,
            'semproTitle' => is_array($semproRegistration) ? ($semproRegistration['title'] ?? null) : ($fastTrack['title'] ?? null),
            'guidanceSummary' => $guidanceSummary,
            'supervisors' => $supervisors,
            'registration' => $registration,
            'revisionSubmission' => $revisionSubmission,
            'initialView' => $initialView,
            'fastTrackUnlocked' => $fastTrackBypassedSempro,
            'legacyArchive' => $repository->buildLegacyArchiveInfo($request, 'kelayakan'),
            'requirements' => [
                ['label' => 'Periode Pendaftaran dibuka', 'met' => true],
                ['label' => 'Seminar Proposal lulus', 'met' => $semproCompleted],
                [
                    'label' => sprintf('Bimbingan Pembimbing 1: %d dari %d', $guidanceSummary['p1Count'], $guidanceSummary['requiredCount']),
                    'met' => $fastTrackBypassedSempro || $guidanceSummary['p1Count'] >= $guidanceSummary['requiredCount'],
                ],
                [
                    'label' => sprintf('Bimbingan Pembimbing 2: %d dari %d', $guidanceSummary['p2Count'], $guidanceSummary['requiredCount']),
                    'met' => $fastTrackBypassedSempro || $guidanceSummary['p2Count'] >= $guidanceSummary['requiredCount'],
                ],
            ],
            'statusData' => $repository->buildKelayakanStatusData($request, $supervisors, $fallbackStatusData),
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        $fastTrackRank = $repository->getFastTrackState($request)['rank'];

        if ((! $repository->isStageCompleted($request, 'sempro') || ! $repository->hasAssignedSupervisors($request)) && $fastTrackRank < 2) {
            throw ValidationException::withMessages([
                'sempro' => 'Seminar Proposal harus dinyatakan lulus dan Dosen Pembimbing ditetapkan sebelum mendaftar Sidang Kelayakan.',
            ]);
        }

        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        if (! $guidanceSummary['isRequirementMet'] && $fastTrackRank < 2) {
            throw ValidationException::withMessages([
                'bimbingan' => 'Minimal 8 sesi bimbingan bersama Pembimbing 1 dan Pembimbing 2 wajib dipenuhi.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'transcript_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'guidance_card_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'title.required' => 'Judul skripsi wajib diisi.',
            'title.min' => 'Judul skripsi minimal 10 karakter.',
            'draft_file.required' => 'Softfile Skripsi dengan Lampiran Lembar Persetujuan Sidang (PDF) wajib diunggah.',
            'draft_file.mimes' => 'Softfile Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Turn It In File Skripsi (kurang dari 20%) wajib diunggah.',
            'turnitin_file.mimes' => 'Turn It In File Skripsi harus berformat PDF.',
            'transcript_file.required' => 'Softfile Transkrip Nilai SIAK / student.upi.edu (PDF) wajib diunggah.',
            'transcript_file.mimes' => 'Softfile Transkrip Nilai harus berformat PDF.',
            'guidance_card_file.required' => 'Form Bimbingan yang telah ditandatangani Pembimbing ke-1 dan ke-2 wajib diunggah.',
            'guidance_card_file.mimes' => 'Form Bimbingan harus berformat PDF, JPG, JPEG, atau PNG.',
        ]);

        $draftFile = $request->file('draft_file');
        $turnitinFile = $request->file('turnitin_file');
        $transcriptFile = $request->file('transcript_file');
        $guidanceCardFile = $request->file('guidance_card_file');

        $storage = app(UploadStorageService::class);
        $draftPath = $storage->putFileAs(
            'kelayakan',
            $draftFile,
            Str::uuid()->toString().'.'.($draftFile->extension() ?: 'pdf')
        );
        $turnitinPath = $storage->putFileAs(
            'kelayakan',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $transcriptPath = $storage->putFileAs(
            'kelayakan',
            $transcriptFile,
            Str::uuid()->toString().'.'.($transcriptFile->extension() ?: 'pdf')
        );
        $guidanceCardPath = $storage->putFileAs(
            'kelayakan',
            $guidanceCardFile,
            Str::uuid()->toString().'.'.($guidanceCardFile->extension() ?: 'pdf')
        );

        $repository->saveStageRegistration($request, 'kelayakan', [
            'title' => $validated['title'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'draftFileName' => FilenameSanitizer::sanitize($draftFile->getClientOriginalName(), 'draft_kelayakan.pdf'),
            'draftFileSize' => $this->formatBytes((int) $draftFile->getSize()),
            'draftPath' => $draftPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin_kelayakan.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'guidanceCardFileName' => FilenameSanitizer::sanitize($guidanceCardFile->getClientOriginalName(), 'kartu_bimbingan.pdf'),
            'guidanceCardFileSize' => $this->formatBytes((int) $guidanceCardFile->getSize()),
            'guidanceCardPath' => $guidanceCardPath,
            'transcriptFileName' => FilenameSanitizer::sanitize($transcriptFile->getClientOriginalName(), 'transkrip.pdf'),
            'transcriptFileSize' => $this->formatBytes((int) $transcriptFile->getSize()),
            'transcriptPath' => $transcriptPath,
        ], $validated['title']);

        return redirect()
            ->route('mahasiswa.kelayakan.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Sidang Kelayakan berhasil dikirim.');
    }

    public function storeRevision(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'kelayakan') === null) {
            throw ValidationException::withMessages([
                'revision_file' => 'Anda belum memiliki pendaftaran Sidang Kelayakan yang aktif.',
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
            'kelayakan/revisions',
            $revisionFile,
            Str::uuid()->toString().'.'.($revisionFile->extension() ?: 'pdf')
        );

        $repository->saveStageRevision($request, 'kelayakan', [
            'fileName' => FilenameSanitizer::sanitize($revisionFile->getClientOriginalName(), 'perbaikan_kelayakan.pdf'),
            'fileSize' => $this->formatBytes((int) $revisionFile->getSize()),
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'filePath' => $revisionPath,
        ]);

        return redirect()
            ->route('mahasiswa.kelayakan.index', ['tab' => 'status'])
            ->with('success', 'Berkas perbaikan skripsi Sidang Kelayakan berhasil dikirim.');
    }

    public function downloadDocument(
        Request $request,
        string $type,
        MahasiswaPortalRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $filenameMap = [
            'revisi-penguji-1' => 'Revisi_Kelayakan_Penguji_1.docx',
            'revisi-penguji-2' => 'Revisi_Kelayakan_Penguji_2.docx',
            'revisi-penguji-3' => 'Revisi_Kelayakan_Penguji_3.docx',
            'form-revisi' => 'Form_Catatan_Perbaikan_Sidang_Kelayakan.docx',
        ];

        if (! array_key_exists($type, $filenameMap)) {
            abort(404);
        }

        $student = DashboardController::resolveStudentSummary($request);
        $registration = $repository->getStageRegistration($request, 'kelayakan');
        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        $supervisors = array_map(
            static fn (array $sup): string => $sup['name'],
            $guidanceSummary['supervisors']
        );

        $title = is_array($registration) && isset($registration['title'])
            ? (string) $registration['title']
            : 'Rancangan Judul Skripsi Tugas Akhir';

        $statusData = $repository->buildKelayakanStatusData($request, $supervisors, [
            'conclusionLabel' => 'Layak dengan perbaikan kecil/minor',
            'schedule' => ['dateLabel' => '-'],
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
        $examinerList = [];
        for ($order = 1; $order <= 3; $order++) {
            $item = $examinersByOrder->get($order, []);
            $examinerList[] = [
                'tataTulis' => (string) ($item['tataTulis'] ?? '-'),
                'penguasaanKonsep' => (string) ($item['penguasaanKonsep'] ?? '-'),
                'substansiPenelitian' => (string) ($item['substansiPenelitian'] ?? '-'),
            ];
        }

        $binary = $generator->buildFormRevisiKelayakan([
            'studentName' => $student['name'],
            'nim' => $student['nim'],
            'title' => $title,
            'defenseDate' => (string) ($statusData['schedule']['dateLabel'] ?? '-'),
            'supervisor1' => $supervisors[0] ?? '-',
            'supervisor2' => $supervisors[1] ?? '-',
            'statusLabel' => (string) ($statusData['conclusionLabel'] ?? 'Layak dengan perbaikan kecil/minor'),
            'examiners' => $examinerList,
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
