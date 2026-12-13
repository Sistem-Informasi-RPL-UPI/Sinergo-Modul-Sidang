<?php

namespace App\Services;

use App\Models\GuidanceSession;
use App\Models\SidangExaminer;
use App\Models\SidangRegistration;
use App\Models\ThesisProject;

class StageDocumentBuilder
{
    public function __construct(
        private readonly OfficialDocumentGenerator $generator
    ) {}

    public function buildKartuBimbingan(ThesisProject $project): string
    {
        $project->loadMissing([
            'student',
            'supervisor1',
            'supervisor2',
            'guidanceSessions' => fn ($q) => $q->orderBy('session_number'),
        ]);

        $mapSessions = static fn (int $slot): array => $project->guidanceSessions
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

        return $this->generator->buildKartuBimbingan([
            'studentName' => $project->student?->name ?? 'Mahasiswa RPL',
            'nim' => $project->student?->nim ?? '-',
            'title' => $project->title ?: '-',
            'supervisor1' => $project->supervisor1?->name ?? 'Pembimbing 1',
            'supervisor2' => $project->supervisor2?->name ?? 'Pembimbing 2',
            'p1Sessions' => $mapSessions(1),
            'p2Sessions' => $mapSessions(2),
        ]);
    }

    public function buildFormRevisiKelayakan(ThesisProject $project): string
    {
        $project->loadMissing(['student', 'supervisor1', 'supervisor2']);

        $reg = SidangRegistration::query()
            ->with([
                'examiners.examiner',
                'schedule',
                'revisions' => fn ($q) => $q->latest('uploaded_at')->latest('id'),
            ])
            ->where('thesis_project_id', $project->id)
            ->where('stage', 'kelayakan')
            ->first();

        $examinersByOrder = $reg
            ? $reg->examiners->keyBy('examiner_order')
            : collect();

        $latestRevision = $reg?->revisions->first();
        $supApprovals = is_array($latestRevision?->supervisor_approvals) ? $latestRevision->supervisor_approvals : [];
        $exApprovals = is_array($latestRevision?->examiner_approvals) ? $latestRevision->examiner_approvals : [];

        $sup1Approved = $project->supervisor_1_id !== null && (
            ($supApprovals[(string) $project->supervisor_1_id]['status'] ?? null) === 'approved'
            || ($supApprovals === [] && $latestRevision?->supervisor_status === 'approved')
            || $reg?->status === 'completed'
        );
        $sup2Approved = $project->supervisor_2_id !== null && (
            ($supApprovals[(string) $project->supervisor_2_id]['status'] ?? null) === 'approved'
            || ($supApprovals === [] && $latestRevision?->supervisor_status === 'approved')
            || $reg?->status === 'completed'
        );

        $examinerList = [];
        $examinerApprovals = [];
        for ($order = 1; $order <= 3; $order++) {
            /** @var SidangExaminer|null $examiner */
            $examiner = $examinersByOrder->get($order);
            $notes = is_array($examiner?->notes) ? $examiner->notes : [];

            $examinerList[] = [
                'tataTulis' => (string) ($notes['tataTulis'] ?? '-'),
                'penguasaanKonsep' => (string) ($notes['penguasaanKonsep'] ?? '-'),
                'substansiPenelitian' => (string) ($notes['substansiPenelitian'] ?? '-'),
            ];

            $examinerApprovals[] = $examiner !== null && (
                ($exApprovals[(string) $examiner->examiner_id]['status'] ?? null) === 'approved'
                || ($exApprovals === [] && $latestRevision?->examiner_status === 'approved')
                || $reg?->status === 'completed'
            );
        }

        $statusLabel = match ($reg?->decision) {
            'layak_tanpa_perbaikan' => 'Layak tanpa perbaikan',
            'layak_perbaikan_mayor' => 'Layak dengan perbaikan besar/mayor',
            'tidak_layak' => 'Belum layak',
            default => 'Layak dengan perbaikan kecil/minor',
        };

        $docs = is_array($reg?->documents) ? $reg->documents : [];
        $title = ! empty($docs['title']) ? (string) $docs['title'] : ($project->title ?: '-');

        return $this->generator->buildFormRevisiKelayakan([
            'studentName' => $project->student?->name ?? 'Mahasiswa RPL',
            'nim' => $project->student?->nim ?? '-',
            'title' => $title,
            'defenseDate' => $reg?->schedule?->date_label ?? '-',
            'supervisor1' => $project->supervisor1?->name ?? '-',
            'supervisor2' => $project->supervisor2?->name ?? '-',
            'statusLabel' => $statusLabel,
            'examiners' => $examinerList,
            'supervisor1Approved' => $sup1Approved,
            'supervisor2Approved' => $sup2Approved,
            'examinerApprovals' => $examinerApprovals,
        ]);
    }

    public function buildFormRevisiSidangAkhir(ThesisProject $project): string
    {
        $project->loadMissing(['student']);

        $reg = SidangRegistration::query()
            ->with([
                'examiners.examiner',
                'revisions' => fn ($q) => $q->latest('uploaded_at')->latest('id'),
            ])
            ->where('thesis_project_id', $project->id)
            ->where('stage', 'sidang-akhir')
            ->first();

        $examinersByOrder = $reg
            ? $reg->examiners->keyBy('examiner_order')
            : collect();

        $latestRevision = $reg?->revisions->first();
        $exApprovals = is_array($latestRevision?->examiner_approvals) ? $latestRevision->examiner_approvals : [];

        $examinerRows = [];
        for ($order = 1; $order <= 3; $order++) {
            /** @var SidangExaminer|null $examiner */
            $examiner = $examinersByOrder->get($order);
            $notes = is_array($examiner?->notes) ? $examiner->notes : [];

            $parts = [];
            foreach (['Tata Tulis' => 'tataTulis', 'Konsep' => 'penguasaanKonsep', 'Substansi' => 'substansiPenelitian'] as $label => $key) {
                $val = trim((string) ($notes[$key] ?? ''));
                if ($val !== '') {
                    $parts[] = "{$label}: {$val}";
                }
            }

            $approved = $examiner !== null && (
                ($exApprovals[(string) $examiner->examiner_id]['status'] ?? null) === 'approved'
                || ($exApprovals === [] && $latestRevision?->examiner_status === 'approved')
                || $reg?->status === 'completed'
            );

            $examinerRows[] = [
                'name' => $examiner?->examiner?->name ?? 'Penguji '.$order,
                'notes' => $parts !== [] ? implode("\n", $parts) : '-',
                'approved' => $approved,
            ];
        }

        $docs = is_array($reg?->documents) ? $reg->documents : [];
        $title = ! empty($docs['title']) ? (string) $docs['title'] : ($project->title ?: '-');

        return $this->generator->buildFormRevisiSidangAkhir([
            'studentName' => $project->student?->name ?? 'Mahasiswa RPL',
            'nim' => $project->student?->nim ?? '-',
            'title' => $title,
            'examiners' => $examinerRows,
        ]);
    }
}
