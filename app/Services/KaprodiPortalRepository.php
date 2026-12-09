<?php

namespace App\Services;

use App\Models\SidangExaminer;
use App\Models\SidangRegistration;
use App\Models\SidangSchedule;
use App\Models\ThesisProject;
use App\Models\User;
use App\Models\YudisiumApplication;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class KaprodiPortalRepository
{
    public function isPersistedKaprodi(?User $user): bool
    {
        return $user !== null && $user->exists && $user->role === 'kaprodi';
    }

    /**
     * @return array<int, array{name: string, nip: string, expertise: string}>
     */
    public function lecturersCatalog(Request $request): array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            return KaprodiWorkspaceState::lecturersCatalog();
        }

        $lecturers = User::query()
            ->whereIn('role', ['dosen', 'kaprodi'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'name' => $user->name,
                'nip' => $user->nip ?? '-',
                'expertise' => $user->expertise ?? 'Rekayasa Perangkat Lunak',
            ])
            ->values()
            ->all();

        return $lecturers !== [] ? $lecturers : KaprodiWorkspaceState::lecturersCatalog();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPlottingItems(Request $request): array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            return KaprodiWorkspaceState::getPlottingItems($request);
        }

        return SidangRegistration::query()
            ->with([
                'thesisProject.student',
                'thesisProject.supervisor1',
                'thesisProject.supervisor2',
                'examiners.examiner',
                'schedule',
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SidangRegistration $reg): array => $this->mapPlottingItem($reg))
            ->values()
            ->all();
    }

    public function verifyRegistration(
        Request $request,
        string $stage,
        string $nim,
        string $decision,
        string $note
    ): void {
        $lockedStatuses = ['scheduled', 'awaiting_revision', 'completed', 'failed'];

        if (! $this->isPersistedKaprodi($request->user())) {
            $items = KaprodiWorkspaceState::getPlottingItems($request);
            $found = false;

            foreach ($items as &$item) {
                if ($item['stage'] === $stage && $item['nim'] === $nim) {
                    if (in_array($item['status'], $lockedStatuses, true) || ! empty($item['hasEvaluations'])) {
                        throw ValidationException::withMessages([
                            'verification' => 'Status pendaftaran saat ini tidak lagi mengizinkan perubahan verifikasi berkas.',
                        ]);
                    }

                    $item['status'] = $decision === 'approved' ? 'ready_plotting' : 'revision_needed';
                    $item['verificationNote'] = $note;
                    if ($decision === 'rejected') {
                        $item['examiners'] = [];
                    }
                    $found = true;
                    break;
                }
            }
            unset($item);

            if (! $found) {
                abort(404);
            }

            KaprodiWorkspaceState::savePlottingItems($request, $items);

            return;
        }

        $registration = $this->findRegistrationByStageAndNim($stage, $nim);
        if (
            in_array($registration->status, $lockedStatuses, true)
            || $registration->examiners()->whereNotNull('locked_at')->exists()
        ) {
            throw ValidationException::withMessages([
                'verification' => 'Status pendaftaran atau penilaian penguji saat ini tidak lagi mengizinkan perubahan verifikasi berkas.',
            ]);
        }

        DB::transaction(function () use ($registration, $decision, $note): void {
            if ($decision === 'rejected' && $registration->status === 'plotted') {
                $registration->examiners()->whereNull('locked_at')->delete();
            }

            $registration->forceFill([
                'status' => $decision === 'approved' ? 'ready_plotting' : 'revision_needed',
                'verification_note' => $note,
            ])->save();
        });
    }

    /**
     * @param array<int, string> $supervisors
     * @param array<int, string> $examiners
     */
    public function assignBoard(
        Request $request,
        string $stage,
        string $nim,
        array $supervisors,
        array $examiners
    ): string {
        $blockedStatuses = ['pending_verification', 'revision_needed', 'awaiting_revision', 'completed', 'failed'];

        if (! $this->isPersistedKaprodi($request->user())) {
            $items = KaprodiWorkspaceState::getPlottingItems($request);
            $targetIndex = null;
            foreach ($items as $idx => $item) {
                if ($item['stage'] === $stage && $item['nim'] === $nim) {
                    $targetIndex = $idx;
                    break;
                }
            }

            if ($targetIndex === null) {
                abort(404);
            }

            if (in_array($items[$targetIndex]['status'], $blockedStatuses, true)) {
                throw ValidationException::withMessages([
                    'examiners' => 'Dewan Penguji hanya dapat ditetapkan atau direvisi sebelum penilaian penguji dimulai.',
                ]);
            }

            if (! empty($items[$targetIndex]['hasEvaluations'])) {
                throw ValidationException::withMessages([
                    'examiners' => 'Dewan Penguji tidak dapat diubah karena sudah ada penguji yang menyimpan penilaian.',
                ]);
            }

            $items[$targetIndex]['supervisors'] = $supervisors;
            $items[$targetIndex]['examiners'] = $examiners;
            $items[$targetIndex]['status'] = $items[$targetIndex]['scheduleId'] !== null ? 'scheduled' : 'plotted';

            KaprodiWorkspaceState::savePlottingItems($request, $items);

            return (string) $items[$targetIndex]['studentName'];
        }

        $registration = $this->findRegistrationByStageAndNim($stage, $nim);
        if (in_array($registration->status, $blockedStatuses, true)) {
            throw ValidationException::withMessages([
                'examiners' => 'Dewan Penguji hanya dapat ditetapkan atau direvisi sebelum penilaian penguji dimulai.',
            ]);
        }

        if ($registration->examiners()->whereNotNull('locked_at')->exists()) {
            throw ValidationException::withMessages([
                'examiners' => 'Dewan Penguji tidak dapat diubah karena sudah ada penguji yang menyimpan penilaian.',
            ]);
        }

        $project = $registration->thesisProject;
        $studentName = $project?->student?->name ?? 'Mahasiswa';

        DB::transaction(function () use ($registration, $project, $supervisors, $examiners): void {
            if ($project !== null && count($supervisors) >= 2) {
                $sup1 = User::query()->where('name', $supervisors[0])->first();
                $sup2 = User::query()->where('name', $supervisors[1])->first();
                $project->forceFill([
                    'supervisor_1_id' => $sup1?->id ?? $project->supervisor_1_id,
                    'supervisor_2_id' => $sup2?->id ?? $project->supervisor_2_id,
                ])->save();
            }

            SidangExaminer::query()
                ->where('sidang_registration_id', $registration->id)
                ->delete();

            foreach ($examiners as $index => $examinerName) {
                $examinerUser = User::query()->where('name', $examinerName)->first();
                if ($examinerUser === null) {
                    throw ValidationException::withMessages([
                        'examiners' => "Data dosen {$examinerName} tidak ditemukan di database.",
                    ]);
                }

                SidangExaminer::create([
                    'sidang_registration_id' => $registration->id,
                    'examiner_id' => $examinerUser->id,
                    'examiner_order' => $index + 1,
                ]);
            }

            $hasSchedule = $registration->schedule()->exists();
            $registration->forceFill([
                'status' => $hasSchedule ? 'scheduled' : 'plotted',
            ])->save();
        });

        return $studentName;
    }

    public function assignSupervisors(
        Request $request,
        string $nim,
        string $supervisor1Name,
        string $supervisor2Name,
        string $skNumber
    ): string {
        if (! $this->isPersistedKaprodi($request->user())) {
            $items = KaprodiWorkspaceState::getPlottingItems($request);
            $targetIndex = null;
            foreach ($items as $idx => $item) {
                if ($item['stage'] === 'sempro' && $item['nim'] === $nim) {
                    $targetIndex = $idx;
                    break;
                }
            }

            if ($targetIndex === null) {
                abort(404);
            }

            $supervisors = [$supervisor1Name, $supervisor2Name];
            $existingExaminers = $items[$targetIndex]['examiners'] ?? [];
            $conflicts = array_values(array_intersect($supervisors, $existingExaminers));
            if ($conflicts !== []) {
                $conflictNames = implode(', ', $conflicts);
                throw ValidationException::withMessages([
                    'supervisors' => "Dosen ({$conflictNames}) sudah terplot sebagai Dewan Penguji mahasiswa ini; pilih pembimbing lain atau ubah penguji terlebih dahulu.",
                ]);
            }

            $items[$targetIndex]['supervisors'] = $supervisors;
            $items[$targetIndex]['supervisorSkNumber'] = $skNumber;
            KaprodiWorkspaceState::savePlottingItems($request, $items);

            return (string) $items[$targetIndex]['studentName'];
        }

        $registration = $this->findRegistrationByStageAndNim('sempro', $nim);
        if ($registration->status !== 'completed') {
            throw ValidationException::withMessages([
                'supervisors' => 'Penetapan Pembimbing & SK hanya dapat dilakukan setelah tahap Seminar Proposal dinyatakan selesai/lulus oleh seluruh Dewan Penguji.',
            ]);
        }

        $project = $registration->thesisProject;
        $studentName = $project?->student?->name ?? 'Mahasiswa';

        $existingExaminers = $registration->examiners
            ->map(fn (SidangExaminer $ex): ?string => $ex->examiner?->name)
            ->filter()
            ->values()
            ->all();

        $conflicts = array_values(array_intersect([$supervisor1Name, $supervisor2Name], $existingExaminers));
        if ($conflicts !== []) {
            $conflictNames = implode(', ', $conflicts);
            throw ValidationException::withMessages([
                'supervisors' => "Dosen ({$conflictNames}) sudah terplot sebagai Dewan Penguji mahasiswa ini; pilih pembimbing lain atau ubah penguji terlebih dahulu.",
            ]);
        }

        $sup1 = User::query()->where('name', $supervisor1Name)->firstOrFail();
        $sup2 = User::query()->where('name', $supervisor2Name)->firstOrFail();

        $project?->forceFill([
            'supervisor_1_id' => $sup1->id,
            'supervisor_2_id' => $sup2->id,
            'supervisor_sk_number' => $skNumber,
        ])->save();

        return $studentName;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSchedules(Request $request): array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            return KaprodiWorkspaceState::getSchedules($request);
        }

        return SidangSchedule::query()
            ->with([
                'sidangRegistration.thesisProject.student',
                'sidangRegistration.thesisProject.supervisor1',
                'sidangRegistration.thesisProject.supervisor2',
                'sidangRegistration.examiners.examiner',
            ])
            ->orderByDesc('sidang_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (SidangSchedule $schedule): array {
                $reg = $schedule->sidangRegistration;
                $project = $reg?->thesisProject;
                $student = $project?->student;
                $stage = $reg?->stage ?? 'kelayakan';

                return [
                    'id' => (string) $schedule->id,
                    'itemId' => (string) ($reg?->id ?? $schedule->id),
                    'stage' => $stage,
                    'stageLabel' => $this->stageLabel($stage),
                    'durationLabel' => $this->durationLabel($stage),
                    'nim' => $student?->nim ?? '-',
                    'studentName' => $student?->name ?? 'Mahasiswa RPL',
                    'thesisTitle' => $project?->title ?? '-',
                    'dateLabel' => $schedule->date_label,
                    'timeSlot' => $schedule->time_slot,
                    'roomName' => $schedule->room_name,
                    'supervisors' => array_values(array_filter([
                        $project?->supervisor1?->name,
                        $project?->supervisor2?->name,
                    ])),
                    'supervisorSkNumber' => $project?->supervisor_sk_number,
                    'examiners' => $reg
                        ? $reg->examiners
                            ->sortBy('examiner_order')
                            ->map(fn (SidangExaminer $ex): ?string => $ex->examiner?->name)
                            ->filter()
                            ->values()
                            ->all()
                        : [],
                    'isPublished' => (bool) $schedule->is_published,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{stageLabel: string, studentName: string}
     */
    public function createSchedule(
        Request $request,
        string $itemId,
        string $dateLabel,
        string $timeSlot,
        string $roomName
    ): array {
        if (! $this->isPersistedKaprodi($request->user())) {
            $plottingItems = KaprodiWorkspaceState::getPlottingItems($request);
            $targetIndex = null;
            foreach ($plottingItems as $idx => $item) {
                if ($item['id'] === $itemId) {
                    $targetIndex = $idx;
                    break;
                }
            }

            if ($targetIndex === null) {
                abort(404);
            }

            $target = $plottingItems[$targetIndex];
            if (count($target['examiners'] ?? []) < 2) {
                throw ValidationException::withMessages([
                    'item_id' => 'Dewan Penguji harus ditetapkan terlebih dahulu sebelum mengatur jadwal.',
                ]);
            }

            $schedules = KaprodiWorkspaceState::getSchedules($request);
            $this->assertNoScheduleConflict($schedules, $target['examiners'], $dateLabel, $timeSlot, $roomName);

            $scheduleId = 'sch-'.$target['id'].'-'.count($schedules);
            $newSchedule = [
                'id' => $scheduleId,
                'itemId' => $target['id'],
                'stage' => $target['stage'],
                'stageLabel' => $target['stageLabel'],
                'durationLabel' => $this->durationLabel((string) $target['stage']),
                'nim' => $target['nim'],
                'studentName' => $target['studentName'],
                'thesisTitle' => $target['thesisTitle'],
                'dateLabel' => $dateLabel,
                'timeSlot' => $timeSlot,
                'roomName' => $roomName,
                'supervisors' => $target['supervisors'],
                'examiners' => $target['examiners'],
                'isPublished' => false,
            ];

            array_unshift($schedules, $newSchedule);
            $plottingItems[$targetIndex]['status'] = 'scheduled';
            $plottingItems[$targetIndex]['scheduleId'] = $scheduleId;

            KaprodiWorkspaceState::saveSchedules($request, $schedules);
            KaprodiWorkspaceState::savePlottingItems($request, $plottingItems);

            return [
                'stageLabel' => (string) $target['stageLabel'],
                'studentName' => (string) $target['studentName'],
            ];
        }

        $registration = SidangRegistration::query()
            ->with(['thesisProject.student', 'examiners.examiner'])
            ->find($itemId);

        if ($registration === null) {
            abort(404);
        }

        $examiners = $registration->examiners
            ->map(fn (SidangExaminer $ex): ?string => $ex->examiner?->name)
            ->filter()
            ->values()
            ->all();

        if (count($examiners) < 2) {
            throw ValidationException::withMessages([
                'item_id' => 'Dewan Penguji harus ditetapkan terlebih dahulu sebelum mengatur jadwal.',
            ]);
        }

        $existingSchedules = $this->getSchedules($request);
        $this->assertNoScheduleConflict($existingSchedules, $examiners, $dateLabel, $timeSlot, $roomName);

        DB::transaction(function () use ($registration, $dateLabel, $timeSlot, $roomName): void {
            SidangSchedule::updateOrCreate(
                ['sidang_registration_id' => $registration->id],
                [
                    'sidang_date' => $this->parseDateOrFallback($dateLabel),
                    'date_label' => $dateLabel,
                    'time_slot' => $timeSlot,
                    'room_name' => $roomName,
                    'duration_minutes' => $registration->stage === 'sidang-akhir' ? 60 : 90,
                    'is_published' => false,
                ]
            );

            $registration->forceFill(['status' => 'scheduled'])->save();
        });

        return [
            'stageLabel' => $this->stageLabel($registration->stage),
            'studentName' => $registration->thesisProject?->student?->name ?? 'Mahasiswa',
        ];
    }

    public function toggleSchedulePublish(Request $request, string $id): bool
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            $schedules = KaprodiWorkspaceState::getSchedules($request);
            $found = false;
            $publishedState = false;

            foreach ($schedules as &$schedule) {
                if ($schedule['id'] === $id) {
                    if (($schedule['stage'] ?? '') !== 'sidang-akhir') {
                        throw ValidationException::withMessages([
                            'schedule' => 'Publikasi jadwal ke mahasiswa hanya berlaku untuk tahap Sidang Akhir.',
                        ]);
                    }
                    $schedule['isPublished'] = ! $schedule['isPublished'];
                    $publishedState = $schedule['isPublished'];
                    $found = true;
                    break;
                }
            }
            unset($schedule);

            if (! $found) {
                abort(404);
            }

            KaprodiWorkspaceState::saveSchedules($request, $schedules);

            return $publishedState;
        }

        $schedule = SidangSchedule::query()->with('sidangRegistration')->find($id);
        if ($schedule === null) {
            abort(404);
        }

        if ($schedule->sidangRegistration?->stage !== 'sidang-akhir') {
            throw ValidationException::withMessages([
                'schedule' => 'Publikasi jadwal ke mahasiswa hanya berlaku untuk tahap Sidang Akhir.',
            ]);
        }

        $schedule->forceFill(['is_published' => ! $schedule->is_published])->save();

        return (bool) $schedule->is_published;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getYudisiumItems(Request $request): array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            return KaprodiWorkspaceState::getYudisiumItems($request);
        }

        return YudisiumApplication::query()
            ->with(['thesisProject.student'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (YudisiumApplication $app): array {
                $project = $app->thesisProject;
                $student = $project?->student;
                $status = match ($app->status) {
                    'approved' => 'approved',
                    'ready_sk', 'ready_approval' => 'ready_approval',
                    default => 'pending_check',
                };

                $docs = is_array($app->documents) ? $app->documents : [];

                return [
                    'nim' => $student?->nim ?? '-',
                    'studentName' => $student?->name ?? 'Mahasiswa RPL',
                    'angkatan' => $student?->angkatan ?? 2021,
                    'thesisTitle' => $project?->title ?? '-',
                    'gpa' => $app->gpa !== null ? number_format((float) $app->gpa, 2) : '0.00',
                    'totalCredits' => $app->total_credits ?? 144,
                    'hasGradeE' => (bool) $app->has_grade_e,
                    'transcriptVerified' => (bool) $app->transcript_verified,
                    'gitRepoUrl' => $app->git_repo_url,
                    'submittedAt' => ($app->submitted_at ?? $app->created_at)?->format('d M Y · H.i').' WIB',
                    'status' => $status,
                    'predicate' => $app->predicate,
                    'yudisiumDate' => $app->yudisium_date?->format('d M Y'),
                    'skNumber' => $app->sk_number,
                    'documents' => $this->normalizeYudisiumDocuments($docs),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function approveYudisium(Request $request, string $nim, array $validated): string
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            $items = KaprodiWorkspaceState::getYudisiumItems($request);
            $targetStudentName = null;

            foreach ($items as &$item) {
                if ($item['nim'] !== $nim) {
                    continue;
                }

                if ($item['hasGradeE']) {
                    throw ValidationException::withMessages([
                        'transcript_verified' => 'Mahasiswa masih memiliki nilai E pada transkrip sehingga belum dapat disahkan untuk Yudisium.',
                    ]);
                }

                $gpa = round((float) $validated['gpa'], 2);
                $totalCredits = (int) $validated['total_credits'];

                $item['transcriptVerified'] = true;
                $item['status'] = 'approved';
                $item['gpa'] = number_format($gpa, 2);
                $item['totalCredits'] = $totalCredits;
                $item['predicate'] = $validated['predicate'];
                $item['yudisiumDate'] = $validated['yudisium_date'];
                $item['skNumber'] = $validated['sk_number'];
                $targetStudentName = $item['studentName'];
                break;
            }
            unset($item);

            if ($targetStudentName === null) {
                abort(404);
            }

            KaprodiWorkspaceState::saveYudisiumItems($request, $items);

            return (string) $targetStudentName;
        }

        $application = YudisiumApplication::query()
            ->with(['thesisProject.student'])
            ->whereHas('thesisProject.student', fn ($q) => $q->where('nim', $nim))
            ->first();

        if ($application === null) {
            abort(404);
        }

        if ($application->has_grade_e) {
            throw ValidationException::withMessages([
                'transcript_verified' => 'Mahasiswa masih memiliki nilai E pada transkrip sehingga belum dapat disahkan untuk Yudisium.',
            ]);
        }

        $application->forceFill([
            'transcript_verified' => true,
            'status' => 'approved',
            'gpa' => round((float) $validated['gpa'], 2),
            'total_credits' => (int) $validated['total_credits'],
            'predicate' => $validated['predicate'],
            'yudisium_date' => $this->parseDateOrFallback((string) $validated['yudisium_date']),
            'sk_number' => $validated['sk_number'],
            'approved_at' => now(),
        ])->save();

        return $application->thesisProject?->student?->name ?? 'Mahasiswa';
    }

    private function findRegistrationByStageAndNim(string $stage, string $nim): SidangRegistration
    {
        $registration = SidangRegistration::query()
            ->with(['thesisProject.student', 'thesisProject.supervisor1', 'thesisProject.supervisor2', 'examiners.examiner', 'schedule'])
            ->where('stage', $stage)
            ->whereHas('thesisProject.student', fn ($q) => $q->where('nim', $nim))
            ->first();

        if ($registration === null) {
            abort(404);
        }

        return $registration;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPlottingItem(SidangRegistration $reg): array
    {
        $project = $reg->thesisProject;
        $student = $project?->student;
        $docs = is_array($reg->documents) ? $reg->documents : [];

        return [
            'id' => (string) $reg->id,
            'stage' => $reg->stage,
            'stageLabel' => $this->stageLabel($reg->stage),
            'nim' => $student?->nim ?? '-',
            'studentName' => $student?->name ?? 'Mahasiswa RPL',
            'angkatan' => $student?->angkatan ?? 2021,
            'thesisTitle' => $docs['title'] ?? ($project?->title ?? '-'),
            'thesisTrack' => $project?->thesis_track ?? 'Jalur Skripsi',
            'submittedAt' => ($reg->submitted_at ?? $reg->created_at)?->format('d M Y · H.i').' WIB',
            'status' => $reg->status,
            'verificationNote' => $reg->verification_note ?? '',
            'documents' => $this->normalizePlottingDocuments($docs),
            'supervisors' => array_values(array_filter([
                $project?->supervisor1?->name,
                $project?->supervisor2?->name,
            ])),
            'supervisorSkNumber' => $project?->supervisor_sk_number,
            'examiners' => $reg->examiners
                ->sortBy('examiner_order')
                ->map(fn (SidangExaminer $ex): ?string => $ex->examiner?->name)
                ->filter()
                ->values()
                ->all(),
            'hasEvaluations' => $reg->examiners->contains(fn (SidangExaminer $ex): bool => $ex->locked_at !== null),
            'scheduleId' => $reg->schedule ? (string) $reg->schedule->id : null,
        ];
    }

    /**
     * @param array<string, mixed> $docs
     * @return array<int, array{label: string, info: string}>
     */
    private function normalizePlottingDocuments(array $docs): array
    {
        if (array_is_list($docs)) {
            return array_values(array_map(fn (mixed $doc): array => [
                'label' => is_array($doc) ? (string) ($doc['label'] ?? 'Dokumen') : 'Dokumen',
                'info' => is_array($doc)
                    ? (string) ($doc['info'] ?? trim(($doc['file_name'] ?? '-').(! empty($doc['verified']) ? ' · Terverifikasi' : '')))
                    : '-',
            ], $docs));
        }

        $mappings = [
            ['proposalFileName', 'proposalFileSize', 'Proposal Skripsi (PDF)'],
            ['draftFileName', 'draftFileSize', 'Draft Naskah Skripsi (PDF)'],
            ['turnitinFileName', 'turnitinFileSize', 'Laporan Turnitin (PDF)'],
            ['siasFileName', 'siasFileSize', 'Bukti Daftar SIAS'],
            ['guidanceCardFileName', 'guidanceCardFileSize', 'Kartu Bimbingan'],
            ['transcriptFileName', 'transcriptFileSize', 'Transkrip Nilai SIAK'],
            ['ptesolFileName', 'ptesolFileSize', 'Sertifikat TOEFL / PTESOL'],
            ['competencyFileName', 'competencyFileSize', 'Sertifikat Kompetensi'],
        ];

        $normalized = [];
        foreach ($mappings as [$nameKey, $sizeKey, $label]) {
            if (! empty($docs[$nameKey])) {
                $size = $docs[$sizeKey] ?? '';
                $normalized[] = [
                    'label' => $label,
                    'info' => trim($docs[$nameKey].($size !== '' ? " · {$size}" : '')),
                ];
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $docs
     * @return array<int, array{label: string, status: string}>
     */
    private function normalizeYudisiumDocuments(array $docs): array
    {
        if (array_is_list($docs)) {
            return array_values(array_map(fn (mixed $doc): array => [
                'label' => is_array($doc) ? (string) ($doc['label'] ?? 'Dokumen') : 'Dokumen',
                'status' => is_array($doc)
                    ? (string) ($doc['status'] ?? (! empty($doc['verified']) ? 'Terverifikasi' : 'Tersedia'))
                    : 'Tersedia',
            ], $docs));
        }

        $mappings = [
            'finalThesisFileName' => 'Naskah Skripsi Final (PDF)',
            'repositoryReceiptFileName' => 'Bukti Unggah Repositori UPI',
            'libraryClearanceFileName' => 'Surat Bebas Pustaka',
            'diplomaBirthCertFileName' => 'Ijazah / Akta Kelahiran',
            'graduationPhotoFileName' => 'Pasfoto Wisuda Formal',
            'financeClearanceFileName' => 'Bukti Bebas Tunggakan Keuangan',
            'ptesolScreenshotFileName' => 'Screenshot Skor PTESOL / TOEFL',
        ];

        $normalized = [];
        foreach ($mappings as $key => $label) {
            if (! empty($docs[$key])) {
                $normalized[] = [
                    'label' => $label,
                    'status' => 'Tersedia',
                ];
            }
        }

        return $normalized;
    }

    /**
     * @param array<int, array<string, mixed>> $schedules
     * @param array<int, string> $targetExaminers
     */
    private function assertNoScheduleConflict(
        array $schedules,
        array $targetExaminers,
        string $dateLabel,
        string $timeSlot,
        string $roomName
    ): void {
        foreach ($schedules as $existing) {
            if ($existing['dateLabel'] === $dateLabel && $existing['timeSlot'] === $timeSlot) {
                if ($existing['roomName'] === $roomName) {
                    throw ValidationException::withMessages([
                        'room_name' => "Ruang {$roomName} sudah terpakai oleh {$existing['studentName']} pada {$dateLabel} ({$timeSlot}).",
                    ]);
                }

                $examinerConflicts = array_values(array_intersect($targetExaminers, $existing['examiners'] ?? []));
                if ($examinerConflicts !== []) {
                    $conflictList = implode(', ', $examinerConflicts);
                    throw ValidationException::withMessages([
                        'schedule' => "Bentrok jadwal penguji: {$conflictList} sudah dijadwalkan menguji {$existing['studentName']} di {$existing['roomName']} pada jam yang sama.",
                    ]);
                }
            }
        }
    }

    private function stageLabel(string $stage): string
    {
        return match ($stage) {
            'sempro' => 'Seminar Proposal',
            'kelayakan' => 'Sidang Kelayakan',
            'sidang-akhir' => 'Sidang Akhir',
            default => $stage,
        };
    }

    private function durationLabel(string $stage): string
    {
        return match ($stage) {
            'sidang-akhir' => '60 Menit',
            'kelayakan' => '90 Menit',
            default => 'Asinkron',
        };
    }

    private function parseDateOrFallback(string $raw): string
    {
        $cleaned = preg_replace('/^[A-Za-z]+,\s*/', '', trim($raw)) ?? trim($raw);
        $replacements = [
            'Januari' => 'Jan', 'Februari' => 'Feb', 'Maret' => 'Mar', 'Mei' => 'May',
            'Juni' => 'Jun', 'Juli' => 'Jul', 'Agustus' => 'Aug', 'Agu' => 'Aug',
            'September' => 'Sep', 'Oktober' => 'Oct', 'Okt' => 'Oct',
            'Nopember' => 'Nov', 'Desember' => 'Dec', 'Des' => 'Dec',
        ];
        $normalized = strtr($cleaned, $replacements);

        try {
            return Carbon::parse($normalized)->toDateString();
        } catch (Throwable) {
            return now()->toDateString();
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getManagedStudents(Request $request): array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            $baseline = [
                [
                    'nim' => '2201234',
                    'name' => 'Rizky Ramadhan',
                    'email' => 'rizky.ramadhan@upi.edu',
                    'angkatan' => 2022,
                    'title' => 'Sistem Deteksi Anomali Lalu Lintas Jaringan Kampus',
                    'supervisor1' => 'Dr. Hendra Wijaya, M.T.',
                    'supervisor2' => 'Rina Fitriyani, M.Kom.',
                    'supervisorSkNumber' => 'SK/410/UN40.C7/2025',
                    'fastTrackStage' => 'sidang-akhir',
                    'fastTrackNote' => 'Angkatan 2022 — Sempro dan Kelayakan lulus sebelum peluncuran sistem.',
                    'registeredStages' => [],
                    'archives' => [
                        [
                            'stage' => 'sempro',
                            'stageLabel' => 'Seminar Proposal',
                            'uploaded' => false,
                            'fileName' => null,
                            'fileSizeLabel' => null,
                            'uploadedAt' => null,
                            'note' => null,
                            'downloadUrl' => null,
                        ],
                        [
                            'stage' => 'kelayakan',
                            'stageLabel' => 'Sidang Kelayakan',
                            'uploaded' => false,
                            'fileName' => null,
                            'fileSizeLabel' => null,
                            'uploadedAt' => null,
                            'note' => null,
                            'downloadUrl' => null,
                        ],
                    ],
                ],
                [
                    'nim' => '2300010',
                    'name' => 'Bagas Aditya Pratama',
                    'email' => 'bagas.aditya@upi.edu',
                    'angkatan' => 2023,
                    'title' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis',
                    'supervisor1' => 'Yulia Retnowati, S.Pd., M.T.',
                    'supervisor2' => 'Rina Fitriyani, M.Kom.',
                    'supervisorSkNumber' => 'SK/442/UN40.C7/2025',
                    'fastTrackStage' => null,
                    'fastTrackNote' => '',
                    'registeredStages' => ['sempro'],
                    'archives' => [],
                ],
            ];

            $overrides = $request->session()->get('kaprodi_managed_students', []);

            return collect($baseline)
                ->keyBy('nim')
                ->merge(is_array($overrides) ? $overrides : [])
                ->values()
                ->all();
        }

        $students = User::query()
            ->where('role', 'mahasiswa')
            ->orderBy('angkatan')
            ->orderBy('nim')
            ->get();

        $projects = ThesisProject::query()
            ->with(['supervisor1', 'supervisor2', 'sidangRegistrations', 'yudisiumApplication'])
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $stageLabels = [
            'sempro' => 'Seminar Proposal',
            'kelayakan' => 'Sidang Kelayakan',
            'sidang-akhir' => 'Sidang Akhir',
        ];

        return $students->map(function (User $student) use ($projects, $stageLabels): array {
            /** @var ThesisProject|null $project */
            $project = $projects->get($student->id);
            $nim = $student->nim ?? '-';
            $fastTrackStage = $project?->fast_track_stage;
            $fastTrackRank = ThesisProject::stageRank($fastTrackStage);
            $rawArchives = is_array($project?->legacy_archives) ? $project->legacy_archives : [];

            $registeredStages = $project
                ? $project->sidangRegistrations->pluck('stage')->values()->all()
                : [];
            if ($project?->yudisiumApplication !== null) {
                $registeredStages[] = 'yudisium';
            }

            $archives = [];
            foreach ($stageLabels as $stageKey => $stageLabel) {
                if ($fastTrackRank > ThesisProject::stageRank($stageKey) && ! in_array($stageKey, $registeredStages, true)) {
                    $fileData = $rawArchives[$stageKey] ?? null;
                    $isUploaded = is_array($fileData) && ! empty($fileData['storedPath']);

                    $archives[] = [
                        'stage' => $stageKey,
                        'stageLabel' => $stageLabel,
                        'uploaded' => $isUploaded,
                        'fileName' => $isUploaded ? (string) ($fileData['fileName'] ?? 'arsip.pdf') : null,
                        'fileSizeLabel' => $isUploaded ? (string) ($fileData['fileSizeLabel'] ?? '-') : null,
                        'uploadedAt' => $isUploaded ? (string) ($fileData['uploadedAt'] ?? '-') : null,
                        'note' => $isUploaded ? ($fileData['note'] ?? null) : null,
                        'downloadUrl' => $isUploaded ? "/kaprodi/mahasiswa/{$nim}/arsip/{$stageKey}" : null,
                    ];
                }
            }

            return [
                'nim' => $nim,
                'name' => $student->name,
                'email' => $student->email,
                'angkatan' => $student->angkatan,
                'title' => $project?->title ?? '',
                'supervisor1' => $project?->supervisor1?->name ?? '',
                'supervisor2' => $project?->supervisor2?->name ?? '',
                'supervisorSkNumber' => $project?->supervisor_sk_number ?? '',
                'fastTrackStage' => $fastTrackStage,
                'fastTrackNote' => $project?->fast_track_note ?? '',
                'registeredStages' => $registeredStages,
                'archives' => $archives,
            ];
        })->values()->all();
    }

    /**
     * @param array{
     *     fast_track_stage: ?string,
     *     fast_track_note: ?string,
     *     title: ?string,
     *     supervisor_1: ?string,
     *     supervisor_2: ?string,
     *     supervisor_sk_number: ?string
     * } $payload
     */
    public function updateStudentPlacement(Request $request, string $nim, array $payload): string
    {
        $fastTrackStage = isset($payload['fast_track_stage']) && $payload['fast_track_stage'] !== ''
            ? $payload['fast_track_stage']
            : null;
        $fastTrackNote = isset($payload['fast_track_note']) && trim($payload['fast_track_note']) !== ''
            ? trim($payload['fast_track_note'])
            : null;
        $title = isset($payload['title']) && trim($payload['title']) !== ''
            ? trim($payload['title'])
            : null;
        $supervisor1Name = isset($payload['supervisor_1']) && trim($payload['supervisor_1']) !== ''
            ? trim($payload['supervisor_1'])
            : null;
        $supervisor2Name = isset($payload['supervisor_2']) && trim($payload['supervisor_2']) !== ''
            ? trim($payload['supervisor_2'])
            : null;
        $skNumber = isset($payload['supervisor_sk_number']) && trim($payload['supervisor_sk_number']) !== ''
            ? trim($payload['supervisor_sk_number'])
            : null;

        if (! $this->isPersistedKaprodi($request->user())) {
            $students = collect($this->getManagedStudents($request))->keyBy('nim');
            if (! $students->has($nim)) {
                abort(404);
            }

            $record = $students->get($nim);
            $record['fastTrackStage'] = $fastTrackStage;
            $record['fastTrackNote'] = $fastTrackNote ?? '';
            if ($title !== null) {
                $record['title'] = $title;
            }
            $record['supervisor1'] = $supervisor1Name ?? '';
            $record['supervisor2'] = $supervisor2Name ?? '';
            $record['supervisorSkNumber'] = $skNumber ?? '';

            $stageLabels = [
                'sempro' => 'Seminar Proposal',
                'kelayakan' => 'Sidang Kelayakan',
                'sidang-akhir' => 'Sidang Akhir',
            ];
            $rank = ThesisProject::stageRank($fastTrackStage);
            $archives = [];
            foreach ($stageLabels as $stageKey => $stageLabel) {
                if ($rank > ThesisProject::stageRank($stageKey) && ! in_array($stageKey, $record['registeredStages'] ?? [], true)) {
                    $existing = collect($record['archives'] ?? [])->firstWhere('stage', $stageKey);
                    $archives[] = $existing ?? [
                        'stage' => $stageKey,
                        'stageLabel' => $stageLabel,
                        'uploaded' => false,
                        'fileName' => null,
                        'fileSizeLabel' => null,
                        'uploadedAt' => null,
                        'note' => null,
                        'downloadUrl' => null,
                    ];
                }
            }
            $record['archives'] = $archives;

            $overrides = $request->session()->get('kaprodi_managed_students', []);
            $overrides[$nim] = $record;
            $request->session()->put('kaprodi_managed_students', $overrides);

            return (string) $record['name'];
        }

        $student = User::query()
            ->where('role', 'mahasiswa')
            ->where('nim', $nim)
            ->firstOrFail();

        $sup1 = null;
        if ($supervisor1Name !== null) {
            $sup1 = User::query()
                ->whereIn('role', ['dosen', 'kaprodi'])
                ->where('name', $supervisor1Name)
                ->first();
            if ($sup1 === null) {
                throw ValidationException::withMessages([
                    'supervisor_1' => "Data dosen {$supervisor1Name} tidak ditemukan di database.",
                ]);
            }
        }

        $sup2 = null;
        if ($supervisor2Name !== null) {
            $sup2 = User::query()
                ->whereIn('role', ['dosen', 'kaprodi'])
                ->where('name', $supervisor2Name)
                ->first();
            if ($sup2 === null) {
                throw ValidationException::withMessages([
                    'supervisor_2' => "Data dosen {$supervisor2Name} tidak ditemukan di database.",
                ]);
            }
        }

        $project = ThesisProject::query()->firstOrNew(['student_id' => $student->id]);
        if ($title !== null) {
            $project->title = $title;
        } elseif (! $project->exists && empty($project->title)) {
            $project->title = 'Rancangan Judul Tugas Akhir';
        }

        if (! $project->exists && empty($project->research_field)) {
            $project->research_field = 'Rekayasa Perangkat Lunak & Web';
        }

        $project->supervisor_1_id = $sup1?->id;
        $project->supervisor_2_id = $sup2?->id;
        $project->supervisor_sk_number = $skNumber;
        $project->fast_track_stage = $fastTrackStage;
        $project->fast_track_note = $fastTrackNote;
        if ($fastTrackStage !== null) {
            $project->current_stage = $fastTrackStage;
        } elseif (! $project->exists && empty($project->current_stage)) {
            $project->current_stage = 'resume';
        }

        $project->save();

        return $student->name;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findStudentLegacyArchive(Request $request, string $nim, string $stage): ?array
    {
        if (! $this->isPersistedKaprodi($request->user())) {
            return null;
        }

        $student = User::query()
            ->where('role', 'mahasiswa')
            ->where('nim', $nim)
            ->first();
        if ($student === null) {
            return null;
        }

        $project = ThesisProject::query()->where('student_id', $student->id)->first();
        $archives = is_array($project?->legacy_archives) ? $project->legacy_archives : [];
        $fileData = $archives[$stage] ?? null;

        return is_array($fileData) ? $fileData : null;
    }
}
