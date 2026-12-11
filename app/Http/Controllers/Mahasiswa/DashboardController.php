<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ThesisProject;
use App\Services\MahasiswaPortalRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public const REQUIRED_APPROVED_RESUMES = 2;

    public function beranda(Request $request, MahasiswaPortalRepository $repository): Response
    {
        $resumeProgress = self::buildResumeProgress($request);
        $isRequirementMet = $resumeProgress['isRequirementMet'];
        $semproRegistration = $repository->getStageRegistration($request, 'sempro');
        $kelayakanRegistration = $repository->getStageRegistration($request, 'kelayakan');
        $sidangAkhirRegistration = $repository->getStageRegistration($request, 'sidang-akhir');
        $yudisiumRegistration = $repository->getYudisiumRegistration($request);
        $fastTrack = $repository->getFastTrackState($request);
        $fastTrackRank = $fastTrack['rank'];
        $scheduleGroups = $repository->getPublishedScheduleGroups($request, $resumeProgress['items'], self::baseSchedules());
        $featuredGroup = $scheduleGroups[0] ?? null;

        $semproRank = ThesisProject::stageRank('sempro');
        $kelayakanRank = ThesisProject::stageRank('kelayakan');
        $sidangAkhirRank = ThesisProject::stageRank('sidang-akhir');
        $yudisiumRank = ThesisProject::stageRank('yudisium');

        $semproCompleted = $repository->isStageCompleted($request, 'sempro');
        $hasSupervisors = $repository->hasAssignedSupervisors($request);
        $semproReadyForGuidance = $semproCompleted && $hasSupervisors;
        $kelayakanCompleted = $repository->isStageCompleted($request, 'kelayakan');
        $sidangAkhirCompleted = $repository->isStageCompleted($request, 'sidang-akhir');

        $semproStatus = $semproRegistration
            ? 'in_progress'
            : ($fastTrackRank > $semproRank
                ? 'completed'
                : (($isRequirementMet || $fastTrackRank === $semproRank) ? 'available' : 'locked'));

        $kelayakanStatus = $kelayakanRegistration
            ? 'in_progress'
            : ($fastTrackRank > $kelayakanRank
                ? 'completed'
                : (($semproReadyForGuidance || $fastTrackRank === $kelayakanRank) ? 'available' : 'locked'));

        $sidangAkhirStatus = $sidangAkhirRegistration
            ? 'in_progress'
            : ($fastTrackRank > $sidangAkhirRank
                ? 'completed'
                : (($kelayakanCompleted || $fastTrackRank === $sidangAkhirRank) ? 'available' : 'locked'));

        $yudisiumStatus = $yudisiumRegistration
            ? 'in_progress'
            : (($sidangAkhirCompleted || $fastTrackRank >= $yudisiumRank) ? 'available' : 'locked');

        return Inertia::render('Mahasiswa/Beranda', [
            'student' => self::resolveStudentSummary($request),
            'featuredScheduleDate' => $featuredGroup['dateLabel'] ?? 'Jadwal Sidang Belum Tersedia',
            'featuredSchedules' => $featuredGroup ? array_slice($featuredGroup['sessions'], 0, 2) : [],
            'stages' => [
                [
                    'orderLabel' => 'Tahap 01',
                    'title' => 'Seminar Proposal',
                    'slug' => 'sempro',
                    'status' => $semproStatus,
                    'statusMessage' => $semproRegistration
                        ? 'Pendaftaran terkirim · Lihat status evaluasi'
                        : ($fastTrackRank > $semproRank
                            ? 'Lulus (Migrasi) · Unggah arsip berkas'
                            : ($fastTrackRank === $semproRank
                                ? 'Dibuka oleh Kaprodi (Migrasi) · Klik untuk daftar'
                                : ($isRequirementMet
                                    ? 'Syarat resume terpenuhi, klik untuk daftar'
                                    : sprintf(
                                        'Butuh minimal %d resume sah (%d/%d selesai)',
                                        self::REQUIRED_APPROVED_RESUMES,
                                        $resumeProgress['approvedCount'],
                                        self::REQUIRED_APPROVED_RESUMES
                                    )))),
                    'href' => ($isRequirementMet || $semproRegistration || $fastTrackRank >= $semproRank) ? '/mahasiswa/seminar-proposal' : null,
                ],
                [
                    'orderLabel' => 'Tahap 02',
                    'title' => 'Sidang Kelayakan',
                    'slug' => 'kelayakan',
                    'status' => $kelayakanStatus,
                    'statusMessage' => $kelayakanRegistration
                        ? 'Pendaftaran terkirim · Lihat status & catatan penguji'
                        : ($fastTrackRank > $kelayakanRank
                            ? 'Lulus (Migrasi) · Unggah arsip berkas'
                            : ($fastTrackRank === $kelayakanRank
                                ? 'Dibuka oleh Kaprodi (Migrasi) · Klik untuk daftar'
                                : ($semproReadyForGuidance
                                    ? 'Syarat Sempro terpenuhi, klik untuk daftar Sidang Kelayakan'
                                    : ($semproCompleted && ! $hasSupervisors
                                        ? 'Sempro lulus · Menunggu penetapan Pembimbing & SK oleh Kaprodi'
                                        : 'Menunggu kelulusan Seminar Proposal dan 8x bimbingan')))),
                    'href' => ($semproReadyForGuidance || $kelayakanRegistration || $fastTrackRank >= $kelayakanRank) ? '/mahasiswa/sidang-kelayakan' : null,
                ],
                [
                    'orderLabel' => 'Tahap 03',
                    'title' => 'Sidang Akhir',
                    'slug' => 'sidang-akhir',
                    'status' => $sidangAkhirStatus,
                    'statusMessage' => $sidangAkhirRegistration
                        ? 'Pendaftaran terkirim · Pantau jadwal & hasil sidang'
                        : ($fastTrackRank > $sidangAkhirRank
                            ? 'Lulus (Migrasi) · Unggah arsip berkas'
                            : ($fastTrackRank === $sidangAkhirRank
                                ? 'Dibuka oleh Kaprodi (Migrasi) · Klik untuk daftar'
                                : ($kelayakanCompleted
                                    ? 'Syarat Kelayakan terpenuhi, klik untuk daftar Sidang Akhir'
                                    : 'Menunggu kelulusan Sidang Kelayakan'))),
                    'href' => ($kelayakanCompleted || $sidangAkhirRegistration || $fastTrackRank >= $sidangAkhirRank) ? '/mahasiswa/sidang-akhir' : null,
                ],
                [
                    'orderLabel' => 'Tahap 04',
                    'title' => 'Yudisium',
                    'slug' => 'yudisium',
                    'status' => $yudisiumStatus,
                    'statusMessage' => $yudisiumRegistration
                        ? 'Pendaftaran terkirim · Lihat jadwal & hasil yudisium'
                        : ($fastTrackRank >= $yudisiumRank
                            ? 'Dibuka oleh Kaprodi (Migrasi) · Klik untuk daftar'
                            : ($sidangAkhirCompleted
                                ? 'Syarat Sidang Akhir terpenuhi, klik untuk daftar Yudisium'
                                : 'Menunggu kelulusan Sidang Akhir')),
                    'href' => ($sidangAkhirCompleted || $yudisiumRegistration || $fastTrackRank >= $yudisiumRank) ? '/mahasiswa/yudisium' : null,
                ],
            ],
            'resumeProgress' => $resumeProgress,
        ]);
    }

    public function jadwalSidang(Request $request, MahasiswaPortalRepository $repository): Response
    {
        $resumeProgress = self::buildResumeProgress($request);

        return Inertia::render('Mahasiswa/JadwalSidang', [
            'student' => self::resolveStudentSummary($request),
            'scheduleGroups' => $repository->getPublishedScheduleGroups(
                $request,
                $resumeProgress['items'],
                self::baseSchedules()
            ),
            'resumeProgress' => $resumeProgress,
            'audienceRules' => [
                'Ponsel dan alat komunikasi diatur dalam mode senyap.',
                'Berpakaian rapi, sopan, dan menjaga ketertiban selama sidang berlangsung.',
            ],
        ]);
    }

    /**
     * @return array<string, bool>
     */
    public static function resolveStageAccess(Request $request): array
    {
        if ($request->user()?->role !== 'mahasiswa') {
            return [
                'sempro' => false,
                'bimbingan' => false,
                'kelayakan' => false,
                'sidang-akhir' => false,
                'yudisium' => false,
            ];
        }

        $repository = app(MahasiswaPortalRepository::class);
        $resumeProgress = self::buildResumeProgress($request);
        $fastTrackRank = $repository->getFastTrackState($request)['rank'];
        $hasSempro = $repository->getStageRegistration($request, 'sempro') !== null;
        $semproCompleted = $repository->isStageCompleted($request, 'sempro');
        $hasSupervisors = $repository->hasAssignedSupervisors($request);
        $hasKelayakan = $repository->getStageRegistration($request, 'kelayakan') !== null;
        $kelayakanCompleted = $repository->isStageCompleted($request, 'kelayakan');
        $hasSidangAkhir = $repository->getStageRegistration($request, 'sidang-akhir') !== null;
        $sidangAkhirCompleted = $repository->isStageCompleted($request, 'sidang-akhir');
        $hasYudisium = $repository->getYudisiumRegistration($request) !== null;

        return [
            'sempro' => $resumeProgress['isRequirementMet'] || $hasSempro || $fastTrackRank >= 1,
            'bimbingan' => ($semproCompleted && $hasSupervisors) || $hasKelayakan || $fastTrackRank >= 2,
            'kelayakan' => ($semproCompleted && $hasSupervisors) || $hasKelayakan || $fastTrackRank >= 2,
            'sidang-akhir' => $kelayakanCompleted || $hasSidangAkhir || $fastTrackRank >= 3,
            'yudisium' => $sidangAkhirCompleted || $hasYudisium || $fastTrackRank >= 4,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findSessionById(int $sessionId, ?Request $request = null): ?array
    {
        if ($request !== null) {
            return app(MahasiswaPortalRepository::class)->findScheduleSessionById(
                $request,
                $sessionId,
                self::baseSchedules()
            );
        }

        foreach (self::baseSchedules() as $group) {
            foreach ($group['sessions'] as $session) {
                if ($session['id'] === $sessionId) {
                    return $session;
                }
            }
        }

        return null;
    }

    /**
     * @return array{name: string, nim: string, initials: string, roleLabel: string, faculty: string, studyProgram: string}
     */
    public static function resolveStudentSummary(Request $request): array
    {
        $user = $request->user();
        $name = $user?->name ?: 'Karina Fauzia Setiadi';
        $nim = $user?->nim ?: '2402838';

        $words = preg_split('/\s+/', trim($name)) ?: [];
        $initials = collect($words)
            ->take(3)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return [
            'name' => $name,
            'nim' => $nim,
            'initials' => $initials !== '' ? $initials : 'MHS',
            'roleLabel' => 'Mahasiswa',
            'faculty' => 'G - Kampus Cibiru',
            'studyProgram' => 'G5051 - Rekayasa Perangkat Lunak - S1',
        ];
    }

    /**
     * @return array{approvedCount: int, pendingCount: int, requiredCount: int, isRequirementMet: bool, items: array<int, array<string, mixed>>}
     */
    public static function buildResumeProgress(Request $request): array
    {
        $items = self::resolveResumeItems($request);
        $approvedCount = collect($items)->where('status', 'approved')->count();
        $pendingCount = collect($items)->where('status', 'pending')->count();

        return [
            'approvedCount' => $approvedCount,
            'pendingCount' => $pendingCount,
            'requiredCount' => self::REQUIRED_APPROVED_RESUMES,
            'isRequirementMet' => $approvedCount >= self::REQUIRED_APPROVED_RESUMES,
            'items' => $items,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function resolveResumeItems(Request $request): array
    {
        return app(MahasiswaPortalRepository::class)->getAttendanceResumeItems($request);
    }

    /**
     * @param array<int, array<string, mixed>> $resumeItems
     * @return array<int, array<string, mixed>>
     */
    private function sampleSchedulesWithStatus(array $resumeItems): array
    {
        $statusBySession = collect($resumeItems)->pluck('status', 'defenseSessionId');

        return array_map(function (array $group) use ($statusBySession) {
            $group['sessions'] = array_map(function (array $session) use ($statusBySession) {
                $session['resumeStatus'] = $statusBySession->get($session['id'], 'none');
                return $session;
            }, $group['sessions']);

            return $group;
        }, self::baseSchedules());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function baseSchedules(): array
    {
        return [
            [
                'dateLabel' => 'Senin, 12 Mei 2025',
                'sessionCountLabel' => '2 Sesi Sidang',
                'sessions' => [
                    [
                        'id' => 1,
                        'nim' => '2300001',
                        'studentName' => 'Rafa Gyieza',
                        'timeSlot' => '08:30 - 10:00 WIB',
                        'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                        'thesisTitle' => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
                        'supervisors' => [
                            'Dr. Budi Santoso, M.Kom.',
                            'Siti Aminah, S.T., M.T.',
                        ],
                        'examiners' => [
                            'Prof. Dr. Ahmad Fauzi, M.Sc.',
                            'Rina Wijaya, M.Kom.',
                            'Dedi Kurniawan, S.Pd., M.T.',
                        ],
                        'resumeDeadlinePassed' => false,
                    ],
                    [
                        'id' => 2,
                        'nim' => '2300002',
                        'studentName' => 'Khalisya Gladi',
                        'timeSlot' => '10:30 - 12:00 WIB',
                        'roomName' => 'Ruang Sidang 2 (Gd. C lt. 2)',
                        'thesisTitle' => 'Implementasi Algoritma Machine Learning untuk Deteksi Dini Kualitas Air Sungai',
                        'supervisors' => [
                            'Rina Wijaya, M.Kom.',
                            'Dedi Kurniawan, S.Pd., M.T.',
                        ],
                        'examiners' => [
                            'Dr. Budi Santoso, M.Kom.',
                            'Siti Aminah, S.T., M.T.',
                            'Hendra Gunawan, M.Cs.',
                        ],
                        'resumeDeadlinePassed' => false,
                    ],
                ],
            ],
            [
                'dateLabel' => 'Selasa, 13 Mei 2025',
                'sessionCountLabel' => '1 Sesi Sidang',
                'sessions' => [
                    [
                        'id' => 3,
                        'nim' => '2300003',
                        'studentName' => 'Nadia Putri',
                        'timeSlot' => '09:00 - 10:00 WIB',
                        'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                        'thesisTitle' => 'Pengembangan Aplikasi Mobile Pembelajaran Bahasa Sunda Interaktif Menggunakan Gamifikasi',
                        'supervisors' => [
                            'Prof. Dr. Ahmad Fauzi, M.Sc.',
                            'Hendra Gunawan, M.Cs.',
                        ],
                        'examiners' => [
                            'Siti Aminah, S.T., M.T.',
                            'Dr. Budi Santoso, M.Kom.',
                            'Rina Wijaya, M.Kom.',
                        ],
                        'resumeDeadlinePassed' => false,
                    ],
                ],
            ],
        ];
    }
}
