<?php

namespace App\Services;

use App\Models\AttendanceResume;
use App\Models\GuidanceSession;
use App\Models\SidangRegistration;
use App\Models\SidangRevision;
use App\Models\SidangSchedule;
use App\Models\ThesisProject;
use App\Models\User;
use App\Models\YudisiumApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MahasiswaPortalRepository
{
    public const REQUIRED_GUIDANCE_SESSIONS = 8;

    private const STAGE_SESSION_KEYS = [
        'sempro' => 'sempro_registration',
        'kelayakan' => 'kelayakan_registration',
        'sidang-akhir' => 'sidang_akhir_registration',
    ];

    private const REVISION_SESSION_KEYS = [
        'sempro' => 'sempro_revision',
        'kelayakan' => 'kelayakan_revision',
        'sidang-akhir' => 'sidang_akhir_revision',
    ];

    public function isPersistedStudent(?User $user): bool
    {
        return $user !== null && $user->exists && $user->role === 'mahasiswa';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAttendanceResumeItems(Request $request): array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            return AttendanceResume::query()
                ->where('student_id', $user->id)
                ->orderByDesc('uploaded_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (AttendanceResume $item): array => [
                    'id' => (string) $item->id,
                    'defenseSessionId' => $item->sidang_schedule_id ?? (-1 * (int) $item->id),
                    'defenseLabel' => $item->sidang_label,
                    'fileName' => $item->file_name,
                    'fileSizeLabel' => $item->file_size_label,
                    'uploadedAt' => ($item->uploaded_at ?? $item->created_at)?->format('d M Y, H:i').' WIB',
                    'status' => $item->status,
                    'reviewerNote' => $item->reviewer_note,
                ])
                ->values()
                ->all();
        }

        $baseline = [
            [
                'id' => 'sample-approved-1',
                'defenseSessionId' => 2,
                'defenseLabel' => 'Khalisya Gladi - Implementasi Algoritma Machine Learning untuk Deteksi Dini Kualitas Air Sungai',
                'fileName' => 'resume-sidang-khalisya.pdf',
                'fileSizeLabel' => '412 KB',
                'uploadedAt' => '12 Mei 2025, 14:10 WIB',
                'status' => 'approved',
                'reviewerNote' => null,
            ],
        ];

        $uploaded = $request->session()->get('attendance_resumes', []);

        $merged = collect($baseline)->keyBy('defenseSessionId');
        foreach ($uploaded as $item) {
            $merged->put($item['defenseSessionId'], $item);
        }

        return $merged->values()->all();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveAttendanceResume(Request $request, array $payload): void
    {
        $user = $request->user();
        $sessionId = (int) $payload['defenseSessionId'];

        if ($this->isPersistedStudent($user)) {
            $scheduleExists = $sessionId > 0 && SidangSchedule::query()->whereKey($sessionId)->exists();

            AttendanceResume::updateOrCreate(
                [
                    'student_id' => $user->id,
                    'sidang_schedule_id' => $scheduleExists ? $sessionId : null,
                    'sidang_label' => (string) $payload['defenseLabel'],
                ],
                [
                    'file_path' => (string) $payload['storedPath'],
                    'file_name' => (string) $payload['fileName'],
                    'file_size_label' => (string) $payload['fileSizeLabel'],
                    'status' => 'approved',
                    'reviewer_note' => null,
                    'uploaded_at' => now(),
                ]
            );

            return;
        }

        $items = $request->session()->get('attendance_resumes', []);

        $filtered = array_values(array_filter(
            $items,
            fn (array $item): bool => (int) ($item['defenseSessionId'] ?? 0) !== $sessionId
        ));

        $filtered[] = $payload;

        $request->session()->put('attendance_resumes', $filtered);
    }

    /**
     * @param array<int, array<string, mixed>> $resumeItems
     * @param array<int, array<string, mixed>> $fallbackBaseGroups
     * @return array<int, array<string, mixed>>
     */
    public function getPublishedScheduleGroups(Request $request, array $resumeItems, array $fallbackBaseGroups): array
    {
        $statusBySession = collect($resumeItems)->pluck('status', 'defenseSessionId');

        if ($this->isPersistedStudent($request->user())) {
            $schedules = SidangSchedule::query()
                ->with([
                    'sidangRegistration.thesisProject.student',
                    'sidangRegistration.thesisProject.supervisor1',
                    'sidangRegistration.thesisProject.supervisor2',
                    'sidangRegistration.examiners.examiner',
                ])
                ->where('is_published', true)
                ->whereHas('sidangRegistration', fn ($q) => $q->where('stage', 'sidang-akhir'))
                ->whereDoesntHave('sidangRegistration.thesisProject.yudisiumApplication')
                ->orderBy('sidang_date')
                ->orderBy('time_slot')
                ->get();

            if ($schedules->isNotEmpty()) {
                return $schedules
                    ->groupBy('date_label')
                    ->map(function ($group, string $dateLabel) use ($statusBySession): array {
                        $sessions = $group->map(function (SidangSchedule $schedule) use ($statusBySession): array {
                            $registration = $schedule->sidangRegistration;
                            $project = $registration?->thesisProject;
                            $studentUser = $project?->student;

                            $supervisors = array_values(array_filter([
                                $project?->supervisor1?->name,
                                $project?->supervisor2?->name,
                            ]));

                            $examiners = $registration
                                ? $registration->examiners
                                    ->sortBy('examiner_order')
                                    ->map(fn ($examiner): ?string => $examiner->examiner?->name)
                                    ->filter()
                                    ->values()
                                    ->all()
                                : [];

                            return [
                                'id' => $schedule->id,
                                'nim' => $studentUser?->nim ?? '-',
                                'studentName' => $studentUser?->name ?? 'Mahasiswa RPL',
                                'timeSlot' => $schedule->time_slot,
                                'roomName' => $schedule->room_name,
                                'thesisTitle' => $project?->title ?? 'Judul Tugas Akhir',
                                'supervisors' => $supervisors,
                                'examiners' => $examiners,
                                'resumeDeadlinePassed' => false,
                                'resumeStatus' => $statusBySession->get($schedule->id, 'none'),
                            ];
                        })->values()->all();

                        return [
                            'dateLabel' => $dateLabel,
                            'sessionCountLabel' => count($sessions).' Sesi Sidang',
                            'sessions' => $sessions,
                        ];
                    })
                    ->values()
                    ->all();
            }

            return [];
        }

        return array_map(function (array $group) use ($statusBySession): array {
            $group['sessions'] = array_map(function (array $session) use ($statusBySession): array {
                $session['resumeStatus'] = $statusBySession->get($session['id'], 'none');

                return $session;
            }, $group['sessions']);

            return $group;
        }, $fallbackBaseGroups);
    }

    /**
     * @param array<int, array<string, mixed>> $fallbackBaseGroups
     * @return array<string, mixed>|null
     */
    public function findScheduleSessionById(Request $request, int $sessionId, array $fallbackBaseGroups): ?array
    {
        if ($this->isPersistedStudent($request->user())) {
            $schedule = SidangSchedule::query()
                ->with(['sidangRegistration.thesisProject.student'])
                ->where('is_published', true)
                ->find($sessionId);

            if ($schedule !== null) {
                $project = $schedule->sidangRegistration?->thesisProject;
                $studentUser = $project?->student;

                return [
                    'id' => $schedule->id,
                    'studentName' => $studentUser?->name ?? 'Mahasiswa RPL',
                    'thesisTitle' => $project?->title ?? 'Judul Tugas Akhir',
                    'resumeDeadlinePassed' => $schedule->sidang_date !== null
                        && now()->greaterThan($schedule->sidang_date->copy()->endOfDay()->addHours(48)),
                ];
            }

            return null;
        }

        foreach ($fallbackBaseGroups as $group) {
            foreach ($group['sessions'] as $session) {
                if ((int) $session['id'] === $sessionId) {
                    return $session;
                }
            }
        }

        return null;
    }

    public function getThesisProject(User $user): ?ThesisProject
    {
        if (! $this->isPersistedStudent($user)) {
            return null;
        }

        return ThesisProject::query()
            ->with(['supervisor1', 'supervisor2'])
            ->where('student_id', $user->id)
            ->first();
    }

    public function ensureThesisProject(
        User $user,
        ?string $title = null,
        ?string $researchField = null,
        ?string $currentStage = null,
        ?string $thesisTrack = null
    ): ThesisProject {
        $project = ThesisProject::query()->firstOrNew([
            'student_id' => $user->id,
        ]);

        if ($title !== null && trim($title) !== '') {
            $project->title = trim($title);
        } elseif (! $project->exists && empty($project->title)) {
            $project->title = 'Rancangan Judul Tugas Akhir';
        }

        if ($researchField !== null && trim($researchField) !== '') {
            $project->research_field = trim($researchField);
        } elseif ($thesisTrack !== null && trim($thesisTrack) !== '') {
            $project->research_field = trim($thesisTrack);
        } elseif (! $project->exists && empty($project->research_field)) {
            $project->research_field = 'Jalur Skripsi';
        }

        if ($thesisTrack !== null && trim($thesisTrack) !== '') {
            $project->thesis_track = trim($thesisTrack);
        } elseif (! $project->exists && empty($project->thesis_track)) {
            $project->thesis_track = 'Jalur Skripsi';
        }

        if ($currentStage !== null) {
            $project->current_stage = $currentStage;
        } elseif (! $project->exists && empty($project->current_stage)) {
            $project->current_stage = 'sempro';
        }

        $project->save();

        return $project->fresh(['supervisor1', 'supervisor2']) ?? $project;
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
    public function getGuidanceSummary(Request $request, array $fallbackBaseline): array
    {
        $user = $request->user();

        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            $p1Name = $project?->supervisor1?->name ?? 'Belum ditetapkan';
            $p2Name = $project?->supervisor2?->name ?? 'Belum ditetapkan';

            $sessions = $project
                ? GuidanceSession::query()
                    ->with('supervisor')
                    ->where('thesis_project_id', $project->id)
                    ->orderBy('supervisor_slot')
                    ->orderBy('session_number')
                    ->get()
                    ->map(fn (GuidanceSession $session): array => [
                        'id' => (string) $session->id,
                        'supervisorSlot' => $session->supervisor_slot,
                        'supervisorName' => $session->supervisor?->name
                            ?? ($session->supervisor_slot === 1 ? $p1Name : $p2Name),
                        'sessionDate' => $session->session_date?->format('Y-m-d') ?? '-',
                        'topic' => $session->student_material,
                        'notes' => $session->lecturer_note ?: '-',
                        'status' => match ($session->status) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        },
                    ])
                    ->values()
                    ->all()
                : [];

            $approvedSessions = collect($sessions)->where('status', 'Disetujui');
            $p1Count = $approvedSessions->where('supervisorSlot', 1)->count();
            $p2Count = $approvedSessions->where('supervisorSlot', 2)->count();

            return [
                'p1Count' => $p1Count,
                'p2Count' => $p2Count,
                'requiredCount' => self::REQUIRED_GUIDANCE_SESSIONS,
                'isRequirementMet' => $p1Count >= self::REQUIRED_GUIDANCE_SESSIONS
                    && $p2Count >= self::REQUIRED_GUIDANCE_SESSIONS,
                'supervisors' => [
                    [
                        'slot' => 1,
                        'label' => 'Dosen Pembimbing 1 - '.$p1Name,
                        'name' => $p1Name,
                    ],
                    [
                        'slot' => 2,
                        'label' => 'Dosen Pembimbing 2 - '.$p2Name,
                        'name' => $p2Name,
                    ],
                ],
                'sessions' => $sessions,
            ];
        }

        $override = $request->session()->get('guidance_sessions_override');
        $baseline = is_array($override) ? $override : $fallbackBaseline;
        $userSessions = $request->session()->get('guidance_sessions', []);

        $allSessions = array_values(array_merge($baseline, is_array($userSessions) ? $userSessions : []));
        $p1Count = collect($allSessions)->where('supervisorSlot', 1)->count();
        $p2Count = collect($allSessions)->where('supervisorSlot', 2)->count();

        return [
            'p1Count' => $p1Count,
            'p2Count' => $p2Count,
            'requiredCount' => self::REQUIRED_GUIDANCE_SESSIONS,
            'isRequirementMet' => $p1Count >= self::REQUIRED_GUIDANCE_SESSIONS
                && $p2Count >= self::REQUIRED_GUIDANCE_SESSIONS,
            'supervisors' => [
                [
                    'slot' => 1,
                    'label' => 'Dosen Pembimbing 1 - Yulia Retnowati, M.Kom.',
                    'name' => 'Yulia Retnowati, M.Kom.',
                ],
                [
                    'slot' => 2,
                    'label' => 'Dosen Pembimbing 2 - Siti Aminah, S.T., M.T.',
                    'name' => 'Siti Aminah, S.T., M.T.',
                ],
            ],
            'sessions' => $allSessions,
        ];
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function addGuidanceSession(Request $request, array $validated): void
    {
        $user = $request->user();
        $slot = (int) $validated['supervisor_slot'];
        $notes = trim((string) ($validated['notes'] ?? ''));

        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user);
            $supervisorId = $slot === 1 ? $project->supervisor_1_id : $project->supervisor_2_id;

            if ($supervisorId === null) {
                throw ValidationException::withMessages([
                    'supervisor_slot' => 'Dosen pembimbing untuk slot ini belum ditetapkan oleh Kaprodi.',
                ]);
            }

            $nextNumber = (int) GuidanceSession::query()
                ->where('thesis_project_id', $project->id)
                ->where('supervisor_slot', $slot)
                ->max('session_number') + 1;

            GuidanceSession::create([
                'thesis_project_id' => $project->id,
                'supervisor_id' => $supervisorId,
                'supervisor_slot' => $slot,
                'session_number' => $nextNumber,
                'session_date' => $validated['session_date'],
                'student_material' => $validated['topic'],
                'lecturer_note' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);

            return;
        }

        $sessions = $request->session()->get('guidance_sessions', []);
        $sessions[] = [
            'id' => 'usr-'.Str::uuid()->toString(),
            'supervisorSlot' => $slot,
            'supervisorName' => $slot === 1
                ? 'Yulia Retnowati, M.Kom.'
                : 'Siti Aminah, S.T., M.T.',
            'sessionDate' => $validated['session_date'],
            'topic' => $validated['topic'],
            'notes' => $notes !== '' ? $notes : '-',
            'status' => 'Disetujui',
        ];

        $request->session()->put('guidance_sessions', $sessions);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStageRegistration(Request $request, string $stage): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', $stage)
                ->first();

            if ($registration === null) {
                return null;
            }

            $docs = is_array($registration->documents) ? $registration->documents : [];

            return array_merge($docs, [
                'id' => $registration->id,
                'title' => $docs['title'] ?? $project->title,
                'researchField' => $docs['researchField'] ?? $project->research_field,
                'submittedAt' => $docs['submittedAt']
                    ?? ($registration->submitted_at?->format('d M Y, H:i').' WIB'),
                'status' => $registration->status,
                'verificationNote' => $registration->verification_note,
                'finalScore' => $registration->final_score !== null
                    ? number_format((float) $registration->final_score, 1, ',', '')
                    : null,
                'gradeLetter' => $registration->grade_letter,
                'decision' => $registration->decision,
                'revisionSubmitted' => (bool) ($docs['revisionSubmitted'] ?? false)
                    || $registration->status === 'awaiting_revision',
            ]);
        }

        $sessionKey = self::STAGE_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey === null) {
            return null;
        }

        $value = $request->session()->get($sessionKey);

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveStageRegistration(
        Request $request,
        string $stage,
        array $payload,
        ?string $title = null,
        ?string $researchField = null,
        ?string $thesisTrack = null
    ): void {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, $title, $researchField, $stage, $thesisTrack);

            SidangRegistration::updateOrCreate(
                [
                    'thesis_project_id' => $project->id,
                    'stage' => $stage,
                ],
                [
                    'status' => 'pending_verification',
                    'documents' => $payload,
                    'submitted_at' => now(),
                ]
            );

            return;
        }

        $sessionKey = self::STAGE_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey !== null) {
            $request->session()->put($sessionKey, $payload);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStageRevision(Request $request, string $stage): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', $stage)
                ->first();

            if ($registration === null) {
                return null;
            }

            $revision = SidangRevision::query()
                ->where('sidang_registration_id', $registration->id)
                ->latest('uploaded_at')
                ->latest('id')
                ->first();

            if ($revision === null) {
                return null;
            }

            return [
                'fileName' => $revision->file_name,
                'fileSize' => $revision->file_size_label,
                'submittedAt' => ($revision->uploaded_at ?? $revision->created_at)?->format('d M Y, H:i').' WIB',
                'filePath' => $revision->file_path,
                'supervisorStatus' => $revision->supervisor_status,
                'examinerStatus' => $revision->examiner_status,
            ];
        }

        $sessionKey = self::REVISION_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey === null) {
            return null;
        }

        $value = $request->session()->get($sessionKey);

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveStageRevision(Request $request, string $stage, array $payload): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, currentStage: $stage);

            $registration = SidangRegistration::query()->firstOrCreate(
                [
                    'thesis_project_id' => $project->id,
                    'stage' => $stage,
                ],
                [
                    'status' => 'awaiting_revision',
                    'documents' => ['title' => $project->title],
                    'submitted_at' => now(),
                ]
            );

            SidangRevision::create([
                'sidang_registration_id' => $registration->id,
                'file_path' => (string) $payload['filePath'],
                'file_name' => (string) $payload['fileName'],
                'file_size_label' => (string) $payload['fileSize'],
                'supervisor_status' => 'pending',
                'examiner_status' => 'pending',
                'uploaded_at' => now(),
            ]);

            return;
        }

        $sessionKey = self::REVISION_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey !== null) {
            $request->session()->put($sessionKey, $payload);
        }
    }

    public function isSidangAkhirRevisionSubmitted(Request $request): bool
    {
        $registration = $this->getStageRegistration($request, 'sidang-akhir');
        if ($this->isPersistedStudent($request->user())) {
            return (bool) ($registration['revisionSubmitted'] ?? false);
        }

        return (bool) $request->session()->get('sidang_akhir_revision_submitted', false);
    }

    public function markSidangAkhirRevisionSubmitted(Request $request): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'sidang-akhir')
                ->first();

            if ($registration !== null) {
                $docs = is_array($registration->documents) ? $registration->documents : [];
                $docs['revisionSubmitted'] = true;

                $registration->forceFill([
                    'documents' => $docs,
                    'status' => $registration->status === 'completed' ? 'completed' : 'awaiting_revision',
                ])->save();
            }

            return;
        }

        $request->session()->put('sidang_akhir_revision_submitted', true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getYudisiumRegistration(Request $request): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $application = YudisiumApplication::query()
                ->where('thesis_project_id', $project->id)
                ->first();

            if ($application === null) {
                return null;
            }

            $docs = is_array($application->documents) ? $application->documents : [];

            return array_merge($docs, [
                'gitRepoUrl' => $application->git_repo_url,
                'submittedAt' => $docs['submittedAt']
                    ?? ($application->submitted_at?->format('d M Y, H:i').' WIB'),
                'status' => $application->status,
                'predicate' => $application->predicate,
                'skNumber' => $application->sk_number,
                'yudisiumDate' => $application->yudisium_date?->format('d M Y'),
            ]);
        }

        $value = $request->session()->get('yudisium_registration');

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveYudisiumRegistration(Request $request, array $payload): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, currentStage: 'yudisium');

            YudisiumApplication::updateOrCreate(
                ['thesis_project_id' => $project->id],
                [
                    'git_repo_url' => (string) $payload['gitRepoUrl'],
                    'documents' => $payload,
                    'status' => 'pending_check',
                    'submitted_at' => now(),
                ]
            );

            return;
        }

        $request->session()->put('yudisium_registration', $payload);
    }

    /**
     * @param array<string, mixed> $fallback
     * @return array<string, mixed>
     */
    public function buildSemproStatusData(Request $request, array $fallback): array
    {
        $user = $request->user();
        if (! $this->isPersistedStudent($user)) {
            return array_merge([
                'hasSupervisors' => false,
                'supervisors' => [],
                'supervisorSkNumber' => null,
            ], $fallback, [
                'isEvaluated' => true,
                'requiresRevision' => true,
                'isFailed' => false,
            ]);
        }

        $project = $this->getThesisProject($user);
        $project?->loadMissing(['supervisor1', 'supervisor2']);
        $supervisors = array_values(array_filter([
            $project?->supervisor1?->name,
            $project?->supervisor2?->name,
        ]));
        $hasSupervisors = $project !== null
            && $project->supervisor_1_id !== null
            && $project->supervisor_2_id !== null;
        $reg = $project
            ? SidangRegistration::query()
                ->with(['examiners.examiner', 'schedule'])
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'sempro')
                ->first()
            : null;

        if ($reg === null) {
            return [
                'steps' => [
                    ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Menunggu', 'completed' => false],
                    ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Menunggu', 'completed' => false],
                    ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Menunggu', 'completed' => false],
                    ['number' => 4, 'label' => 'Desk Evaluation', 'statusLabel' => 'Menunggu', 'completed' => false],
                    ['number' => 5, 'label' => 'Hasil', 'statusLabel' => 'Menunggu', 'completed' => false],
                ],
                'resultLabel' => 'Menunggu pendaftaran Seminar Proposal',
                'isPassed' => true,
                'isEvaluated' => false,
                'requiresRevision' => false,
                'isFailed' => false,
                'averageScore' => '-',
                'registrationStatus' => 'pending_verification',
                'hasSupervisors' => $hasSupervisors,
                'supervisors' => $supervisors,
                'supervisorSkNumber' => $project?->supervisor_sk_number,
                'schedule' => [
                    'dateLabel' => 'Menunggu Penjadwalan Kaprodi',
                    'timeSlot' => '-',
                    'roomName' => '-',
                ],
                'assignedExaminers' => [],
                'examiners' => [],
                'downloads' => [],
            ];
        }

        $verified = ! in_array($reg->status, ['pending_verification', 'revision_needed'], true);
        $totalExaminers = $reg->examiners->count();
        $lockedCount = $reg->examiners->filter(fn ($examiner): bool => $examiner->locked_at !== null)->count();
        $hasExaminers = $totalExaminers > 0;
        $allEvaluated = $hasExaminers && $lockedCount === $totalExaminers && $reg->graded_at !== null;
        $finished = $allEvaluated && $reg->status === 'completed';
        $isFailed = $allEvaluated && $reg->status === 'failed';
        $requiresRevision = $allEvaluated && $reg->status === 'awaiting_revision';

        $examiners = $allEvaluated
            ? $reg->examiners
                ->sortBy('examiner_order')
                ->map(function ($examiner): array {
                    $notes = [];
                    if (is_array($examiner->notes) && ! empty($examiner->notes['note'])) {
                        $notes[] = (string) $examiner->notes['note'];
                    } elseif (is_array($examiner->notes)) {
                        foreach ($examiner->notes as $value) {
                            if (is_string($value) && trim($value) !== '') {
                                $notes[] = $value;
                            }
                        }
                    }

                    return [
                        'order' => $examiner->examiner_order,
                        'name' => $examiner->examiner?->name ?? 'Dewan Penguji',
                        'notes' => $notes !== [] ? $notes : ['Tidak ada catatan tambahan dari penguji.'],
                    ];
                })
                ->values()
                ->all()
            : [];

        $baseDownloads = $fallback['downloads'] ?? [];
        $downloads = $allEvaluated ? array_values($baseDownloads) : [];

        $assignedExaminers = $reg->examiners
            ->sortBy('examiner_order')
            ->map(fn ($examiner): array => [
                'order' => $examiner->examiner_order,
                'name' => $examiner->examiner?->name ?? 'Dewan Penguji '.$examiner->examiner_order,
            ])
            ->values()
            ->all();

        if ($reg->status === 'pending_verification') {
            $resultLabel = 'Menunggu verifikasi berkas oleh Kaprodi';
        } elseif ($reg->status === 'revision_needed') {
            $resultLabel = 'Perlu perbaikan kelengkapan berkas pendaftaran';
        } elseif ($reg->status === 'ready_plotting') {
            $resultLabel = 'Berkas sah, menunggu penetapan Dewan Penguji';
        } elseif (! $allEvaluated) {
            $resultLabel = $hasExaminers
                ? "Menunggu penilaian seluruh Dewan Penguji ({$lockedCount}/{$totalExaminers} penguji selesai)"
                : 'Menunggu proses Desk Evaluation Dewan Penguji';
        } else {
            $resultLabel = match ($reg->status) {
                'awaiting_revision' => 'Layak dengan perbaikan kecil/minor (unggah revisi)',
                'completed' => $reg->decision === 'pass_no_revision'
                    ? 'Layak / Lulus Tanpa Revisi'
                    : 'Layak / Lulus Seminar Proposal',
                'failed' => 'Belum memenuhi syarat kelayakan proposal',
                default => 'Evaluasi selesai',
            };
        }

        $deskStatusLabel = $allEvaluated
            ? 'Selesai'
            : ($hasExaminers ? "Menunggu ({$lockedCount}/{$totalExaminers})" : 'Menunggu');

        return [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => $verified ? 'Selesai' : 'Menunggu', 'completed' => $verified],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => $hasExaminers ? 'Selesai' : 'Menunggu', 'completed' => $hasExaminers],
                ['number' => 4, 'label' => 'Desk Evaluation', 'statusLabel' => $deskStatusLabel, 'completed' => $allEvaluated],
                ['number' => 5, 'label' => 'Hasil', 'statusLabel' => $finished ? 'Selesai' : 'Menunggu', 'completed' => $finished],
            ],
            'resultLabel' => $resultLabel,
            'isPassed' => ! $isFailed && $reg->status !== 'revision_needed',
            'isEvaluated' => $allEvaluated,
            'requiresRevision' => $requiresRevision,
            'isFailed' => $isFailed,
            'averageScore' => $allEvaluated && $reg->final_score !== null ? number_format((float) $reg->final_score, 1, ',', '') : '-',
            'registrationStatus' => $reg->status,
            'hasSupervisors' => $hasSupervisors,
            'supervisors' => $supervisors,
            'supervisorSkNumber' => $project?->supervisor_sk_number,
            'schedule' => [
                'dateLabel' => $reg->schedule?->date_label ?? 'Menunggu Penjadwalan Kaprodi',
                'timeSlot' => $reg->schedule?->time_slot ?? '-',
                'roomName' => $reg->schedule?->room_name ?? '-',
            ],
            'assignedExaminers' => $assignedExaminers,
            'examiners' => $examiners,
            'downloads' => $downloads,
        ];
    }

    /**
     * @param array<int, string> $supervisors
     * @param array<string, mixed> $fallback
     * @return array<string, mixed>
     */
    public function buildKelayakanStatusData(Request $request, array $supervisors, array $fallback): array
    {
        $user = $request->user();
        if (! $this->isPersistedStudent($user)) {
            return $fallback;
        }

        $project = $this->getThesisProject($user);
        $reg = $project
            ? SidangRegistration::query()
                ->with(['examiners.examiner', 'schedule'])
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'kelayakan')
                ->first()
            : null;

        if ($reg === null) {
            return [
                'steps' => [
                    ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                ],
                'finalScore' => '-',
                'conclusionLabel' => 'Belum mendaftar Sidang Kelayakan',
                'conclusionTone' => 'revision',
                'canReapply' => false,
                'schedule' => [
                    'dateLabel' => 'Belum dijadwalkan',
                    'timeSlot' => '-',
                    'roomName' => '-',
                    'mode' => 'Tatap Muka (Offline)',
                ],
                'supervisors' => $supervisors,
                'examiners' => [],
                'downloads' => $fallback['downloads'] ?? [],
            ];
        }

        $verified = ! in_array($reg->status, ['pending_verification', 'revision_needed'], true);
        $hasExaminers = $reg->examiners->isNotEmpty();
        $hasSchedule = $reg->schedule !== null;
        $evaluated = $reg->graded_at !== null || in_array($reg->status, ['awaiting_revision', 'completed', 'failed'], true);
        $requiresRevision = $reg->status === 'awaiting_revision';

        $stepState = static fn (bool $done, bool $previousDone): string => $done ? 'completed' : ($previousDone ? 'current' : 'pending');

        $examiners = $reg->examiners
            ->sortBy('examiner_order')
            ->map(function ($examiner): array {
                $notes = is_array($examiner->notes) ? $examiner->notes : [];

                return [
                    'order' => $examiner->examiner_order,
                    'name' => $examiner->examiner?->name ?? 'Dewan Penguji',
                    'tataTulis' => (string) ($notes['tataTulis'] ?? 'Menunggu catatan evaluasi penguji.'),
                    'penguasaanKonsep' => (string) ($notes['penguasaanKonsep'] ?? 'Menunggu catatan evaluasi penguji.'),
                    'substansiPenelitian' => (string) ($notes['substansiPenelitian'] ?? 'Menunggu catatan evaluasi penguji.'),
                ];
            })
            ->values()
            ->all();

        $tone = match ($reg->status) {
            'completed' => 'passed',
            'failed' => 'failed',
            default => 'revision',
        };

        $conclusionLabel = match ($reg->status) {
            'pending_verification' => 'Menunggu verifikasi berkas oleh Kaprodi',
            'revision_needed' => 'Perlu melengkapi berkas pendaftaran',
            'ready_plotting' => 'Berkas sah, menunggu plotting Dewan Penguji',
            'plotted' => 'Dewan Penguji ditetapkan, menunggu penjadwalan',
            'scheduled' => 'Jadwal Sidang Kelayakan telah terbit',
            'awaiting_revision' => 'Layak dengan perbaikan (silakan unggah berkas revisi)',
            'completed' => 'Layak menuju Sidang Akhir',
            'failed' => 'Belum layak, silakan perbaiki & ajukan ulang',
            default => 'Dalam proses evaluasi',
        };

        return [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => $verified ? 'Selesai' : 'Diproses', 'state' => $stepState($verified, true)],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => $hasExaminers ? 'Selesai' : 'Menunggu', 'state' => $stepState($hasExaminers, $verified)],
                ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => $hasSchedule ? 'Selesai' : 'Menunggu', 'state' => $stepState($hasSchedule, $hasExaminers)],
                ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => $reg->status === 'completed' ? 'Selesai' : ($evaluated ? 'Diproses' : 'Menunggu'), 'state' => $stepState($reg->status === 'completed', $hasSchedule || $evaluated)],
            ],
            'finalScore' => $reg->final_score !== null ? number_format((float) $reg->final_score, 1, ',', '') : '-',
            'conclusionLabel' => $conclusionLabel,
            'conclusionTone' => $tone,
            'requiresRevision' => $requiresRevision,
            'canReapply' => $reg->status === 'failed',
            'schedule' => [
                'dateLabel' => $reg->schedule?->date_label ?? 'Menunggu penjadwalan Kaprodi',
                'timeSlot' => $reg->schedule?->time_slot ?? '-',
                'roomName' => $reg->schedule?->room_name ?? '-',
                'mode' => 'Tatap Muka (Offline)',
            ],
            'supervisors' => $supervisors,
            'examiners' => $examiners,
            'downloads' => $evaluated ? ($fallback['downloads'] ?? []) : [],
        ];
    }

    /**
     * @param array<int, string> $supervisors
     * @param array<string, mixed> $fallback
     * @return array<string, mixed>
     */
    public function buildSidangAkhirStatusData(
        Request $request,
        array $supervisors,
        bool $revisionSubmitted,
        array $fallback
    ): array {
        $user = $request->user();
        if (! $this->isPersistedStudent($user)) {
            return $fallback;
        }

        $project = $this->getThesisProject($user);
        $reg = $project
            ? SidangRegistration::query()
                ->with(['examiners.examiner', 'schedule', 'revisions' => fn ($q) => $q->latest('uploaded_at')->latest('id')])
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'sidang-akhir')
                ->first()
            : null;

        if ($reg === null) {
            return [
                'steps' => [
                    ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                    ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => 'Menunggu', 'state' => 'pending'],
                ],
                'finalScore' => '-',
                'gradeLetter' => '-',
                'conclusionLabel' => 'Belum mendaftar Sidang Akhir',
                'conclusionTone' => 'revision',
                'canReapply' => false,
                'revisionBadge' => 'Belum ada pendaftaran',
                'revisionSubmitted' => false,
                'schedule' => [
                    'dateLabel' => 'Belum dijadwalkan',
                    'timeSlot' => '-',
                    'roomName' => '-',
                ],
                'supervisors' => $supervisors,
                'confirmations' => [],
                'examiners' => [],
                'downloads' => $fallback['downloads'] ?? [],
            ];
        }

        $verified = ! in_array($reg->status, ['pending_verification', 'revision_needed'], true);
        $hasExaminers = $reg->examiners->isNotEmpty();
        $hasSchedule = $reg->schedule !== null;
        $allExaminersLocked = $hasExaminers && $reg->examiners->every(fn ($ex): bool => $ex->locked_at !== null);
        $awaitingSupervisorGrade = $allExaminersLocked && $reg->graded_at === null;
        $evaluated = ! $awaitingSupervisorGrade
            && ($reg->graded_at !== null || in_array($reg->status, ['awaiting_revision', 'completed', 'failed'], true));
        $requiresRevision = $evaluated && $reg->status === 'awaiting_revision';
        $latestRevision = $reg->revisions->first();
        $stepState = static fn (bool $done, bool $previousDone): string => $done ? 'completed' : ($previousDone ? 'current' : 'pending');

        $confirmations = [];
        $supApprovals = is_array($latestRevision?->supervisor_approvals) ? $latestRevision->supervisor_approvals : [];
        $exApprovals = is_array($latestRevision?->examiner_approvals) ? $latestRevision->examiner_approvals : [];

        if ($project?->supervisor1) {
            $sup1Done = ($supApprovals[(string) $project->supervisor1->id]['status'] ?? null) === 'approved'
                || $latestRevision?->supervisor_status === 'approved'
                || $reg->status === 'completed';
            $confirmations[] = [
                'roleLabel' => 'Pembimbing 1',
                'status' => $sup1Done ? 'done' : 'waiting',
                'statusLabel' => $sup1Done ? 'Selesai' : 'Menunggu',
            ];
        }
        if ($project?->supervisor2) {
            $sup2Done = ($supApprovals[(string) $project->supervisor2->id]['status'] ?? null) === 'approved'
                || $latestRevision?->supervisor_status === 'approved'
                || $reg->status === 'completed';
            $confirmations[] = [
                'roleLabel' => 'Pembimbing 2',
                'status' => $sup2Done ? 'done' : 'waiting',
                'statusLabel' => $sup2Done ? 'Selesai' : 'Menunggu',
            ];
        }
        foreach ($reg->examiners->sortBy('examiner_order') as $examiner) {
            $exDone = ($exApprovals[(string) $examiner->examiner_id]['status'] ?? null) === 'approved'
                || $latestRevision?->examiner_status === 'approved'
                || $reg->status === 'completed';
            $confirmations[] = [
                'roleLabel' => 'Penguji '.$examiner->examiner_order,
                'status' => $exDone ? 'done' : 'waiting',
                'statusLabel' => $exDone ? 'Selesai' : 'Menunggu',
            ];
        }

        $examiners = $reg->examiners
            ->sortBy('examiner_order')
            ->map(function ($examiner): array {
                $notes = is_array($examiner->notes) ? $examiner->notes : [];

                return [
                    'order' => $examiner->examiner_order,
                    'name' => $examiner->examiner?->name ?? 'Dewan Penguji',
                    'tataTulis' => (string) ($notes['tataTulis'] ?? 'Menunggu catatan evaluasi penguji.'),
                    'penguasaanKonsep' => (string) ($notes['penguasaanKonsep'] ?? 'Menunggu catatan evaluasi penguji.'),
                    'substansiPenelitian' => (string) ($notes['substansiPenelitian'] ?? 'Menunggu catatan evaluasi penguji.'),
                ];
            })
            ->values()
            ->all();

        $tone = match ($reg->status) {
            'completed' => 'passed',
            'failed' => 'failed',
            default => 'revision',
        };

        $conclusionLabel = $awaitingSupervisorGrade
            ? 'Penilaian penguji selesai · Menunggu Nilai Pembimbing sebelum hasil akhir dibuka'
            : match ($reg->status) {
                'pending_verification' => 'Menunggu verifikasi berkas oleh Kaprodi',
                'revision_needed' => 'Perlu melengkapi berkas pendaftaran',
                'ready_plotting' => 'Berkas sah, menunggu plotting Dewan Penguji',
                'plotted' => 'Dewan Penguji ditetapkan, menunggu penjadwalan',
                'scheduled' => 'Jadwal Sidang Akhir telah terbit',
                'awaiting_revision' => 'Lulus dengan perbaikan (unggah revisi final)',
                'completed' => 'Lulus Sidang Akhir — Siap mendaftar Yudisium',
                'failed' => 'Belum lulus Sidang Akhir',
                default => 'Dalam proses evaluasi',
            };

        return [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => $verified ? 'Selesai' : 'Diproses', 'state' => $stepState($verified, true)],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => $hasExaminers ? 'Selesai' : 'Menunggu', 'state' => $stepState($hasExaminers, $verified)],
                ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => $hasSchedule ? 'Selesai' : 'Menunggu', 'state' => $stepState($hasSchedule, $hasExaminers)],
                ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => $reg->status === 'completed' ? 'Selesai' : ($evaluated ? 'Diproses' : 'Menunggu'), 'state' => $stepState($reg->status === 'completed', $hasSchedule || $evaluated)],
            ],
            'finalScore' => ($evaluated && $reg->final_score !== null) ? number_format((float) $reg->final_score, 1, ',', '') : '-',
            'gradeLetter' => ($evaluated && $reg->grade_letter !== null) ? $reg->grade_letter : '-',
            'conclusionLabel' => $conclusionLabel,
            'conclusionTone' => $tone,
            'requiresRevision' => $requiresRevision,
            'canReapply' => $evaluated && $reg->status === 'failed',
            'revisionBadge' => $reg->status === 'completed'
                ? 'Perbaikan disetujui'
                : ($revisionSubmitted ? 'Konfirmasi perbaikan diajukan' : ($latestRevision ? 'Menunggu verifikasi penguji' : 'Belum ada revisi diunggah')),
            'revisionSubmitted' => $revisionSubmitted,
            'schedule' => [
                'dateLabel' => $reg->schedule?->date_label ?? 'Menunggu penjadwalan Kaprodi',
                'timeSlot' => $reg->schedule?->time_slot ?? '-',
                'roomName' => $reg->schedule?->room_name ?? '-',
            ],
            'supervisors' => $supervisors,
            'confirmations' => $confirmations,
            'examiners' => $evaluated ? $examiners : [],
            'downloads' => $evaluated ? ($fallback['downloads'] ?? []) : [],
        ];
    }

    /**
     * @param array<string, mixed> $fallbackThesisSummary
     * @param array<string, mixed> $fallbackStatusData
     * @return array{thesisSummary: array<string, mixed>, statusData: array<string, mixed>}
     */
    public function buildYudisiumViewData(
        Request $request,
        string $thesisTitle,
        array $fallbackThesisSummary,
        array $fallbackStatusData
    ): array {
        $user = $request->user();
        if (! $this->isPersistedStudent($user)) {
            return [
                'thesisSummary' => $fallbackThesisSummary,
                'statusData' => $fallbackStatusData,
            ];
        }

        $project = $this->getThesisProject($user);
        $sidangAkhirReg = $project
            ? SidangRegistration::query()
                ->with(['examiners.examiner', 'schedule'])
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'sidang-akhir')
                ->first()
            : null;
        $application = $project?->yudisiumApplication;

        $boardMembers = [];
        if ($project?->supervisor1) {
            $boardMembers[] = [
                'role' => 'Pembimbing Utama (I)',
                'name' => $project->supervisor1->name,
                'nip' => $project->supervisor1->nip ?? '-',
                'statusLabel' => 'Disetujui',
            ];
        }
        if ($project?->supervisor2) {
            $boardMembers[] = [
                'role' => 'Pembimbing Pendamping (II)',
                'name' => $project->supervisor2->name,
                'nip' => $project->supervisor2->nip ?? '-',
                'statusLabel' => 'Disetujui',
            ];
        }
        if ($sidangAkhirReg) {
            foreach ($sidangAkhirReg->examiners->sortBy('examiner_order') as $examiner) {
                $boardMembers[] = [
                    'role' => $examiner->examiner_order === 1 ? 'Ketua Penguji' : 'Anggota Penguji '.($examiner->examiner_order - 1),
                    'name' => $examiner->examiner?->name ?? 'Dewan Penguji',
                    'nip' => $examiner->examiner?->nip ?? '-',
                    'statusLabel' => $sidangAkhirReg->status === 'completed' ? 'Disetujui' : 'Terjadwal',
                ];
            }
        }

        $finalScoreLabel = ($sidangAkhirReg?->final_score !== null)
            ? number_format((float) $sidangAkhirReg->final_score, 1, ',', '').' / '.($sidangAkhirReg->grade_letter ?? '-')
            : 'Menunggu Penilaian Final';

        $thesisSummary = [
            'title' => $project?->title ?? $thesisTitle,
            'defenseDate' => $sidangAkhirReg?->schedule?->date_label ?? 'Belum dijadwalkan',
            'finalGradeLabel' => $finalScoreLabel,
            'boardMembers' => $boardMembers,
        ];

        $isApproved = $application?->status === 'approved';
        $isScheduled = $application?->status === 'scheduled' || $isApproved;
        $isSubmitted = $application !== null;
        $hasTranscriptVerified = (bool) ($application?->transcript_verified ?? false) || $isScheduled;
        $rawStatus = $isApproved ? 'approved' : ($isScheduled ? 'scheduled' : 'pending_check');
        $yudisiumDateLabel = $application?->yudisium_date?->translatedFormat('l, d M Y')
            ?? 'Menunggu Penjadwalan Kaprodi';

        $statusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => $isSubmitted ? 'Selesai' : 'Menunggu', 'completed' => $isSubmitted],
                ['number' => 2, 'label' => 'Verifikasi & Jadwal Yudisium', 'statusLabel' => $isScheduled ? 'Selesai' : ($hasTranscriptVerified ? 'Diproses' : 'Menunggu'), 'completed' => $isScheduled],
                ['number' => 3, 'label' => 'Pelaksanaan Yudisium', 'statusLabel' => $isApproved ? 'Selesai' : ($isScheduled ? 'Terjadwal' : 'Menunggu'), 'completed' => $isApproved],
                ['number' => 4, 'label' => 'ACC & Hasil Yudisium', 'statusLabel' => $isApproved ? 'Selesai' : 'Menunggu', 'completed' => $isApproved],
            ],
            'status' => $rawStatus,
            'graduationStatus' => $isApproved
                ? 'Lulus Sidang & Yudisium Sah'
                : ($isScheduled
                    ? 'Yudisium Terjadwal · Menunggu Pelaksanaan & ACC Kaprodi'
                    : ($isSubmitted ? 'Menunggu Verifikasi & Penjadwalan Kaprodi' : 'Belum mendaftar Yudisium')),
            'predicateLabel' => $isApproved ? ($application?->predicate ?? '-') : 'Menunggu ACC Kaprodi',
            'yudisiumWave' => 'Periode Berjalan',
            'gpa' => $isScheduled && $application?->gpa !== null ? number_format((float) $application->gpa, 2) : '-',
            'gpaNote' => 'Standar Cum Laude ≥ 3.76',
            'totalCredits' => $isScheduled && $application?->total_credits !== null ? (string) $application->total_credits : '-',
            'creditsNote' => 'Syarat Kelulusan Prodi RPL',
            'registrationNumber' => $application ? 'YUD-RPL-'.str_pad((string) $application->id, 4, '0', STR_PAD_LEFT) : '-',
            'submittedAt' => ($application?->submitted_at ?? $application?->created_at)
                ? ($application?->submitted_at ?? $application?->created_at)->format('d M Y, H:i').' WIB'
                : '-',
            'studyDuration' => '-',
            'skNumber' => $isApproved ? ($application?->sk_number ?? '-') : 'Menunggu ACC Yudisium oleh Kaprodi',
            'yudisiumSchedule' => [
                'status' => $rawStatus,
                'dateLabel' => $yudisiumDateLabel,
                'statusLabel' => $isApproved
                    ? 'Yudisium Terlaksana & Di-ACC Kaprodi'
                    : ($isScheduled ? 'Terjadwal · Menunggu Pelaksanaan & ACC Kaprodi' : 'Menunggu Verifikasi & Penjadwalan Kaprodi'),
                'plannedPredicate' => $isScheduled ? ($application?->predicate ?? '-') : '-',
                'note' => $isApproved
                    ? 'Hasil Yudisium telah resmi ditetapkan dan disahkan oleh Ketua Program Studi.'
                    : ($isScheduled
                        ? 'Jadwal yudisium telah ditetapkan oleh Kaprodi. Hasil kelulusan resmi akan tampil setelah pelaksanaan yudisium di-ACC.'
                        : 'Berkas persyaratan yudisium Anda sedang diperiksa oleh Kaprodi.'),
            ],
        ];

        return [
            'thesisSummary' => $thesisSummary,
            'statusData' => $statusData,
        ];
    }

    /**
     * @return array{stage: ?string, rank: int, note: ?string, archives: array<string, array<string, mixed>>, title: ?string}
     */
    public function getFastTrackState(Request $request): array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            $stage = $project?->fast_track_stage;
            $archives = is_array($project?->legacy_archives) ? $project->legacy_archives : [];

            return [
                'stage' => $stage,
                'rank' => ThesisProject::stageRank($stage),
                'note' => $project?->fast_track_note,
                'archives' => $archives,
                'title' => $project?->title,
            ];
        }

        $sessionState = $request->session()->get('mahasiswa_fast_track', []);
        $stage = is_string($sessionState['stage'] ?? null) ? $sessionState['stage'] : null;
        $archives = is_array($sessionState['archives'] ?? null) ? $sessionState['archives'] : [];

        return [
            'stage' => $stage,
            'rank' => ThesisProject::stageRank($stage),
            'note' => is_string($sessionState['note'] ?? null) ? $sessionState['note'] : null,
            'archives' => $archives,
            'title' => is_string($sessionState['title'] ?? null) ? $sessionState['title'] : null,
        ];
    }

    /**
     * @return array{isBypassed: bool, stageLabel: string, note: ?string, file: ?array<string, mixed>, uploadUrl: string, downloadUrl: string}
     */
    public function buildLegacyArchiveInfo(Request $request, string $stage): array
    {
        $fastTrack = $this->getFastTrackState($request);
        $hasRegistration = $this->getStageRegistration($request, $stage) !== null;
        $isBypassed = ! $hasRegistration && $fastTrack['rank'] > ThesisProject::stageRank($stage);
        $archive = $fastTrack['archives'][$stage] ?? null;

        $stageLabels = [
            'sempro' => 'Seminar Proposal',
            'kelayakan' => 'Sidang Kelayakan',
            'sidang-akhir' => 'Sidang Akhir',
        ];

        return [
            'isBypassed' => $isBypassed,
            'stageLabel' => $stageLabels[$stage] ?? $stage,
            'note' => $fastTrack['note'],
            'file' => is_array($archive) ? [
                'fileName' => (string) ($archive['fileName'] ?? 'arsip.zip'),
                'fileSizeLabel' => (string) ($archive['fileSizeLabel'] ?? '-'),
                'uploadedAt' => (string) ($archive['uploadedAt'] ?? '-'),
                'note' => $archive['note'] ?? null,
            ] : null,
            'uploadUrl' => "/mahasiswa/arsip-migrasi/{$stage}",
            'downloadUrl' => "/mahasiswa/arsip-migrasi/{$stage}/unduh",
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveLegacyArchive(Request $request, string $stage, array $payload): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user);
            $archives = is_array($project->legacy_archives) ? $project->legacy_archives : [];
            $archives[$stage] = $payload;
            $project->forceFill(['legacy_archives' => $archives])->save();

            return;
        }

        $sessionState = $request->session()->get('mahasiswa_fast_track', []);
        $archives = is_array($sessionState['archives'] ?? null) ? $sessionState['archives'] : [];
        $archives[$stage] = $payload;
        $sessionState['archives'] = $archives;
        $request->session()->put('mahasiswa_fast_track', $sessionState);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLegacyArchive(Request $request, string $stage): ?array
    {
        $fastTrack = $this->getFastTrackState($request);
        $archive = $fastTrack['archives'][$stage] ?? null;

        return is_array($archive) ? $archive : null;
    }

    public function isStageCompleted(Request $request, string $stage): bool
    {
        if (! $this->isPersistedStudent($request->user())) {
            return $this->getStageRegistration($request, $stage) !== null;
        }

        $registration = $this->getStageRegistration($request, $stage);

        return $registration !== null && ($registration['status'] ?? null) === 'completed';
    }

    public function hasAssignedSupervisors(Request $request): bool
    {
        $user = $request->user();
        if (! $this->isPersistedStudent($user)) {
            return true;
        }

        $project = $this->getThesisProject($user);

        return $project !== null
            && $project->supervisor_1_id !== null
            && $project->supervisor_2_id !== null;
    }
}
