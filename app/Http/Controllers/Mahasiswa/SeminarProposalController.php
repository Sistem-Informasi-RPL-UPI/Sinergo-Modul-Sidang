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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SeminarProposalController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const THESIS_TRACKS = [
        'Jalur Skripsi',
        'Jalur Artikel',
        'Jalur TTG (Teknologi Tepat Guna)',
    ];

    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['sempro']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Seminar Proposal masih terkunci. Penuhi minimal 2 resume kehadiran sidang sah terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $resumeProgress = DashboardController::buildResumeProgress($request);
        $registration = $repository->getStageRegistration($request, 'sempro');
        $revisionSubmission = $repository->getStageRevision($request, 'sempro');

        $initialView = ($registration !== null && ($registration['status'] ?? '') !== 'failed')
            ? 'status'
            : 'form';

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 4, 'label' => 'Desk Evaluation', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 5, 'label' => 'Hasil', 'statusLabel' => 'Selesai', 'completed' => true],
            ],
            'resultLabel' => 'Layak dengan perbaikan kecil/minor',
            'isPassed' => true,
            'averageScore' => '85,3',
            'registrationStatus' => 'awaiting_revision',
            'schedule' => [
                'dateLabel' => 'Rabu, 12 Nov 2025',
                'timeSlot' => '09.00 - 10.30 WIB',
                'roomName' => 'Ruang Sidang 1 · Gd. Prodi RPL',
            ],
            'assignedExaminers' => [
                ['order' => 1, 'name' => 'Nama Dosen 1'],
                ['order' => 2, 'name' => 'Nama Dosen 2'],
            ],
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Nama Dosen 1',
                    'notes' => [
                        'Perjelas metodologi pengujian perangkat lunak pada Bab 3.',
                        'Tambahkan studi pustaka terkait arsitektur microservices.',
                    ],
                ],
                [
                    'order' => 2,
                    'name' => 'Nama Dosen 2',
                    'notes' => [
                        'Ruang lingkup batasan masalah perlu ditegaskan.',
                        'Perbaiki format kutipan sitasi IEEE.',
                    ],
                ],
            ],
            'downloads' => [
                [
                    'sectionTitle' => 'Hasil Evaluasi Seminar Proposal',
                    'fileName' => 'Hasil_Evaluasi_Seminar_Proposal.docx',
                    'subtitle' => 'Gabungan Catatan Evaluasi Dewan Penguji I & II',
                    'downloadUrl' => '/mahasiswa/seminar-proposal/dokumen/hasil-evaluasi',
                ],
                [
                    'sectionTitle' => 'Template Kartu Bimbingan',
                    'fileName' => 'Template_Kartu_Bimbingan.docx',
                    'subtitle' => 'Minimal 8x bimbingan per pembimbing',
                    'downloadUrl' => '/mahasiswa/seminar-proposal/dokumen/kartu-bimbingan',
                ],
            ],
        ];

        return Inertia::render('Mahasiswa/SeminarProposal/Index', [
            'student' => $student,
            'resumeProgress' => $resumeProgress,
            'thesisTracks' => self::THESIS_TRACKS,
            'registration' => $registration,
            'revisionSubmission' => $revisionSubmission,
            'initialView' => $initialView,
            'fastTrackUnlocked' => $repository->getFastTrackState($request)['rank'] >= 1,
            'legacyArchive' => $repository->buildLegacyArchiveInfo($request, 'sempro'),
            'statusData' => $repository->buildSemproStatusData($request, $fallbackStatusData),
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        $resumeProgress = DashboardController::buildResumeProgress($request);
        $fastTrackRank = $repository->getFastTrackState($request)['rank'];
        if (! $resumeProgress['isRequirementMet'] && $fastTrackRank < 1) {
            throw ValidationException::withMessages([
                'resume' => 'Minimal 2 resume kehadiran sidang sah diperlukan sebelum mendaftar Seminar Proposal.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'thesis_track' => ['required', 'string', Rule::in(self::THESIS_TRACKS)],
            'proposal_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'sias_screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'title.required' => 'Judul proposal wajib diisi.',
            'title.min' => 'Judul proposal minimal 10 karakter.',
            'thesis_track.required' => 'Jalur tugas akhir wajib dipilih.',
            'thesis_track.in' => 'Pilihan jalur tugas akhir tidak valid.',
            'proposal_file.required' => 'Softfile Proposal Tugas Akhir (PDF) wajib diunggah.',
            'proposal_file.mimes' => 'Softfile Proposal Tugas Akhir harus berformat PDF.',
            'turnitin_file.required' => 'Turn It In File Proposal (PDF) wajib diunggah.',
            'turnitin_file.mimes' => 'Turn It In File Proposal harus berformat PDF.',
            'sias_screenshot.required' => 'Screenshot Upload pada SIAS wajib diunggah.',
            'sias_screenshot.mimes' => 'Screenshot Upload SIAS harus berformat JPG, JPEG, PNG, atau PDF.',
        ]);

        $proposalFile = $request->file('proposal_file');
        $turnitinFile = $request->file('turnitin_file');
        $siasFile = $request->file('sias_screenshot');

        $storage = app(UploadStorageService::class);
        $proposalPath = $storage->putFileAs(
            'sempro',
            $proposalFile,
            Str::uuid()->toString().'.'.($proposalFile->extension() ?: 'pdf')
        );
        $turnitinPath = $storage->putFileAs(
            'sempro',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $siasPath = $storage->putFileAs(
            'sempro',
            $siasFile,
            Str::uuid()->toString().'.'.($siasFile->extension() ?: 'jpg')
        );

        $repository->saveStageRegistration($request, 'sempro', [
            'title' => $validated['title'],
            'thesisTrack' => $validated['thesis_track'],
            'researchField' => $validated['thesis_track'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'proposalFileName' => FilenameSanitizer::sanitize($proposalFile->getClientOriginalName(), 'proposal_tugas_akhir.pdf'),
            'proposalFileSize' => $this->formatBytes((int) $proposalFile->getSize()),
            'proposalPath' => $proposalPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin_proposal.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'siasFileName' => FilenameSanitizer::sanitize($siasFile->getClientOriginalName(), 'sias.png'),
            'siasFileSize' => $this->formatBytes((int) $siasFile->getSize()),
            'siasPath' => $siasPath,
        ], $validated['title'], $validated['thesis_track'], $validated['thesis_track']);

        return redirect()
            ->route('mahasiswa.sempro.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Seminar Proposal berhasil dikirim.');
    }

    public function storeRevision(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'sempro') === null) {
            throw ValidationException::withMessages([
                'revision_file' => 'Anda belum memiliki pendaftaran Seminar Proposal yang aktif.',
            ]);
        }

        $request->validate([
            'revision_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'revision_file.required' => 'File perbaikan proposal (PDF) wajib diunggah.',
            'revision_file.mimes' => 'File perbaikan proposal harus berformat PDF.',
        ]);

        $revisionFile = $request->file('revision_file');
        $revisionPath = app(UploadStorageService::class)->putFileAs(
            'sempro/revisions',
            $revisionFile,
            Str::uuid()->toString().'.'.($revisionFile->extension() ?: 'pdf')
        );

        $repository->saveStageRevision($request, 'sempro', [
            'fileName' => FilenameSanitizer::sanitize($revisionFile->getClientOriginalName(), 'perbaikan_sempro.pdf'),
            'fileSize' => $this->formatBytes((int) $revisionFile->getSize()),
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'filePath' => $revisionPath,
        ]);

        return redirect()
            ->route('mahasiswa.sempro.index', ['tab' => 'status'])
            ->with('success', 'Berkas perbaikan proposal berhasil dikirim.');
    }

    public function downloadDocument(
        Request $request,
        string $type,
        MahasiswaPortalRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $student = DashboardController::resolveStudentSummary($request);
        $registration = $repository->getStageRegistration($request, 'sempro');
        $title = is_array($registration) && ! empty($registration['title'])
            ? (string) $registration['title']
            : 'Rancangan Judul Proposal Tugas Akhir';

        $cohort = preg_match('/^(\d{2})/', (string) $student['nim'], $matches)
            ? '20'.$matches[1]
            : '-';

        $statusData = $repository->buildSemproStatusData($request, [
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Penguji 1',
                    'notes' => [
                        'Perjelas metodologi pengujian perangkat lunak pada Bab 3.',
                        'Tambahkan studi pustaka terkait arsitektur sistem yang diusulkan.',
                    ],
                ],
                [
                    'order' => 2,
                    'name' => 'Penguji 2',
                    'notes' => [
                        'Ruang lingkup batasan masalah perlu ditegaskan.',
                        'Perbaiki format kutipan sitasi sesuai pedoman.',
                    ],
                ],
            ],
            'downloads' => [],
        ]);

        $examiners = collect($statusData['examiners'] ?? [])->keyBy('order');

        if ($type === 'kartu-bimbingan') {
            $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
            $sessions = collect($guidanceSummary['sessions'] ?? []);

            $mapSessions = static fn (int $slot): array => $sessions
                ->where('supervisorSlot', $slot)
                ->values()
                ->map(static fn (array $item): array => [
                    'date' => (string) ($item['sessionDate'] ?? '-'),
                    'topic' => (string) ($item['topic'] ?? '-'),
                    'note' => (string) ($item['notes'] ?? '-'),
                    'status' => (string) ($item['status'] ?? 'Menunggu'),
                ])
                ->all();

            $binary = $generator->buildKartuBimbingan([
                'studentName' => $student['name'],
                'nim' => $student['nim'],
                'title' => $title,
                'supervisor1' => $guidanceSummary['supervisors'][0]['name'] ?? '-',
                'supervisor2' => $guidanceSummary['supervisors'][1]['name'] ?? '-',
                'p1Sessions' => $mapSessions(1),
                'p2Sessions' => $mapSessions(2),
            ]);

            $filename = 'Template_Kartu_Bimbingan.docx';
        } elseif ($type === 'hasil-evaluasi') {
            $combinedNotes = [];
            foreach ($examiners->sortBy('order') as $examiner) {
                $exName = (string) ($examiner['name'] ?? ('Penguji '.$examiner['order']));
                $exNoteLines = is_array($examiner['notes'] ?? null)
                    ? array_values(array_filter(array_map('trim', $examiner['notes']), static fn (string $n): bool => $n !== ''))
                    : [];
                $combinedNotes[] = 'Penguji '.$examiner['order'].' ('.$exName.'): '
                    .($exNoteLines !== [] ? implode(' ', $exNoteLines) : 'Tidak ada catatan tambahan.');
            }

            if ($combinedNotes === []) {
                $combinedNotes = ['Belum ada catatan evaluasi dari Dewan Penguji.'];
            }

            $binary = $generator->buildFormRevisiSempro([
                'periodLabel' => 'Periode '.now()->translatedFormat('F Y'),
                'studentName' => $student['name'],
                'nim' => $student['nim'],
                'cohort' => $cohort,
                'title' => $title,
                'notes' => $combinedNotes,
            ]);

            $filename = 'Hasil_Evaluasi_Seminar_Proposal.docx';
        } elseif (in_array($type, ['revisi-penguji-1', 'revisi-penguji-2'], true)) {
            $order = $type === 'revisi-penguji-1' ? 1 : 2;
            $examiner = $examiners->get($order);
            $notes = is_array($examiner) && ! empty($examiner['notes'])
                ? array_values($examiner['notes'])
                : ['Belum ada catatan evaluasi dari Penguji '.$order.'.'];

            $binary = $generator->buildFormRevisiSempro([
                'periodLabel' => 'Periode '.now()->translatedFormat('F Y'),
                'studentName' => $student['name'],
                'nim' => $student['nim'],
                'cohort' => $cohort,
                'title' => $title,
                'notes' => $notes,
            ]);

            $filename = "Revisi_Sempro_Penguji_{$order}.docx";
        } else {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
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
