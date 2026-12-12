<?php

namespace App\Services;

use App\Models\GuidanceSession;
use App\Models\OfficialLetter;
use App\Models\SidangExaminer;
use App\Models\SidangRegistration;
use App\Models\SidangRevision;
use App\Models\SupervisorEvaluation;
use App\Models\ThesisProject;
use App\Models\User;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenPortalRepository
{
    private const REQUIRED_GUIDANCE_SESSIONS = 8;

    public function isPersistedDosen(?User $user): bool
    {
        return $user !== null
            && $user->exists
            && in_array($user->role, ['dosen', 'kaprodi'], true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getBimbinganStudents(Request $request): array
    {
        $user = $request->user();
        $letterRepo = app(OfficialLetterRepository::class);
        if (! $this->isPersistedDosen($user)) {
            return array_map(function (array $student) use ($request, $letterRepo): array {
                if (! isset($student['stageRevisions'])) {
                    $kr = $student['kelayakanRevision'] ?? null;
                    $student['stageRevisions'] = is_array($kr) ? [
                        [
                            'stage' => 'kelayakan',
                            'stageLabel' => 'Sidang Kelayakan',
                            'fileName' => $kr['fileName'],
                            'fileSize' => $kr['fileSize'],
                            'uploadedAt' => $kr['uploadedAt'],
                            'studentNote' => $kr['studentNote'],
                            'status' => $kr['status'],
                            'myStatus' => $kr['status'],
                            'approvedCount' => $kr['status'] === 'approved' ? 2 : 0,
                            'totalRequired' => 2,
                            'supervisorFeedback' => $kr['supervisorFeedback'] ?? '',
                            'reviewUrl' => "/dosen/bimbingan/{$student['nim']}/revisi/kelayakan",
                            'downloadUrl' => "/dosen/bimbingan/{$student['nim']}/revisi/kelayakan/unduh",
                        ],
                    ] : [];
                }

                $student['officialLetter'] = $letterRepo->findPublishedLetterForDosen(
                    $request,
                    OfficialLetter::TYPE_SK_PEMBIMBING,
                    null,
                    null,
                    (string) ($student['nim'] ?? '')
                );

                return $student;
            }, DosenWorkspaceState::getBimbinganStudents($request));
        }

        $projects = ThesisProject::query()
            ->with([
                'student',
                'supervisor1',
                'supervisor2',
                'guidanceSessions' => fn ($q) => $q->where('supervisor_id', $user->id)->orderBy('session_number'),
                'supervisorEvaluations' => fn ($q) => $q->where('supervisor_id', $user->id),
                'sidangRegistrations.revisions' => fn ($rq) => $rq->latest('uploaded_at')->latest('id'),
            ])
            ->where(function ($q) use ($user): void {
                $q->where('supervisor_1_id', $user->id)
                    ->orWhere('supervisor_2_id', $user->id);
            })
            ->orderByDesc('updated_at')
            ->get();

        return $projects->map(function (ThesisProject $project) use ($user, $request, $letterRepo): array {
            $student = $project->student;
            $isFirst = (int) $project->supervisor_1_id === (int) $user->id;
            $coSupervisor = $isFirst ? $project->supervisor2 : $project->supervisor1;
            $coSlotLabel = $isFirst ? 'Pembimbing 2' : 'Pembimbing 1';

            $sessions = $project->guidanceSessions->map(fn (GuidanceSession $session): array => [
                'sessionNumber' => $session->session_number,
                'sessionDate' => $session->session_date?->format('d M Y') ?? '-',
                'studentMaterial' => $session->student_material,
                'lecturerNote' => $session->lecturer_note ?? '',
                'status' => $session->status,
            ])->values()->all();

            $approvedCount = collect($sessions)->where('status', 'approved')->count();
            $pendingCount = collect($sessions)->where('status', '!=', 'approved')->count();

            $eval = $project->supervisorEvaluations->first();
            $d04Evaluation = $eval ? [
                'disciplineScore' => (float) $eval->discipline_score,
                'methodologyScore' => (float) $eval->methodology_score,
                'productQualityScore' => (float) $eval->product_quality_score,
                'finalScore' => (float) $eval->final_score,
                'weightedContribution' => (float) $eval->weighted_contribution,
                'note' => $eval->note ?? '',
                'submittedAt' => $eval->submitted_at?->format('d M Y · H.i').' WIB',
            ] : null;

            $nim = $student?->nim ?? '-';
            $requiredSupervisorIds = array_values(array_unique(array_filter([
                (int) $project->supervisor_1_id,
                (int) $project->supervisor_2_id,
            ], fn (int $id): bool => $id > 0)));
            $totalRequired = max(1, count($requiredSupervisorIds));

            $stageLabels = [
                'kelayakan' => 'Sidang Kelayakan',
                'sidang-akhir' => 'Sidang Akhir',
            ];

            $stageRevisions = [];
            $kelayakanRevision = null;

            foreach (['kelayakan', 'sidang-akhir'] as $stageKey) {
                $stageReg = $project->sidangRegistrations->firstWhere('stage', $stageKey);
                $latestRev = $stageReg?->revisions->first();
                if ($latestRev === null) {
                    continue;
                }

                $approvals = is_array($latestRev->supervisor_approvals) ? $latestRev->supervisor_approvals : [];
                $approvedSupCount = 0;
                foreach ($requiredSupervisorIds as $supId) {
                    if (($approvals[(string) $supId]['status'] ?? null) === 'approved') {
                        $approvedSupCount++;
                    }
                }
                if ($approvedSupCount === 0 && $latestRev->supervisor_status === 'approved' && $approvals === []) {
                    $approvedSupCount = $totalRequired;
                }

                $myStatus = (string) ($approvals[(string) $user->id]['status'] ?? $latestRev->supervisor_status);
                $myFeedback = (string) ($approvals[(string) $user->id]['feedback'] ?? $latestRev->supervisor_feedback ?? '');

                $revItem = [
                    'stage' => $stageKey,
                    'stageLabel' => $stageLabels[$stageKey] ?? $stageKey,
                    'fileName' => $latestRev->file_name,
                    'fileSize' => $latestRev->file_size_label,
                    'uploadedAt' => ($latestRev->uploaded_at ?? $latestRev->created_at)?->format('d M Y · H.i').' WIB',
                    'studentNote' => $latestRev->student_note ?? 'Berkas perbaikan pasca '.$stageLabels[$stageKey].'.',
                    'status' => $latestRev->supervisor_status,
                    'myStatus' => $myStatus,
                    'approvedCount' => $approvedSupCount,
                    'totalRequired' => $totalRequired,
                    'supervisorFeedback' => $myFeedback !== '' ? $myFeedback : ($latestRev->supervisor_feedback ?? ''),
                    'reviewUrl' => "/dosen/bimbingan/{$nim}/revisi/{$stageKey}",
                    'downloadUrl' => "/dosen/bimbingan/{$nim}/revisi/{$stageKey}/unduh",
                ];

                $stageRevisions[] = $revItem;
                if ($stageKey === 'kelayakan') {
                    $kelayakanRevision = [
                        'fileName' => $revItem['fileName'],
                        'fileSize' => $revItem['fileSize'],
                        'uploadedAt' => $revItem['uploadedAt'],
                        'studentNote' => $revItem['studentNote'],
                        'status' => $revItem['status'],
                        'myStatus' => $revItem['myStatus'],
                        'approvedCount' => $revItem['approvedCount'],
                        'totalRequired' => $revItem['totalRequired'],
                        'supervisorFeedback' => $revItem['supervisorFeedback'],
                    ];
                }
            }

            $studentName = $student?->name ?? 'Mahasiswa RPL';
            $firstWord = explode(' ', trim($studentName))[0] ?: 'Mahasiswa';

            return [
                'nim' => $nim,
                'studentName' => $studentName,
                'studyProgram' => ($student?->study_program ?? 'Program Studi Rekayasa Perangkat Lunak S1').' — '.($student?->faculty ?? 'UPI Kampus Cibiru'),
                'supervisorRole' => $isFirst ? 'Pembimbing 1' : 'Pembimbing 2',
                'coSupervisorInfo' => $coSupervisor
                    ? "Sesi bimbingan bersama {$coSlotLabel} ({$coSupervisor->name}) dikelola pada logbook pembimbing yang bersangkutan."
                    : 'Pembimbing pendamping belum ditetapkan oleh Kaprodi.',
                'skNumber' => $project->supervisor_sk_number
                    ? "SK Bimbingan: {$project->supervisor_sk_number}"
                    : 'SK Bimbingan: Menunggu Penerbitan Prodi',
                'defenseDeadline' => '-',
                'thesisTitle' => $project->title,
                'researchField' => $project->research_field,
                'requiredSessions' => self::REQUIRED_GUIDANCE_SESSIONS,
                'guidanceCardFileName' => "{$firstWord}_Kartu_Bimbingan.docx",
                'guidanceCardFileSize' => "{$approvedCount}/".self::REQUIRED_GUIDANCE_SESSIONS.' Sesi Sah',
                'sessions' => $sessions,
                'approvedCount' => $approvedCount,
                'pendingCount' => $pendingCount,
                'd04Evaluation' => $d04Evaluation,
                'kelayakanRevision' => $kelayakanRevision,
                'stageRevisions' => $stageRevisions,
                'officialLetter' => $letterRepo->findPublishedLetterForDosen(
                    $request,
                    OfficialLetter::TYPE_SK_PEMBIMBING,
                    $project->id,
                    null,
                    $nim
                ),
            ];
        })->values()->all();
    }

    public function reviewGuidanceSession(
        Request $request,
        string $nim,
        int $sessionNumber,
        string $decision,
        string $lecturerNote
    ): void {
        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $students = DosenWorkspaceState::getBimbinganStudents($request);
            $updated = false;

            foreach ($students as &$student) {
                if ($student['nim'] !== $nim) {
                    continue;
                }

                foreach ($student['sessions'] as &$session) {
                    if ((int) $session['sessionNumber'] === $sessionNumber) {
                        $session['status'] = $decision;
                        $session['lecturerNote'] = $lecturerNote;
                        $updated = true;
                        break 2;
                    }
                }
            }
            unset($student, $session);

            if (! $updated) {
                abort(404);
            }

            DosenWorkspaceState::saveBimbinganStudents($request, $students);

            return;
        }

        $project = $this->findSupervisedProjectOrFail($user, $nim);
        $session = GuidanceSession::query()
            ->where('thesis_project_id', $project->id)
            ->where('supervisor_id', $user->id)
            ->where('session_number', $sessionNumber)
            ->first();

        if ($session === null) {
            abort(404);
        }

        $session->forceFill([
            'status' => $decision,
            'lecturer_note' => $lecturerNote,
            'approved_at' => $decision === 'approved' ? now() : null,
        ])->save();
    }

    public function approveAllGuidanceSessions(Request $request, string $nim): int
    {
        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $students = DosenWorkspaceState::getBimbinganStudents($request);
            $found = false;
            $approvedCount = 0;

            foreach ($students as &$student) {
                if ($student['nim'] !== $nim) {
                    continue;
                }

                $found = true;
                foreach ($student['sessions'] as &$session) {
                    if ($session['status'] !== 'approved') {
                        $session['status'] = 'approved';
                        if (trim((string) $session['lecturerNote']) === '') {
                            $session['lecturerNote'] = 'Sesi bimbingan disahkan.';
                        }
                        $approvedCount++;
                    }
                }
                unset($session);
                break;
            }
            unset($student);

            if (! $found) {
                abort(404);
            }

            DosenWorkspaceState::saveBimbinganStudents($request, $students);

            return $approvedCount;
        }

        $project = $this->findSupervisedProjectOrFail($user, $nim);
        $sessions = GuidanceSession::query()
            ->where('thesis_project_id', $project->id)
            ->where('supervisor_id', $user->id)
            ->where('status', '!=', 'approved')
            ->get();

        foreach ($sessions as $session) {
            $note = trim((string) ($session->lecturer_note ?? ''));
            $session->forceFill([
                'status' => 'approved',
                'lecturer_note' => $note !== '' ? $note : 'Sesi bimbingan disahkan.',
                'approved_at' => now(),
            ])->save();
        }

        return $sessions->count();
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function storeSupervisorEvaluation(Request $request, string $nim, array $validated): string
    {
        $discipline = round((float) $validated['discipline_score'], 2);
        $methodology = round((float) $validated['methodology_score'], 2);
        $product = round((float) $validated['product_quality_score'], 2);
        $finalScore = round(($discipline * 0.30) + ($methodology * 0.35) + ($product * 0.35), 2);
        $weightedContribution = round($finalScore * 0.40, 2);

        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $students = DosenWorkspaceState::getBimbinganStudents($request);
            $studentName = 'Mahasiswa';
            foreach ($students as &$item) {
                if ($item['nim'] === $nim) {
                    $item['d04Evaluation'] = [
                        'disciplineScore' => $discipline,
                        'methodologyScore' => $methodology,
                        'productQualityScore' => $product,
                        'finalScore' => $finalScore,
                        'weightedContribution' => $weightedContribution,
                        'note' => $validated['note'],
                        'submittedAt' => now()->format('d M Y · H.i').' WIB',
                    ];
                    $studentName = (string) $item['studentName'];
                    break;
                }
            }
            unset($item);

            DosenWorkspaceState::saveBimbinganStudents($request, $students);

            return $studentName;
        }

        $project = $this->findSupervisedProjectOrFail($user, $nim);
        $approvedCount = GuidanceSession::query()
            ->where('thesis_project_id', $project->id)
            ->where('supervisor_id', $user->id)
            ->where('status', 'approved')
            ->count();

        if ($approvedCount < self::REQUIRED_GUIDANCE_SESSIONS) {
            throw ValidationException::withMessages([
                'sessions' => 'Minimal '.self::REQUIRED_GUIDANCE_SESSIONS.' sesi bimbingan harus disahkan sebelum mengisi Nilai Pembimbing.',
            ]);
        }

        SupervisorEvaluation::updateOrCreate(
            [
                'thesis_project_id' => $project->id,
                'supervisor_id' => $user->id,
            ],
            [
                'discipline_score' => $discipline,
                'methodology_score' => $methodology,
                'product_quality_score' => $product,
                'final_score' => $finalScore,
                'weighted_contribution' => $weightedContribution,
                'note' => $validated['note'],
                'submitted_at' => now(),
            ]
        );

        $sidangAkhirReg = SidangRegistration::query()
            ->with(['thesisProject', 'examiners'])
            ->where('thesis_project_id', $project->id)
            ->where('stage', 'sidang-akhir')
            ->first();

        if ($sidangAkhirReg !== null) {
            $this->finalizeSidangAkhirIfReady($sidangAkhirReg);
        }

        return $project->student?->name ?? 'Mahasiswa';
    }

    public function reviewKelayakanRevision(
        Request $request,
        string $nim,
        string $decision,
        string $feedback
    ): void {
        $this->reviewStageRevision($request, $nim, 'kelayakan', $decision, $feedback);
    }

    /**
     * @return array{overallStatus: string, approvedCount: int, totalRequired: int}
     */
    public function reviewStageRevision(
        Request $request,
        string $nim,
        string $stage,
        string $decision,
        string $feedback
    ): array {
        if (! in_array($stage, ['kelayakan', 'sidang-akhir'], true)) {
            abort(404);
        }

        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $students = DosenWorkspaceState::getBimbinganStudents($request);
            foreach ($students as &$item) {
                if ($item['nim'] === $nim && $stage === 'kelayakan') {
                    $item['kelayakanRevision']['status'] = $decision;
                    $item['kelayakanRevision']['supervisorFeedback'] = $feedback;
                    break;
                }
            }
            unset($item);

            DosenWorkspaceState::saveBimbinganStudents($request, $students);

            return [
                'overallStatus' => $decision,
                'approvedCount' => $decision === 'approved' ? 2 : 0,
                'totalRequired' => 2,
            ];
        }

        $project = $this->findSupervisedProjectOrFail($user, $nim);
        $registration = SidangRegistration::query()
            ->where('thesis_project_id', $project->id)
            ->where('stage', $stage)
            ->first();

        $revision = $registration
            ? SidangRevision::query()
                ->where('sidang_registration_id', $registration->id)
                ->latest('uploaded_at')
                ->latest('id')
                ->first()
            : null;

        if ($revision === null) {
            abort(404);
        }

        $requiredSupervisorIds = array_values(array_unique(array_filter([
            (int) $project->supervisor_1_id,
            (int) $project->supervisor_2_id,
        ], fn (int $id): bool => $id > 0)));

        $approvals = is_array($revision->supervisor_approvals) ? $revision->supervisor_approvals : [];
        $approvals[(string) $user->id] = [
            'status' => $decision,
            'feedback' => $feedback,
            'updatedAt' => now()->format('d M Y · H.i').' WIB',
        ];

        $hasRejection = false;
        $approvedCount = 0;
        foreach ($requiredSupervisorIds as $supId) {
            $supDecision = $approvals[(string) $supId]['status'] ?? null;
            if ($supDecision === 'rejected') {
                $hasRejection = true;
            } elseif ($supDecision === 'approved') {
                $approvedCount++;
            }
        }

        $totalRequired = max(1, count($requiredSupervisorIds));
        $overallStatus = $hasRejection
            ? 'rejected'
            : ($approvedCount >= count($requiredSupervisorIds) ? 'approved' : 'pending');

        $updates = [
            'supervisor_approvals' => $approvals,
            'supervisor_status' => $overallStatus,
            'supervisor_feedback' => $feedback,
            'supervisor_verified_at' => $overallStatus === 'approved' ? now() : null,
        ];

        if ($overallStatus === 'rejected') {
            $updates['examiner_approvals'] = [];
            $updates['examiner_status'] = 'pending';
            $updates['examiner_verified_at'] = null;
        }

        $revision->forceFill($updates)->save();

        return [
            'overallStatus' => $overallStatus,
            'approvedCount' => $approvedCount,
            'totalRequired' => $totalRequired,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStageAssignments(Request $request, string $stage): array
    {
        $user = $request->user();
        $letterRepo = app(OfficialLetterRepository::class);
        $letterType = match ($stage) {
            'sempro' => OfficialLetter::TYPE_ST_SEMPRO,
            'kelayakan' => OfficialLetter::TYPE_ST_KELAYAKAN,
            default => OfficialLetter::TYPE_ST_SIDANG_AKHIR,
        };

        if (! $this->isPersistedDosen($user)) {
            $items = match ($stage) {
                'sempro' => DosenWorkspaceState::getSemproAssignments($request),
                'kelayakan' => DosenWorkspaceState::getKelayakanAssignments($request),
                'sidang-akhir' => DosenWorkspaceState::getSidangAkhirAssignments($request),
                default => [],
            };

            return array_map(function (array $item) use ($request, $letterRepo, $letterType): array {
                $item['officialLetter'] = $letterRepo->findPublishedLetterForDosen(
                    $request,
                    $letterType,
                    null,
                    null,
                    (string) ($item['nim'] ?? '')
                );

                return $item;
            }, $items);
        }

        $registrations = SidangRegistration::query()
            ->with([
                'thesisProject.student',
                'thesisProject.supervisor1',
                'thesisProject.supervisor2',
                'thesisProject.supervisorEvaluations',
                'examiners.examiner',
                'schedule',
                'revisions' => fn ($q) => $q->latest('uploaded_at')->latest('id'),
            ])
            ->where('stage', $stage)
            ->whereHas('examiners', fn ($q) => $q->where('examiner_id', $user->id))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return $registrations->map(function (SidangRegistration $reg) use ($user, $stage, $request, $letterRepo, $letterType): array {
            $project = $reg->thesisProject;
            $student = $project?->student;
            $docs = is_array($reg->documents) ? $reg->documents : [];

            $myExaminer = $reg->examiners->firstWhere('examiner_id', $user->id);
            $latestRevision = $reg->revisions->first();

            $examiners = $reg->examiners
                ->sortBy('examiner_order')
                ->map(function (SidangExaminer $ex) use ($user): array {
                    $isCurrent = (int) $ex->examiner_id === (int) $user->id;
                    $orderRoman = match ($ex->examiner_order) {
                        1 => 'I',
                        2 => 'II',
                        3 => 'III',
                        default => (string) $ex->examiner_order,
                    };

                    return [
                        'order' => $ex->examiner_order,
                        'name' => $ex->examiner?->name ?? "Penguji {$orderRoman}",
                        'roleLabel' => "Dewan Penguji {$orderRoman}".($isCurrent ? ' (Anda)' : ''),
                        'statusLabel' => $ex->locked_at !== null
                            ? 'Penilaian Terkunci'
                            : ($isCurrent ? 'Sedang Ditelaah' : 'Menunggu Penilaian'),
                        'isCurrentUser' => $isCurrent,
                    ];
                })
                ->values()
                ->all();

            $requiredSupervisorIds = array_values(array_unique(array_filter([
                (int) $project?->supervisor_1_id,
                (int) $project?->supervisor_2_id,
            ], fn (int $id): bool => $id > 0)));
            $supervisorRequiredCount = count($requiredSupervisorIds);
            $supApprovals = is_array($latestRevision?->supervisor_approvals) ? $latestRevision->supervisor_approvals : [];
            $supervisorApprovedCount = 0;
            foreach ($requiredSupervisorIds as $supId) {
                if (($supApprovals[(string) $supId]['status'] ?? null) === 'approved') {
                    $supervisorApprovedCount++;
                }
            }
            if ($supervisorApprovedCount === 0 && $latestRevision?->supervisor_status === 'approved' && $supApprovals === []) {
                $supervisorApprovedCount = $supervisorRequiredCount;
            }
            $supervisorGateLocked = $supervisorRequiredCount > 0
                && ($latestRevision?->supervisor_status ?? 'pending') !== 'approved';

            $requiredExaminerIds = $reg->examiners
                ->pluck('examiner_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();
            $examinerRequiredCount = max(1, count($requiredExaminerIds));
            $exApprovals = is_array($latestRevision?->examiner_approvals) ? $latestRevision->examiner_approvals : [];
            $examinerApprovedCount = 0;
            foreach ($requiredExaminerIds as $exId) {
                if (($exApprovals[(string) $exId]['status'] ?? null) === 'approved') {
                    $examinerApprovedCount++;
                }
            }
            if ($examinerApprovedCount === 0 && $latestRevision?->examiner_status === 'approved' && $exApprovals === []) {
                $examinerApprovedCount = $examinerRequiredCount;
            }

            $myVerificationStatus = (string) ($exApprovals[(string) $user->id]['status'] ?? $latestRevision?->examiner_status ?? 'pending');
            $myExaminerFeedback = (string) ($exApprovals[(string) $user->id]['feedback'] ?? $latestRevision?->examiner_feedback ?? '');

            $revisionPayload = $latestRevision ? [
                'fileName' => $latestRevision->file_name,
                'fileSize' => $latestRevision->file_size_label,
                'uploadedAt' => ($latestRevision->uploaded_at ?? $latestRevision->created_at)?->format('d M Y · H.i').' WIB',
                'studentNote' => $latestRevision->student_note ?? 'Berkas revisi telah diunggah mahasiswa.',
                'verificationStatus' => $latestRevision->examiner_status,
                'myVerificationStatus' => $myVerificationStatus,
                'lecturerFeedback' => $myExaminerFeedback !== '' ? $myExaminerFeedback : ($latestRevision->examiner_feedback ?? ''),
                'supervisorGateLocked' => $supervisorGateLocked,
                'supervisorStatus' => $latestRevision->supervisor_status,
                'supervisorApprovedCount' => $supervisorApprovedCount,
                'supervisorRequiredCount' => $supervisorRequiredCount,
                'examinerApprovedCount' => $examinerApprovedCount,
                'examinerRequiredCount' => $examinerRequiredCount,
            ] : null;

            $status = $this->resolveDosenAssignmentStatus($reg, $myExaminer);

            $base = [
                'nim' => $student?->nim ?? '-',
                'studentName' => $student?->name ?? 'Mahasiswa RPL',
                'studyProgram' => ($student?->study_program ?? 'Program Studi Rekayasa Perangkat Lunak S1').' — '.($student?->faculty ?? 'UPI Kampus Cibiru'),
                'thesisTitle' => $docs['title'] ?? ($project?->title ?? '-'),
                'researchField' => $docs['researchField'] ?? ($project?->research_field ?? '-'),
                'status' => $status,
                'examiners' => $examiners,
                'decision' => $myExaminer?->decision,
                'submittedAt' => $myExaminer?->locked_at?->format('d M Y · H.i').' WIB',
                'revision' => $revisionPayload,
                'officialLetter' => $letterRepo->findPublishedLetterForDosen(
                    $request,
                    $letterType,
                    $project?->id,
                    $reg->id,
                    (string) ($student?->nim ?? '')
                ),
            ];

            $schedule = [
                'dateLabel' => $reg->schedule?->date_label ?? 'Menunggu Penjadwalan Kaprodi',
                'timeSlot' => $reg->schedule?->time_slot ?? '-',
                'roomName' => $reg->schedule?->room_name ?? '-',
            ];

            if ($stage === 'sempro') {
                $scores = is_array($myExaminer?->scores) ? $myExaminer->scores : [
                    'relevance' => null,
                    'problemAnalysis' => null,
                    'literatureGap' => null,
                    'methodology' => null,
                    'writingQuality' => null,
                ];
                $notes = is_array($myExaminer?->notes) ? ($myExaminer->notes['note'] ?? '') : '';

                return array_merge($base, [
                    'schedule' => $schedule,
                    'proposalFileName' => $docs['proposalFileName'] ?? $this->findDocNameByKeyword($docs, 'Proposal', 'Proposal_'.$base['nim'].'.pdf'),
                    'proposalFileSize' => $docs['proposalFileSize'] ?? 'PDF',
                    'turnitinFileName' => $docs['turnitinFileName'] ?? $this->findDocNameByKeyword($docs, 'Turnitin', 'Turnitin_'.$base['nim'].'.pdf'),
                    'turnitinFileSize' => $docs['turnitinFileSize'] ?? 'PDF',
                    'scores' => $scores,
                    'finalScore' => $myExaminer?->final_score !== null ? (float) $myExaminer->final_score : 0.0,
                    'note' => $notes,
                ]);
            }

            $supervisors = array_values(array_filter([
                $project?->supervisor1 ? [
                    'order' => 1,
                    'name' => $project->supervisor1->name,
                    'roleLabel' => 'Pembimbing I',
                    'statusLabel' => $stage === 'sidang-akhir' ? 'Nilai Pembimbing' : 'Pendamping',
                ] : null,
                $project?->supervisor2 ? [
                    'order' => 2,
                    'name' => $project->supervisor2->name,
                    'roleLabel' => 'Pembimbing II',
                    'statusLabel' => $stage === 'sidang-akhir' ? 'Nilai Pembimbing' : 'Pendamping',
                ] : null,
            ]));

            if ($stage === 'kelayakan') {
                $scores = is_array($myExaminer?->scores) ? $myExaminer->scores : [
                    'tataTulis' => null,
                    'penguasaanKonsep' => null,
                    'substansiPenelitian' => null,
                ];
                $notes = is_array($myExaminer?->notes) ? $myExaminer->notes : [
                    'tataTulis' => '',
                    'penguasaanKonsep' => '',
                    'substansiPenelitian' => '',
                ];

                return array_merge($base, [
                    'schedule' => $schedule,
                    'files' => [
                        'draftName' => $docs['draftFileName'] ?? 'Draft_Skripsi_'.$base['nim'].'.pdf',
                        'draftSize' => $docs['draftFileSize'] ?? 'PDF',
                        'turnitinName' => $docs['turnitinFileName'] ?? 'Turnitin_'.$base['nim'].'.pdf',
                        'turnitinSize' => $docs['turnitinFileSize'] ?? 'PDF',
                        'guidanceCardName' => $docs['guidanceCardFileName'] ?? 'Kartu_Bimbingan_'.$base['nim'].'.pdf',
                        'guidanceCardSize' => $docs['guidanceCardFileSize'] ?? 'PDF',
                        'transcriptName' => $docs['transcriptFileName'] ?? 'Transkrip_'.$base['nim'].'.pdf',
                        'transcriptSize' => $docs['transcriptFileSize'] ?? 'PDF',
                    ],
                    'supervisors' => $supervisors,
                    'scores' => $scores,
                    'finalScore' => $myExaminer?->final_score !== null ? (float) $myExaminer->final_score : 0.0,
                    'notes' => $notes,
                ]);
            }

            $supEvals = $project?->supervisorEvaluations ?? collect();
            $supervisorAvg = $supEvals->isNotEmpty()
                ? round((float) $supEvals->avg('final_score'), 2)
                : 0.0;

            $scores = is_array($myExaminer?->scores) ? $myExaminer->scores : [
                'perbaikanIsi' => null,
                'penyajian' => null,
                'mempertahankan' => null,
                'etikaBahasa' => null,
            ];
            $notes = is_array($myExaminer?->notes) ? $myExaminer->notes : [
                'tataTulis' => '',
                'penguasaanKonsep' => '',
                'substansiPenelitian' => '',
            ];
            $examinerAvg = $myExaminer?->final_score !== null
                ? (float) $myExaminer->final_score
                : 0.0;
            $integratedScore = $reg->final_score !== null
                ? (float) $reg->final_score
                : ($myExaminer?->final_score !== null
                    ? DosenWorkspaceState::calculateIntegratedFinalScore($supervisorAvg, $examinerAvg)
                    : 0.0);

            return array_merge($base, [
                'schedule' => $schedule,
                'files' => [
                    'thesisName' => $docs['draftFileName'] ?? $this->findDocNameByKeyword($docs, 'Skripsi', 'Naskah_Final_'.$base['nim'].'.pdf'),
                    'thesisSize' => $docs['draftFileSize'] ?? 'PDF',
                    'turnitinName' => $docs['turnitinFileName'] ?? $this->findDocNameByKeyword($docs, 'Turnitin', 'Turnitin_Akhir_'.$base['nim'].'.pdf'),
                    'turnitinSize' => $docs['turnitinFileSize'] ?? 'PDF',
                    'ptesolName' => $docs['ptesolFileName'] ?? 'Sertifikat_PTESOL_'.$base['nim'].'.pdf',
                    'ptesolSize' => $docs['ptesolFileSize'] ?? 'PDF',
                    'competencyName' => $docs['competencyFileName'] ?? 'Sertifikat_Kompetensi_'.$base['nim'].'.pdf',
                    'competencySize' => $docs['competencyFileSize'] ?? 'PDF',
                ],
                'supervisors' => $supervisors,
                'supervisorScoreAverage' => $supervisorAvg,
                'scores' => $scores,
                'examinerScoreAverage' => $examinerAvg,
                'integratedFinalScore' => $integratedScore,
                'gradeLetter' => $reg->grade_letter ?? ($integratedScore > 0 ? DosenWorkspaceState::resolveGradeLetter($integratedScore) : '-'),
                'notes' => $notes,
            ]);
        })->values()->all();
    }

    /**
     * @param array<string, float> $scores
     */
    public function storeSemproEvaluation(
        Request $request,
        string $nim,
        array $scores,
        float $finalScore,
        string $note,
        string $decision
    ): void {
        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $assignments = DosenWorkspaceState::getSemproAssignments($request);
            foreach ($assignments as &$item) {
                if ($item['nim'] !== $nim) {
                    continue;
                }

                $item['scores'] = $scores;
                $item['finalScore'] = $finalScore;
                $item['note'] = $note;
                $item['decision'] = $decision;
                $item['submittedAt'] = now()->format('d M Y · H.i').' WIB';
                $item['examiners'] = array_map(function (array $examiner): array {
                    if (! empty($examiner['isCurrentUser'])) {
                        $examiner['statusLabel'] = 'Penilaian Terkunci';
                    }

                    return $examiner;
                }, $item['examiners']);

                if ($decision === 'pass_with_revision') {
                    $item['status'] = 'awaiting_revision';
                    if ($item['revision'] === null) {
                        $item['revision'] = [
                            'fileName' => 'Perbaikan_Proposal_'.$item['nim'].'.rtf',
                            'fileSize' => '2.2 MB · PDF',
                            'uploadedAt' => now()->format('d M Y · H.i').' WIB',
                            'studentNote' => 'Berkas revisi proposal telah disesuaikan dengan masukan penguji Desk Evaluation.',
                            'verificationStatus' => 'pending',
                            'lecturerFeedback' => '',
                        ];
                    }
                } else {
                    $item['status'] = 'completed';
                }
                break;
            }
            unset($item);

            DosenWorkspaceState::saveSemproAssignments($request, $assignments);

            return;
        }

        [$registration, $examiner] = $this->findAssignedRegistrationOrFail($user, 'sempro', $nim);

        DB::transaction(function () use ($registration, $examiner, $scores, $finalScore, $note, $decision): void {
            $examiner->forceFill([
                'scores' => $scores,
                'final_score' => $finalScore,
                'notes' => ['note' => $note],
                'decision' => $decision,
                'locked_at' => now(),
            ])->save();

            $allExaminers = $registration->examiners()->get();
            $lockedExaminers = $allExaminers->filter(fn (SidangExaminer $item): bool => $item->locked_at !== null);

            if ($allExaminers->isEmpty() || $lockedExaminers->count() < $allExaminers->count()) {
                return;
            }

            $avgScore = round((float) $lockedExaminers->avg('final_score'), 2);
            $failCount = $lockedExaminers->where('decision', 'fail_reapply')->count();
            $revisionCount = $lockedExaminers->where('decision', 'pass_with_revision')->count();

            if ($failCount === $allExaminers->count() || ($failCount > 0 && $avgScore < 60.0)) {
                $finalDecision = 'fail_reapply';
                $finalStatus = 'failed';
            } elseif ($failCount > 0 || $revisionCount > 0) {
                $finalDecision = 'pass_with_revision';
                $finalStatus = 'awaiting_revision';
            } else {
                $finalDecision = 'pass_no_revision';
                $finalStatus = 'completed';
            }

            $registration->forceFill([
                'status' => $finalStatus,
                'final_score' => $avgScore,
                'grade_letter' => DosenWorkspaceState::resolveGradeLetter($avgScore),
                'decision' => $finalDecision,
                'graded_at' => now(),
            ])->save();
        });
    }

    /**
     * @param array<string, float> $scores
     * @param array<string, string> $notes
     */
    public function storeKelayakanEvaluation(
        Request $request,
        string $nim,
        array $scores,
        float $finalScore,
        array $notes,
        string $decision
    ): void {
        $needsRevision = in_array($decision, ['layak_perbaikan_minor', 'layak_perbaikan_mayor'], true);
        $user = $request->user();

        if (! $this->isPersistedDosen($user)) {
            $assignments = DosenWorkspaceState::getKelayakanAssignments($request);
            foreach ($assignments as &$item) {
                if ($item['nim'] !== $nim) {
                    continue;
                }

                $item['scores'] = $scores;
                $item['finalScore'] = $finalScore;
                $item['notes'] = $notes;
                $item['decision'] = $decision;
                $item['submittedAt'] = now()->format('d M Y · H.i').' WIB';
                $item['examiners'] = array_map(function (array $examiner): array {
                    if (! empty($examiner['isCurrentUser'])) {
                        $examiner['statusLabel'] = 'Penilaian Terkunci';
                    }

                    return $examiner;
                }, $item['examiners']);

                if ($needsRevision) {
                    $item['status'] = 'awaiting_revision';
                    if ($item['revision'] === null) {
                        $item['revision'] = [
                            'fileName' => 'Perbaikan_Kelayakan_'.$item['nim'].'.rtf',
                            'fileSize' => '4.4 MB · PDF',
                            'uploadedAt' => now()->format('d M Y · H.i').' WIB',
                            'studentNote' => 'Draft perbaikan pasca Sidang Kelayakan telah diunggah sesuai catatan 3 aspek penguji.',
                            'verificationStatus' => 'pending',
                            'lecturerFeedback' => '',
                        ];
                    }
                } else {
                    $item['status'] = 'completed';
                }
                break;
            }
            unset($item);

            DosenWorkspaceState::saveKelayakanAssignments($request, $assignments);

            return;
        }

        [$registration, $examiner] = $this->findAssignedRegistrationOrFail($user, 'kelayakan', $nim);

        DB::transaction(function () use ($registration, $examiner, $scores, $finalScore, $notes, $decision): void {
            $examiner->forceFill([
                'scores' => $scores,
                'final_score' => $finalScore,
                'notes' => $notes,
                'decision' => $decision,
                'locked_at' => now(),
            ])->save();

            $allExaminers = $registration->examiners()->get();
            $lockedExaminers = $allExaminers->filter(fn (SidangExaminer $item): bool => $item->locked_at !== null);

            if ($allExaminers->isEmpty() || $lockedExaminers->count() < $allExaminers->count()) {
                return;
            }

            $avgScore = round((float) $lockedExaminers->avg('final_score'), 2);
            $failCount = $lockedExaminers->where('decision', 'tidak_layak')->count();
            $majorCount = $lockedExaminers->where('decision', 'layak_perbaikan_mayor')->count();
            $minorCount = $lockedExaminers->where('decision', 'layak_perbaikan_minor')->count();

            if ($failCount >= 2 || ($failCount > 0 && $avgScore < 60.0)) {
                $finalDecision = 'tidak_layak';
                $finalStatus = 'failed';
            } elseif ($failCount > 0 || $majorCount > 0) {
                $finalDecision = 'layak_perbaikan_mayor';
                $finalStatus = 'awaiting_revision';
            } elseif ($minorCount > 0) {
                $finalDecision = 'layak_perbaikan_minor';
                $finalStatus = 'awaiting_revision';
            } else {
                $finalDecision = 'layak_tanpa_perbaikan';
                $finalStatus = 'completed';
            }

            $registration->forceFill([
                'status' => $finalStatus,
                'final_score' => $avgScore,
                'grade_letter' => DosenWorkspaceState::resolveGradeLetter($avgScore),
                'decision' => $finalDecision,
                'graded_at' => now(),
            ])->save();
        });
    }

    /**
     * @param array<string, float> $scores
     * @param array<string, string> $notes
     */
    public function storeSidangAkhirEvaluation(
        Request $request,
        string $nim,
        array $scores,
        array $notes,
        string $decision
    ): void {
        $examinerAverage = DosenWorkspaceState::calculateSidangAkhirExaminerAverage($scores);
        $user = $request->user();

        if (! $this->isPersistedDosen($user)) {
            $assignments = DosenWorkspaceState::getSidangAkhirAssignments($request);
            foreach ($assignments as &$item) {
                if ($item['nim'] !== $nim) {
                    continue;
                }

                $integratedScore = DosenWorkspaceState::calculateIntegratedFinalScore(
                    (float) ($item['supervisorScoreAverage'] ?? 87.5),
                    $examinerAverage
                );
                $gradeLetter = DosenWorkspaceState::resolveGradeLetter($integratedScore);

                $item['scores'] = $scores;
                $item['examinerScoreAverage'] = $examinerAverage;
                $item['integratedFinalScore'] = $integratedScore;
                $item['gradeLetter'] = $gradeLetter;
                $item['notes'] = $notes;
                $item['decision'] = $decision;
                $item['submittedAt'] = now()->format('d M Y · H.i').' WIB';
                $item['examiners'] = array_map(function (array $examiner): array {
                    if (! empty($examiner['isCurrentUser'])) {
                        $examiner['statusLabel'] = 'Penilaian Terkunci';
                    }

                    return $examiner;
                }, $item['examiners']);

                if ($decision === 'lulus_dengan_perbaikan') {
                    $item['status'] = 'awaiting_revision';
                    if ($item['revision'] === null) {
                        $item['revision'] = [
                            'fileName' => 'Perbaikan_Akhir_'.$item['nim'].'.rtf',
                            'fileSize' => '5.3 MB · PDF',
                            'uploadedAt' => now()->format('d M Y · H.i').' WIB',
                            'studentNote' => 'Naskah skripsi final telah diperbaiki sesuai rekomendasi penguji Sidang Akhir.',
                            'verificationStatus' => 'pending',
                            'lecturerFeedback' => '',
                        ];
                    }
                } else {
                    $item['status'] = 'completed';
                }
                break;
            }
            unset($item);

            DosenWorkspaceState::saveSidangAkhirAssignments($request, $assignments);

            return;
        }

        [$registration, $examiner] = $this->findAssignedRegistrationOrFail($user, 'sidang-akhir', $nim);

        DB::transaction(function () use ($registration, $examiner, $scores, $examinerAverage, $notes, $decision): void {
            $examiner->forceFill([
                'scores' => $scores,
                'final_score' => $examinerAverage,
                'notes' => $notes,
                'decision' => $decision,
                'locked_at' => now(),
            ])->save();

            $this->finalizeSidangAkhirIfReady($registration);
        });
    }

    /**
     * Hasil Sidang Akhir (40% Pembimbing + 60% Penguji) baru dibuka bila seluruh penguji
     * mengunci nilai DAN seluruh pembimbing yang ditugaskan sudah mengisi nilai D04.
     */
    private function finalizeSidangAkhirIfReady(SidangRegistration $registration): void
    {
        $project = $registration->thesisProject;
        if ($project === null) {
            return;
        }

        $allExaminers = $registration->examiners()->get();
        $lockedExaminers = $allExaminers->filter(fn (SidangExaminer $item): bool => $item->locked_at !== null);

        if ($allExaminers->isEmpty() || $lockedExaminers->count() < $allExaminers->count()) {
            return;
        }

        $requiredSupervisorIds = array_values(array_filter([
            $project->supervisor_1_id,
            $project->supervisor_2_id,
        ]));

        $evaluations = SupervisorEvaluation::query()
            ->where('thesis_project_id', $project->id)
            ->get();

        if ($requiredSupervisorIds !== []) {
            $submittedIds = $evaluations->pluck('supervisor_id')->all();
            foreach ($requiredSupervisorIds as $supId) {
                if (! in_array($supId, $submittedIds, true)) {
                    return;
                }
            }
        } elseif ($evaluations->isEmpty()) {
            return;
        }

        $supervisorAverage = round((float) $evaluations->avg('final_score'), 2);
        $allExaminersAvg = round((float) $lockedExaminers->avg('final_score'), 2);
        $integratedScore = DosenWorkspaceState::calculateIntegratedFinalScore($supervisorAverage, $allExaminersAvg);

        $failCount = $lockedExaminers->where('decision', 'tidak_lulus')->count();
        $revisionCount = $lockedExaminers->where('decision', 'lulus_dengan_perbaikan')->count();

        if ($failCount >= 2 || ($failCount > 0 && $integratedScore < 60.0)) {
            $finalDecision = 'tidak_lulus';
            $finalStatus = 'failed';
        } elseif ($failCount > 0 || $revisionCount > 0) {
            $finalDecision = 'lulus_dengan_perbaikan';
            $finalStatus = 'awaiting_revision';
        } else {
            $finalDecision = 'lulus_tanpa_perbaikan';
            $finalStatus = 'completed';
        }

        $registration->forceFill([
            'status' => $finalStatus,
            'final_score' => $integratedScore,
            'grade_letter' => DosenWorkspaceState::resolveGradeLetter($integratedScore),
            'decision' => $finalDecision,
            'graded_at' => now(),
        ])->save();
    }

    public function verifyStageRevision(
        Request $request,
        string $stage,
        string $nim,
        string $decision,
        string $feedback
    ): void {
        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            $assignments = match ($stage) {
                'sempro' => DosenWorkspaceState::getSemproAssignments($request),
                'kelayakan' => DosenWorkspaceState::getKelayakanAssignments($request),
                'sidang-akhir' => DosenWorkspaceState::getSidangAkhirAssignments($request),
                default => [],
            };

            foreach ($assignments as &$item) {
                if ($item['nim'] !== $nim) {
                    continue;
                }

                $item['revision']['verificationStatus'] = $decision;
                $item['revision']['lecturerFeedback'] = $feedback;
                $item['status'] = $decision === 'approved' ? 'completed' : 'awaiting_revision';
                break;
            }
            unset($item);

            match ($stage) {
                'sempro' => DosenWorkspaceState::saveSemproAssignments($request, $assignments),
                'kelayakan' => DosenWorkspaceState::saveKelayakanAssignments($request, $assignments),
                'sidang-akhir' => DosenWorkspaceState::saveSidangAkhirAssignments($request, $assignments),
                default => null,
            };

            return;
        }

        [$registration] = $this->findAssignedRegistrationOrFail($user, $stage, $nim);
        $registration->loadMissing(['thesisProject', 'examiners']);
        $revision = SidangRevision::query()
            ->where('sidang_registration_id', $registration->id)
            ->latest('uploaded_at')
            ->latest('id')
            ->first();

        if ($revision === null) {
            abort(404);
        }

        $project = $registration->thesisProject;
        $hasSupervisors = ($project?->supervisor_1_id !== null) || ($project?->supervisor_2_id !== null);
        if ($hasSupervisors && $revision->supervisor_status !== 'approved') {
            throw ValidationException::withMessages([
                'revision' => 'Revisi masih terkunci. Seluruh Dosen Pembimbing harus menyetujui revisi terlebih dahulu sebelum Dewan Penguji dapat memverifikasi.',
            ]);
        }

        $requiredExaminerIds = $registration->examiners
            ->pluck('examiner_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $exApprovals = is_array($revision->examiner_approvals) ? $revision->examiner_approvals : [];
        $exApprovals[(string) $user->id] = [
            'status' => $decision,
            'feedback' => $feedback,
            'updatedAt' => now()->format('d M Y · H.i').' WIB',
        ];

        $hasRejection = false;
        $approvedExCount = 0;
        foreach ($requiredExaminerIds as $exId) {
            $exDecision = $exApprovals[(string) $exId]['status'] ?? null;
            if ($exDecision === 'rejected') {
                $hasRejection = true;
            } elseif ($exDecision === 'approved') {
                $approvedExCount++;
            }
        }

        $aggregateExStatus = $hasRejection
            ? 'rejected'
            : ($requiredExaminerIds !== [] && $approvedExCount >= count($requiredExaminerIds) ? 'approved' : 'pending');

        DB::transaction(function () use ($registration, $revision, $exApprovals, $aggregateExStatus, $feedback): void {
            $revision->forceFill([
                'examiner_approvals' => $exApprovals,
                'examiner_status' => $aggregateExStatus,
                'examiner_feedback' => $feedback,
                'examiner_verified_at' => $aggregateExStatus === 'approved' ? now() : null,
            ])->save();

            $registration->forceFill([
                'status' => $aggregateExStatus === 'approved' ? 'completed' : 'awaiting_revision',
            ])->save();
        });
    }

    private function findSupervisedProjectOrFail(User $user, string $nim): ThesisProject
    {
        $project = ThesisProject::query()
            ->with('student')
            ->whereHas('student', fn ($q) => $q->where('nim', $nim))
            ->where(function ($q) use ($user): void {
                $q->where('supervisor_1_id', $user->id)
                    ->orWhere('supervisor_2_id', $user->id);
            })
            ->first();

        if ($project === null) {
            abort(404);
        }

        return $project;
    }

    /**
     * @return array{0: SidangRegistration, 1: SidangExaminer}
     */
    private function findAssignedRegistrationOrFail(User $user, string $stage, string $nim): array
    {
        $registration = SidangRegistration::query()
            ->with(['thesisProject.student', 'examiners'])
            ->where('stage', $stage)
            ->whereHas('thesisProject.student', fn ($q) => $q->where('nim', $nim))
            ->first();

        $examiner = $registration?->examiners->firstWhere('examiner_id', $user->id);
        if ($registration === null || $examiner === null) {
            abort(404);
        }

        return [$registration, $examiner];
    }

    private function resolveDosenAssignmentStatus(SidangRegistration $reg, ?SidangExaminer $examiner): string
    {
        if ($reg->status === 'completed') {
            return 'completed';
        }
        if ($reg->status === 'awaiting_revision') {
            return 'awaiting_revision';
        }
        if ($examiner?->locked_at !== null) {
            return 'completed';
        }

        return 'pending';
    }

    /**
     * @param array<string, mixed> $docs
     */
    private function findDocNameByKeyword(array $docs, string $keyword, string $fallback): string
    {
        if (array_is_list($docs)) {
            foreach ($docs as $doc) {
                if (is_array($doc) && str_contains(mb_strtolower((string) ($doc['label'] ?? '')), mb_strtolower($keyword))) {
                    return (string) ($doc['file_name'] ?? $fallback);
                }
            }
        }

        return $fallback;
    }

    /**
     * Resolusi berkas unggahan asli pada disk lokal dengan validasi kepemilikan pembimbing/penguji.
     *
     * @return array{path: string, downloadName: string}|null
     */
    public function resolveUploadedFilePath(
        Request $request,
        string $stage,
        string $nim,
        string $type
    ): ?array {
        $user = $request->user();
        if (! $this->isPersistedDosen($user)) {
            return null;
        }

        if (str_ends_with($stage, '-revision-bimbingan')) {
            $rawStage = substr($stage, 0, -strlen('-revision-bimbingan'));
            $project = $this->findSupervisedProjectOrFail($user, $nim);
            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', $rawStage)
                ->first();

            $revision = $registration
                ? SidangRevision::query()
                    ->where('sidang_registration_id', $registration->id)
                    ->latest('uploaded_at')
                    ->latest('id')
                    ->first()
                : null;

            if ($revision !== null && $revision->file_path !== '' && app(UploadStorageService::class)->exists($revision->file_path)) {
                return [
                    'path' => $revision->file_path,
                    'downloadName' => FilenameSanitizer::sanitize(
                        $revision->file_name ?: ('Perbaikan_'.$rawStage.'_'.$nim.'.pdf'),
                        'Perbaikan_Sidang.pdf'
                    ),
                ];
            }

            return null;
        }

        [$registration] = $this->findAssignedRegistrationOrFail($user, $stage, $nim);

        if ($type === 'revisi') {
            $revision = SidangRevision::query()
                ->where('sidang_registration_id', $registration->id)
                ->latest('uploaded_at')
                ->latest('id')
                ->first();

            if ($revision !== null && $revision->file_path !== '' && app(UploadStorageService::class)->exists($revision->file_path)) {
                return [
                    'path' => $revision->file_path,
                    'downloadName' => FilenameSanitizer::sanitize(
                        $revision->file_name ?: ('Revisi_'.$stage.'_'.$nim.'.pdf'),
                        'Revisi_Sidang.pdf'
                    ),
                ];
            }

            return null;
        }

        $docs = is_array($registration->documents) ? $registration->documents : [];
        $keyMap = [
            'proposal' => ['proposalPath', 'proposalFileName'],
            'turnitin' => ['turnitinPath', 'turnitinFileName'],
            'draft' => ['draftPath', 'draftFileName'],
            'skripsi' => ['draftPath', 'draftFileName'],
            'kartu-bimbingan' => ['guidanceCardPath', 'guidanceCardFileName'],
            'transkrip' => ['transcriptPath', 'transcriptFileName'],
            'ptesol' => ['ptesolPath', 'ptesolFileName'],
            'kompetensi' => ['competencyPath', 'competencyFileName'],
        ];

        if (! isset($keyMap[$type])) {
            return null;
        }

        [$pathKey, $nameKey] = $keyMap[$type];
        $path = isset($docs[$pathKey]) ? (string) $docs[$pathKey] : '';
        if ($path !== '' && app(UploadStorageService::class)->exists($path)) {
            return [
                'path' => $path,
                'downloadName' => FilenameSanitizer::sanitize(
                    (string) ($docs[$nameKey] ?? basename($path)),
                    basename($path)
                ),
            ];
        }

        return null;
    }
}
