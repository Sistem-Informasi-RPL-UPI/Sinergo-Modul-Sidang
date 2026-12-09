<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function beranda(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $bimbingan = $repository->getBimbinganStudents($request);
        $sempro = $repository->getStageAssignments($request, 'sempro');
        $kelayakan = $repository->getStageAssignments($request, 'kelayakan');
        $sidangAkhir = $repository->getStageAssignments($request, 'sidang-akhir');

        $pendingGuidanceLogsCount = array_sum(array_map(
            fn (array $student): int => (int) ($student['pendingCount'] ?? 0),
            $bimbingan
        ));

        $pendingEvaluationsCount = count(array_filter(
            array_merge($sempro, $kelayakan, $sidangAkhir),
            fn (array $item): bool => ($item['status'] ?? '') === 'pending'
        ));

        $pendingRevisionsCount = count(array_filter(
            array_merge($sempro, $kelayakan, $sidangAkhir),
            fn (array $item): bool => ($item['status'] ?? '') === 'awaiting_revision'
        ));

        $upcomingDefenses = [];

        foreach ($sempro as $item) {
            if (($item['schedule']['timeSlot'] ?? '-') === '-') {
                continue;
            }

            $currentExaminer = collect($item['examiners'] ?? [])->firstWhere('isCurrentUser', true);
            $upcomingDefenses[] = [
                'id' => 'sempro-' . $item['nim'],
                'stage' => 'Seminar Proposal',
                'studentName' => $item['studentName'],
                'nim' => $item['nim'],
                'thesisTitle' => $item['thesisTitle'],
                'dateLabel' => $item['schedule']['dateLabel'],
                'timeSlot' => $item['schedule']['timeSlot'],
                'roomName' => $item['schedule']['roomName'],
                'roleInDefense' => str_replace(' (Anda)', '', (string) ($currentExaminer['roleLabel'] ?? 'Dewan Penguji')),
                'status' => $item['status'],
                'href' => '/dosen/pengujian/seminar-proposal/' . $item['nim'],
            ];
        }

        foreach ($kelayakan as $item) {
            if (($item['schedule']['timeSlot'] ?? '-') === '-') {
                continue;
            }

            $currentExaminer = collect($item['examiners'] ?? [])->firstWhere('isCurrentUser', true);
            $upcomingDefenses[] = [
                'id' => 'kelayakan-' . $item['nim'],
                'stage' => 'Sidang Kelayakan',
                'studentName' => $item['studentName'],
                'nim' => $item['nim'],
                'thesisTitle' => $item['thesisTitle'],
                'dateLabel' => $item['schedule']['dateLabel'],
                'timeSlot' => $item['schedule']['timeSlot'],
                'roomName' => $item['schedule']['roomName'],
                'roleInDefense' => str_replace(' (Anda)', '', (string) ($currentExaminer['roleLabel'] ?? 'Dewan Penguji')),
                'status' => $item['status'],
                'href' => '/dosen/pengujian/sidang-kelayakan/' . $item['nim'],
            ];
        }

        foreach ($sidangAkhir as $item) {
            if (($item['schedule']['timeSlot'] ?? '-') === '-') {
                continue;
            }

            $currentExaminer = collect($item['examiners'] ?? [])->firstWhere('isCurrentUser', true);
            $upcomingDefenses[] = [
                'id' => 'akhir-' . $item['nim'],
                'stage' => 'Sidang Akhir',
                'studentName' => $item['studentName'],
                'nim' => $item['nim'],
                'thesisTitle' => $item['thesisTitle'],
                'dateLabel' => $item['schedule']['dateLabel'],
                'timeSlot' => $item['schedule']['timeSlot'],
                'roomName' => $item['schedule']['roomName'],
                'roleInDefense' => str_replace(' (Anda)', '', (string) ($currentExaminer['roleLabel'] ?? 'Dewan Penguji')),
                'status' => $item['status'],
                'href' => '/dosen/pengujian/sidang-akhir/' . $item['nim'],
            ];
        }

        $pendingActions = [];
        $bimbinganNeedApproval = 0;
        $bimbinganReadyScore = 0;
        $bimbinganDone = 0;

        foreach ($bimbingan as $student) {
            if (($student['pendingCount'] ?? 0) > 0) {
                $bimbinganNeedApproval++;
                $pendingActions[] = [
                    'id' => 'logbook-' . $student['nim'],
                    'category' => 'Logbook Bimbingan',
                    'studentName' => $student['studentName'],
                    'nim' => $student['nim'],
                    'actionLabel' => 'Sahkan Logbook (' . $student['pendingCount'] . ' Sesi)',
                    'summary' => 'Progres saat ini ' . $student['approvedCount'] . '/' . $student['requiredSessions'] . ' sesi disahkan.',
                    'href' => '/dosen/bimbingan/' . $student['nim'],
                ];
            } elseif ($student['d04Evaluation'] === null && ($student['approvedCount'] ?? 0) >= ($student['requiredSessions'] ?? 8)) {
                $bimbinganReadyScore++;
                $pendingActions[] = [
                    'id' => 'd04-' . $student['nim'],
                    'category' => 'Logbook Bimbingan',
                    'studentName' => $student['studentName'],
                    'nim' => $student['nim'],
                    'actionLabel' => 'Isi Nilai Pembimbing',
                    'summary' => 'Syarat minimal 8 sesi bimbingan telah terpenuhi.',
                    'href' => '/dosen/bimbingan/' . $student['nim'],
                ];
            } else {
                $bimbinganDone++;
            }
        }

        $allExams = array_merge($sempro, $kelayakan, $sidangAkhir);
        $examPending = count(array_filter($allExams, fn (array $item): bool => ($item['status'] ?? '') === 'pending'));
        $examRevision = count(array_filter($allExams, fn (array $item): bool => ($item['status'] ?? '') === 'awaiting_revision'));
        $examCompleted = count(array_filter($allExams, fn (array $item): bool => ($item['status'] ?? '') === 'completed'));

        $summarizeStage = static function (array $items, string $key, string $label, string $href): array {
            $pendingCount = count(array_filter($items, fn (array $item): bool => ($item['status'] ?? '') === 'pending'));
            $revisionCount = count(array_filter($items, fn (array $item): bool => ($item['status'] ?? '') === 'awaiting_revision'));
            $completedCount = count(array_filter($items, fn (array $item): bool => ($item['status'] ?? '') === 'completed'));

            return [
                'key' => $key,
                'label' => $label,
                'href' => $href,
                'total' => count($items),
                'pendingCount' => $pendingCount,
                'revisionCount' => $revisionCount,
                'completedCount' => $completedCount,
            ];
        };

        $examStages = [
            $summarizeStage($sempro, 'sempro', 'Seminar Proposal', '/dosen/pengujian/seminar-proposal'),
            $summarizeStage($kelayakan, 'kelayakan', 'Sidang Kelayakan', '/dosen/pengujian/sidang-kelayakan'),
            $summarizeStage($sidangAkhir, 'sidang-akhir', 'Sidang Akhir', '/dosen/pengujian/sidang-akhir'),
        ];

        foreach ($sempro as $item) {
            if ($item['status'] === 'pending') {
                $pendingActions[] = [
                    'id' => 'sempro-nilai-' . $item['nim'],
                    'category' => 'Seminar Proposal',
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'actionLabel' => 'Nilai Desk Evaluation',
                    'summary' => $item['thesisTitle'],
                    'href' => '/dosen/pengujian/seminar-proposal/' . $item['nim'],
                ];
            } elseif ($item['status'] === 'awaiting_revision') {
                $pendingActions[] = [
                    'id' => 'sempro-revisi-' . $item['nim'],
                    'category' => 'Seminar Proposal',
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'actionLabel' => 'Verifikasi Perbaikan Proposal',
                    'summary' => 'Mahasiswa telah mengunggah berkas perbaikan pasca-Sempro.',
                    'href' => '/dosen/pengujian/seminar-proposal/' . $item['nim'],
                ];
            }
        }

        foreach ($kelayakan as $item) {
            if ($item['status'] === 'awaiting_revision') {
                $pendingActions[] = [
                    'id' => 'kelayakan-revisi-' . $item['nim'],
                    'category' => 'Sidang Kelayakan',
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'actionLabel' => 'Verifikasi Perbaikan Skripsi',
                    'summary' => 'Berkas revisi Sidang Kelayakan menunggu persetujuan penguji.',
                    'href' => '/dosen/pengujian/sidang-kelayakan/' . $item['nim'],
                ];
            }
        }

        foreach ($sidangAkhir as $item) {
            if ($item['status'] === 'awaiting_revision') {
                $pendingActions[] = [
                    'id' => 'akhir-revisi-' . $item['nim'],
                    'category' => 'Sidang Akhir',
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'actionLabel' => 'Verifikasi Perbaikan Final',
                    'summary' => 'Berkas revisi Sidang Akhir menunggu persetujuan untuk Yudisium.',
                    'href' => '/dosen/pengujian/sidang-akhir/' . $item['nim'],
                ];
            }
        }

        $guidanceQuickLinks = array_map(fn (array $student): array => [
            'nim' => $student['nim'],
            'studentName' => $student['studentName'],
            'approvedCount' => (int) ($student['approvedCount'] ?? 0),
            'requiredSessions' => (int) ($student['requiredSessions'] ?? 8),
            'pendingCount' => (int) ($student['pendingCount'] ?? 0),
            'hasEvaluation' => $student['d04Evaluation'] !== null,
            'href' => '/dosen/bimbingan/' . $student['nim'],
        ], $bimbingan);

        usort($guidanceQuickLinks, static function (array $a, array $b): int {
            $priorityA = $a['pendingCount'] > 0 ? 0 : (! $a['hasEvaluation'] ? 1 : 2);
            $priorityB = $b['pendingCount'] > 0 ? 0 : (! $b['hasEvaluation'] ? 1 : 2);
            if ($priorityA !== $priorityB) {
                return $priorityA <=> $priorityB;
            }

            return $b['pendingCount'] <=> $a['pendingCount'];
        });

        return Inertia::render('Dosen/Beranda', [
            'lecturer' => $lecturer,
            'stats' => [
                'activeGuidanceCount' => count($bimbingan),
                'pendingEvaluationsCount' => $pendingEvaluationsCount,
                'pendingRevisionsCount' => $pendingRevisionsCount,
                'pendingGuidanceLogsCount' => $pendingGuidanceLogsCount,
            ],
            'charts' => [
                'bimbingan' => [
                    'totalStudents' => count($bimbingan),
                    'pendingLogsCount' => $pendingGuidanceLogsCount,
                    'students' => array_slice($guidanceQuickLinks, 0, 3),
                    'segments' => [
                        [
                            'label' => 'Perlu Pengesahan Logbook',
                            'count' => $bimbinganNeedApproval,
                            'color' => '#f59e0b',
                            'badgeClass' => 'bg-amber-500',
                        ],
                        [
                            'label' => 'Siap Nilai Pembimbing',
                            'count' => $bimbinganReadyScore,
                            'color' => '#0284c7',
                            'badgeClass' => 'bg-sky-600',
                        ],
                        [
                            'label' => 'Nilai Pembimbing Selesai',
                            'count' => $bimbinganDone,
                            'color' => '#10b981',
                            'badgeClass' => 'bg-emerald-500',
                        ],
                    ],
                ],
                'pengujian' => [
                    'totalAssignments' => count($allExams),
                    'stageBreakdown' => [
                        'sempro' => count($sempro),
                        'kelayakan' => count($kelayakan),
                        'sidangAkhir' => count($sidangAkhir),
                    ],
                    'stages' => $examStages,
                    'segments' => [
                        [
                            'label' => 'Belum Dinilai',
                            'count' => $examPending,
                            'color' => '#f59e0b',
                            'badgeClass' => 'bg-amber-500',
                        ],
                        [
                            'label' => 'Verifikasi Revisi',
                            'count' => $examRevision,
                            'color' => '#0101b7',
                            'badgeClass' => 'bg-brand-primary',
                        ],
                        [
                            'label' => 'Selesai',
                            'count' => $examCompleted,
                            'color' => '#10b981',
                            'badgeClass' => 'bg-emerald-500',
                        ],
                    ],
                ],
            ],
            'upcomingDefenses' => array_slice($upcomingDefenses, 0, 6),
            'pendingActions' => array_slice($pendingActions, 0, 6),
        ]);
    }
}
