<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\GuidanceSession;
use App\Models\ThesisProject;
use App\Services\MahasiswaPortalRepository;
use App\Services\OfficialDocumentGenerator;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BimbinganController extends Controller
{
    public const REQUIRED_SESSIONS_PER_SUPERVISOR = 8;

    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['bimbingan']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Bimbingan masih terkunci. Seminar Proposal harus dinyatakan lulus dan Dosen Pembimbing ditetapkan oleh Kaprodi terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $semproCompleted = ($repository->isStageCompleted($request, 'sempro') && $repository->hasAssignedSupervisors($request))
            || $repository->getFastTrackState($request)['rank'] >= 2;
        $guidanceSummary = self::buildGuidanceSummary($request);

        return Inertia::render('Mahasiswa/Bimbingan/Index', [
            'student' => $student,
            'semproCompleted' => $semproCompleted,
            'guidanceSummary' => $guidanceSummary,
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && ! DashboardController::resolveStageAccess($request)['bimbingan']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Bimbingan masih terkunci. Seminar Proposal harus dinyatakan lulus dan Dosen Pembimbing ditetapkan oleh Kaprodi terlebih dahulu.');
        }

        $validated = $request->validate([
            'supervisor_slot' => ['required', 'integer', 'in:1,2'],
            'session_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'min:5', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'supervisor_slot.required' => 'Pembimbing wajib dipilih.',
            'session_date.required' => 'Tanggal bimbingan wajib diisi.',
            'topic.required' => 'Topik bimbingan wajib diisi.',
            'topic.min' => 'Topik bimbingan minimal 5 karakter.',
        ]);

        $repository->addGuidanceSession($request, $validated);

        return redirect()
            ->route('mahasiswa.bimbingan.index')
            ->with('success', 'Sesi bimbingan berhasil ditambahkan.');
    }

    public function downloadCard(
        Request $request,
        MahasiswaPortalRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse|RedirectResponse {
        $summary = self::buildGuidanceSummary($request);
        if ($repository->isPersistedStudent($request->user()) && ! $summary['isRequirementMet']) {
            return redirect()
                ->route('mahasiswa.bimbingan.index')
                ->with('warning', 'Kartu Bimbingan baru dapat diunduh setelah minimal 8 sesi Pembimbing 1 dan 8 sesi Pembimbing 2 disahkan.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $title = 'Rancangan Tugas Akhir Program Studi Rekayasa Perangkat Lunak';
        $supervisor1 = 'Pembimbing 1';
        $supervisor2 = 'Pembimbing 2';
        $p1Sessions = [];
        $p2Sessions = [];

        $user = $request->user();
        if ($repository->isPersistedStudent($user)) {
            $project = ThesisProject::query()
                ->with(['supervisor1', 'supervisor2', 'guidanceSessions' => fn ($q) => $q->orderBy('session_number')])
                ->where('student_id', $user->id)
                ->first();

            if ($project !== null) {
                $title = $project->title ?: $title;
                $supervisor1 = $project->supervisor1?->name ?? $supervisor1;
                $supervisor2 = $project->supervisor2?->name ?? $supervisor2;

                $mapModelSessions = static fn (int $slot): array => $project->guidanceSessions
                    ->where('supervisor_slot', $slot)
                    ->values()
                    ->map(static fn (GuidanceSession $session): array => [
                        'date' => $session->session_date?->format('Y-m-d') ?? '-',
                        'topic' => $session->student_material,
                        'note' => $session->lecturer_note ?: '-',
                        'status' => match ($session->status) {
                            'approved' => 'Disetujui',
                            'revision', 'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        },
                    ])
                    ->all();

                $p1Sessions = $mapModelSessions(1);
                $p2Sessions = $mapModelSessions(2);
            }
        } else {
            $summary = self::buildGuidanceSummary($request);
            $supervisor1 = $summary['supervisors'][0]['name'] ?? $supervisor1;
            $supervisor2 = $summary['supervisors'][1]['name'] ?? $supervisor2;
            $semproReg = $repository->getStageRegistration($request, 'sempro');
            if (is_array($semproReg) && ! empty($semproReg['title'])) {
                $title = (string) $semproReg['title'];
            }

            $mapSummarySessions = static fn (int $slot): array => collect($summary['sessions'])
                ->where('supervisorSlot', $slot)
                ->values()
                ->map(static fn (array $session): array => [
                    'date' => (string) ($session['sessionDate'] ?? '-'),
                    'topic' => (string) ($session['topic'] ?? '-'),
                    'note' => (string) ($session['notes'] ?? '-'),
                    'status' => (string) ($session['status'] ?? 'Menunggu'),
                ])
                ->all();

            $p1Sessions = $mapSummarySessions(1);
            $p2Sessions = $mapSummarySessions(2);
        }

        $binary = $generator->buildKartuBimbingan([
            'studentName' => $student['name'],
            'nim' => $student['nim'],
            'title' => $title,
            'supervisor1' => $supervisor1,
            'supervisor2' => $supervisor2,
            'p1Sessions' => $p1Sessions,
            'p2Sessions' => $p2Sessions,
        ]);

        $safeFileName = FilenameSanitizer::sanitize("Kartu_Bimbingan_{$student['nim']}.docx", 'Kartu_Bimbingan.docx');

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$safeFileName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{
     *     p1Count: int,
     *     p2Count: int,
     *     requiredCount: int,
     *     isRequirementMet: bool,
     *     supervisors: array<int, array{slot: int, label: string, name: string}>,
     *     sessions: array<int, array<string, mixed>>
     * }
     */
    public static function buildGuidanceSummary(Request $request): array
    {
        return app(MahasiswaPortalRepository::class)->getGuidanceSummary($request, self::baselineSessions());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function baselineSessions(): array
    {
        $p1Topics = [
            'Penyelarasan revisi Seminar Proposal Bab I–II',
            'Validasi kebutuhan sistem & use case diagram',
            'Perancangan arsitektur aplikasi & ERD MySQL',
            'Review rancangan antarmuka & desain responsif',
            'Evaluasi implementasi modul autentikasi SSO',
            'Peninjauan modul pendaftaran & unggah dokumen',
            'Review Bab III metodologi penelitian & pengujian',
            'Finalisasi draf skripsi & persetujuan Sidang Kelayakan',
        ];

        $p2Topics = [
            'Diskusi perbaikan instrumen penelitian Sempro',
            'Standardisasi penulisan akademik & sitasi IEEE',
            'Peninjauan struktur basis data & validasi input',
            'Uji coba fungsionalitas alur utama mahasiswa',
            'Review skenario uji kelayakan perangkat lunak',
            'Pengecekan hasil uji kemiripan Turnitin awal',
            'Revisi penulisan Bab IV hasil implementasi',
            'Persetujuan maju Sidang Kelayakan',
        ];

        $sessions = [];
        foreach ($p1Topics as $idx => $topic) {
            $sessions[] = [
                'id' => 'p1-'.($idx + 1),
                'supervisorSlot' => 1,
                'supervisorName' => 'Yulia Retnowati, M.Kom.',
                'sessionDate' => sprintf('2025-05-%02d', 5 + ($idx * 3)),
                'topic' => $topic,
                'notes' => 'Disetujui pada sesi bimbingan ke-'.($idx + 1).'.',
                'status' => 'Disetujui',
            ];
        }

        foreach ($p2Topics as $idx => $topic) {
            $sessions[] = [
                'id' => 'p2-'.($idx + 1),
                'supervisorSlot' => 2,
                'supervisorName' => 'Siti Aminah, S.T., M.T.',
                'sessionDate' => sprintf('2025-05-%02d', 6 + ($idx * 3)),
                'topic' => $topic,
                'notes' => 'Disetujui pada sesi bimbingan ke-'.($idx + 1).'.',
                'status' => 'Disetujui',
            ];
        }

        return $sessions;
    }
}
