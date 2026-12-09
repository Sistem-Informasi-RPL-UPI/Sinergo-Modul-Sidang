<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
