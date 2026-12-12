<?php

namespace App\Services;

use App\Models\OfficialLetter;
use App\Models\OfficialLetterItem;
use App\Models\SidangExaminer;
use App\Models\SidangRegistration;
use App\Models\SidangSchedule;
use App\Models\ThesisProject;
use App\Models\User;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfficialLetterRepository
{
    private const SESSION_STATE_KEY = 'staff_official_letters_state';

    public const LETTER_TYPES = [
        OfficialLetter::TYPE_SK_PEMBIMBING => 'SK Pembimbing Skripsi',
        OfficialLetter::TYPE_ST_SEMPRO => 'Surat Tugas Penguji Sempro',
        OfficialLetter::TYPE_ST_KELAYAKAN => 'Surat Tugas Penguji Sidang Kelayakan',
        OfficialLetter::TYPE_ST_SIDANG_AKHIR => 'Surat Tugas Penguji Sidang Akhir',
    ];

    public function isPersistedUser(?User $user): bool
    {
        return $user !== null && $user->exists;
    }

    /**
     * @return array{name: string, nip: string, roleLabel: string, initials: string}
     */
    public function resolveStaffSummary(?User $user = null): array
    {
        $name = trim((string) ($user?->name ?? ''));
        if ($name === '') {
            $name = 'Staf Administrasi Prodi RPL';
        }

        $nip = trim((string) ($user?->nip ?? ''));
        if ($nip === '') {
            $nip = '199104122020121004';
        }

        $parts = array_values(array_filter(preg_split('/\s+/', preg_replace('/[.,].*$/', '', $name) ?: $name) ?: []));
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return [
            'name' => $name,
            'nip' => $nip,
            'roleLabel' => 'Staff Kaprodi RPL',
            'initials' => $initials !== '' ? $initials : 'SK',
        ];
    }

    /**
     * @return array{
     *     pendingCandidates: int,
     *     draftCount: int,
     *     awaitingKaprodiCount: int,
     *     publishedCount: int,
     *     queueByType: array<int, array{letterType: string, label: string, count: int}>,
     *     recentLetters: array<int, array<string, mixed>>
     * }
     */
    public function getDashboardSummary(Request $request): array
    {
        $candidates = $this->getEligibleCandidates($request);
        $letters = $this->getLetters($request);

        $queueByType = [];
        $pendingTotal = 0;
        foreach (self::LETTER_TYPES as $type => $label) {
            $count = count($candidates[$type] ?? []);
            $pendingTotal += $count;
            $queueByType[] = [
                'letterType' => $type,
                'label' => $label,
                'count' => $count,
            ];
        }

        return [
            'pendingCandidates' => $pendingTotal,
            'draftCount' => collect($letters)->where('status', 'draft_generated')->count(),
            'awaitingKaprodiCount' => collect($letters)->where('status', 'awaiting_kaprodi')->count(),
            'publishedCount' => collect($letters)->where('status', 'published')->count(),
            'queueByType' => $queueByType,
            'recentLetters' => array_slice($letters, 0, 5),
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getEligibleCandidates(Request $request): array
    {
        if (! $this->isPersistedUser($request->user())) {
            $state = $this->getDemoState($request);
            $usedByType = [];
            foreach ($state['letters'] as $letter) {
                $t = (string) ($letter['letterType'] ?? '');
                foreach ($letter['items'] ?? [] as $item) {
                    $usedByType[$t][(string) ($item['candidateId'] ?? '')] = true;
                }
            }

            $filtered = [];
            foreach (array_keys(self::LETTER_TYPES) as $type) {
                $filtered[$type] = array_values(array_filter(
                    $state['candidates'][$type] ?? [],
                    fn (array $cand): bool => ! isset($usedByType[$type][(string) $cand['candidateId']])
                ));
            }

            return $filtered;
        }

        $usedProjectIdsForSk = OfficialLetterItem::query()
            ->whereHas('officialLetter', fn ($q) => $q->where('letter_type', OfficialLetter::TYPE_SK_PEMBIMBING))
            ->pluck('thesis_project_id')
            ->all();

        $skCandidates = ThesisProject::query()
            ->with(['student', 'supervisor1', 'supervisor2'])
            ->whereNotNull('supervisor_1_id')
            ->whereNotNull('supervisor_2_id')
            ->when($usedProjectIdsForSk !== [], fn ($q) => $q->whereNotIn('id', $usedProjectIdsForSk))
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (ThesisProject $project): array {
                return [
                    'candidateId' => 'proj-'.$project->id,
                    'thesisProjectId' => $project->id,
                    'sidangRegistrationId' => null,
                    'nim' => $project->student?->nim ?? '-',
                    'studentName' => $project->student?->name ?? 'Mahasiswa RPL',
                    'title' => $project->title ?: '-',
                    'lecturers' => array_values(array_filter([
                        $project->supervisor1 ? 'P1: '.$project->supervisor1->name : null,
                        $project->supervisor2 ? 'P2: '.$project->supervisor2->name : null,
                    ])),
                    'supervisor1' => $project->supervisor1?->name ?? '-',
                    'supervisor2' => $project->supervisor2?->name ?? '-',
                    'examiners' => [],
                    'scheduleLabel' => $project->supervisor_sk_number
                        ? 'SK: '.$project->supervisor_sk_number
                        : 'Pembimbing ditetapkan Kaprodi',
                ];
            })
            ->values()
            ->all();

        $stageMap = [
            OfficialLetter::TYPE_ST_SEMPRO => 'sempro',
            OfficialLetter::TYPE_ST_KELAYAKAN => 'kelayakan',
            OfficialLetter::TYPE_ST_SIDANG_AKHIR => 'sidang-akhir',
        ];

        $result = [
            OfficialLetter::TYPE_SK_PEMBIMBING => $skCandidates,
        ];

        foreach ($stageMap as $letterType => $stage) {
            $usedRegIds = OfficialLetterItem::query()
                ->whereNotNull('sidang_registration_id')
                ->whereHas('officialLetter', fn ($q) => $q->where('letter_type', $letterType))
                ->pluck('sidang_registration_id')
                ->all();

            $result[$letterType] = SidangRegistration::query()
                ->with(['thesisProject.student', 'examiners.examiner', 'schedule'])
                ->where('stage', $stage)
                ->has('examiners')
                ->when($usedRegIds !== [], fn ($q) => $q->whereNotIn('id', $usedRegIds))
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (SidangRegistration $reg): array {
                    $project = $reg->thesisProject;
                    $docs = is_array($reg->documents) ? $reg->documents : [];
                    $examiners = $reg->examiners
                        ->sortBy('examiner_order')
                        ->map(fn (SidangExaminer $ex): string => $ex->examiner?->name ?? 'Penguji '.$ex->examiner_order)
                        ->values()
                        ->all();
                    $scheduleLabel = $reg->schedule
                        ? "{$reg->schedule->date_label} · {$reg->schedule->time_slot} ({$reg->schedule->room_name})"
                        : 'Menunggu jadwal sidang';

                    return [
                        'candidateId' => 'reg-'.$reg->id,
                        'thesisProjectId' => $project?->id,
                        'sidangRegistrationId' => $reg->id,
                        'nim' => $project?->student?->nim ?? '-',
                        'studentName' => $project?->student?->name ?? 'Mahasiswa RPL',
                        'title' => ! empty($docs['title']) ? (string) $docs['title'] : ($project?->title ?? '-'),
                        'lecturers' => array_map(
                            static fn (string $name, int $idx): string => 'Penguji '.($idx + 1).': '.$name,
                            $examiners,
                            array_keys($examiners)
                        ),
                        'supervisor1' => '-',
                        'supervisor2' => '-',
                        'examiners' => $examiners,
                        'scheduleLabel' => $scheduleLabel,
                    ];
                })
                ->values()
                ->all();
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLetters(Request $request, ?string $typeFilter = null): array
    {
        if (! $this->isPersistedUser($request->user())) {
            $letters = $this->getDemoState($request)['letters'];
            if ($typeFilter !== null && $typeFilter !== '' && $typeFilter !== 'all') {
                $letters = array_values(array_filter(
                    $letters,
                    fn (array $l): bool => ($l['letterType'] ?? '') === $typeFilter
                ));
            }

            return $letters;
        }

        return OfficialLetter::query()
            ->with([
                'items.thesisProject.student',
                'items.thesisProject.supervisor1',
                'items.thesisProject.supervisor2',
                'items.sidangRegistration.examiners.examiner',
                'items.sidangRegistration.schedule',
                'creator',
                'publisher',
            ])
            ->when($typeFilter !== null && $typeFilter !== '' && $typeFilter !== 'all', fn ($q) => $q->where('letter_type', $typeFilter))
            ->orderByDesc('id')
            ->get()
            ->map(fn (OfficialLetter $letter): array => $this->mapPersistedLetter($letter))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function createBatchLetter(Request $request, array $validated): array
    {
        $letterType = (string) $validated['letter_type'];
        $candidateIds = array_values(array_unique(array_map('strval', $validated['candidate_ids'] ?? [])));

        $eligible = collect($this->getEligibleCandidates($request)[$letterType] ?? [])->keyBy('candidateId');
        $selected = [];
        foreach ($candidateIds as $cid) {
            if ($eligible->has($cid)) {
                $selected[] = $eligible->get($cid);
            }
        }

        if ($selected === []) {
            throw ValidationException::withMessages([
                'candidate_ids' => 'Pilih minimal satu mahasiswa yang valid untuk dimasukkan ke dalam surat.',
            ]);
        }

        if (! $this->isPersistedUser($request->user())) {
            $state = $this->getDemoState($request);
            $nextId = 'ltr-'.(count($state['letters']) + 1);
            $record = [
                'id' => $nextId,
                'letterType' => $letterType,
                'letterTypeLabel' => self::LETTER_TYPES[$letterType] ?? $letterType,
                'letterNumber' => trim((string) $validated['letter_number']),
                'periodLabel' => trim((string) $validated['period_label']),
                'eventDateLabel' => trim((string) ($validated['event_date_label'] ?? '')) ?: '-',
                'status' => 'draft_generated',
                'statusLabel' => 'Draft Siap Cetak',
                'studentCount' => count($selected),
                'items' => $selected,
                'signedFilePath' => null,
                'signedFileName' => null,
                'signedFileSize' => null,
                'createdByName' => $this->resolveStaffSummary($request->user())['name'],
                'uploadedAt' => null,
                'publishedAt' => null,
                'draftDownloadUrl' => "/staff/surat/{$nextId}/draft",
                'scanViewUrl' => null,
                'scanDownloadUrl' => null,
            ];
            array_unshift($state['letters'], $record);
            $this->saveDemoState($request, $state);

            return $record;
        }

        $letter = DB::transaction(function () use ($request, $validated, $letterType, $selected): OfficialLetter {
            $letter = OfficialLetter::create([
                'letter_type' => $letterType,
                'letter_number' => trim((string) $validated['letter_number']),
                'period_label' => trim((string) $validated['period_label']),
                'event_date_label' => trim((string) ($validated['event_date_label'] ?? '')) ?: null,
                'status' => 'draft_generated',
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($selected as $cand) {
                if (empty($cand['thesisProjectId'])) {
                    continue;
                }
                OfficialLetterItem::create([
                    'official_letter_id' => $letter->id,
                    'thesis_project_id' => (int) $cand['thesisProjectId'],
                    'sidang_registration_id' => ! empty($cand['sidangRegistrationId'])
                        ? (int) $cand['sidangRegistrationId']
                        : null,
                ]);
            }

            return $letter;
        });

        $letter->load([
            'items.thesisProject.student',
            'items.thesisProject.supervisor1',
            'items.thesisProject.supervisor2',
            'items.sidangRegistration.examiners.examiner',
            'items.sidangRegistration.schedule',
            'creator',
            'publisher',
        ]);

        return $this->mapPersistedLetter($letter);
    }

    /**
     * @return array{binary: string, filename: string}
     */
    public function buildDraftDocx(Request $request, string $letterId, OfficialDocumentGenerator $generator): array
    {
        $letter = $this->findLetterRecord($request, $letterId);
        if ($letter === null) {
            abort(404);
        }

        $letterType = (string) $letter['letterType'];
        $letterNumber = (string) $letter['letterNumber'];
        $periodLabel = (string) $letter['periodLabel'];
        $eventDateLabel = (string) ($letter['eventDateLabel'] ?? '-');
        $items = $letter['items'] ?? [];

        $issueDateLabel = $this->formatIndonesianDate();

        if ($letterType === OfficialLetter::TYPE_SK_PEMBIMBING) {
            $binary = $generator->buildSkPembimbingBatch([
                'letterNumber' => $letterNumber,
                'periodLabel' => $periodLabel,
                'issueDateLabel' => $issueDateLabel,
                'rows' => array_map(static fn (array $item): array => [
                    'nim' => (string) ($item['nim'] ?? '-'),
                    'studentName' => (string) ($item['studentName'] ?? '-'),
                    'title' => (string) ($item['title'] ?? '-'),
                    'supervisor1' => (string) ($item['supervisor1'] ?? '-'),
                    'supervisor2' => (string) ($item['supervisor2'] ?? '-'),
                ], $items),
            ]);

            return [
                'binary' => $binary,
                'filename' => FilenameSanitizer::sanitize("Draft_SK_Pembimbing_{$periodLabel}.docx", 'Draft_SK_Pembimbing.docx'),
            ];
        }

        $stageLabel = match ($letterType) {
            OfficialLetter::TYPE_ST_SEMPRO => 'Seminar Proposal',
            OfficialLetter::TYPE_ST_KELAYAKAN => 'Sidang Kelayakan',
            default => 'Sidang Akhir',
        };

        $binary = $generator->buildSuratTugasPengujiBatch([
            'letterType' => $letterType,
            'letterNumber' => $letterNumber,
            'stageLabel' => $stageLabel,
            'periodLabel' => $periodLabel,
            'eventDateLabel' => $eventDateLabel,
            'issueDateLabel' => $issueDateLabel,
            'rows' => array_map(static fn (array $item): array => [
                'nim' => (string) ($item['nim'] ?? '-'),
                'studentName' => (string) ($item['studentName'] ?? '-'),
                'title' => (string) ($item['title'] ?? '-'),
                'examiners' => $item['examiners'] ?? [],
                'scheduleLabel' => (string) ($item['scheduleLabel'] ?? '-'),
            ], $items),
        ]);

        return [
            'binary' => $binary,
            'filename' => FilenameSanitizer::sanitize("Draft_ST_Penguji_{$stageLabel}_{$periodLabel}.docx", 'Draft_Surat_Tugas_Penguji.docx'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function uploadSignedScan(Request $request, string $letterId, UploadedFile $file): array
    {
        $storage = app(UploadStorageService::class);
        $path = $storage->putFileAs(
            'official-letters',
            $file,
            Str::uuid()->toString().'.pdf'
        );
        $sanitizedName = FilenameSanitizer::sanitize($file->getClientOriginalName(), 'Surat_Resmi_TTD.pdf');
        $sizeLabel = $this->formatBytes((int) $file->getSize());

        if (! $this->isPersistedUser($request->user())) {
            $state = $this->getDemoState($request);
            $updated = null;
            foreach ($state['letters'] as &$letter) {
                if ((string) $letter['id'] !== $letterId) {
                    continue;
                }
                $letter['status'] = 'awaiting_kaprodi';
                $letter['statusLabel'] = 'Menunggu Pengesahan Kaprodi';
                $letter['signedFilePath'] = $path;
                $letter['signedFileName'] = $sanitizedName;
                $letter['signedFileSize'] = $sizeLabel;
                $letter['uploadedAt'] = now()->format('d M Y · H.i').' WIB';
                $letter['scanViewUrl'] = "/staff/surat/{$letterId}/scan?inline=1";
                $letter['scanDownloadUrl'] = "/staff/surat/{$letterId}/scan";
                $updated = $letter;
                break;
            }
            unset($letter);

            if ($updated === null) {
                abort(404);
            }

            $this->saveDemoState($request, $state);

            return $updated;
        }

        $letter = OfficialLetter::query()->findOrFail((int) $letterId);
        $letter->forceFill([
            'status' => 'awaiting_kaprodi',
            'signed_file_path' => $path,
            'signed_file_name' => $sanitizedName,
            'signed_file_size' => $sizeLabel,
            'uploaded_at' => now(),
        ])->save();

        $letter->load([
            'items.thesisProject.student',
            'items.thesisProject.supervisor1',
            'items.thesisProject.supervisor2',
            'items.sidangRegistration.examiners.examiner',
            'items.sidangRegistration.schedule',
            'creator',
            'publisher',
        ]);

        return $this->mapPersistedLetter($letter);
    }

    /**
     * @return array<string, mixed>
     */
    public function publishLetter(Request $request, string $letterId): array
    {
        if (! $this->isPersistedUser($request->user())) {
            $state = $this->getDemoState($request);
            $updated = null;
            foreach ($state['letters'] as &$letter) {
                if ((string) $letter['id'] !== $letterId) {
                    continue;
                }
                if (empty($letter['signedFilePath'])) {
                    throw ValidationException::withMessages([
                        'letter' => 'Staff Kaprodi wajib mengunggah 1 file PDF hasil scan TTD basah terlebih dahulu sebelum disahkan.',
                    ]);
                }
                $letter['status'] = 'published';
                $letter['statusLabel'] = 'Terbit & Terdistribusi ke Dosen';
                $letter['publishedAt'] = now()->format('d M Y · H.i').' WIB';
                $updated = $letter;
                break;
            }
            unset($letter);

            if ($updated === null) {
                abort(404);
            }

            $this->saveDemoState($request, $state);

            return $updated;
        }

        $letter = OfficialLetter::query()->with('items')->findOrFail((int) $letterId);
        if (empty($letter->signed_file_path)) {
            throw ValidationException::withMessages([
                'letter' => 'Staff Kaprodi wajib mengunggah 1 file PDF hasil scan TTD basah terlebih dahulu sebelum disahkan.',
            ]);
        }

        DB::transaction(function () use ($request, $letter): void {
            $letter->forceFill([
                'status' => 'published',
                'published_by' => $request->user()?->id,
                'published_at' => now(),
            ])->save();

            if ($letter->letter_type === OfficialLetter::TYPE_SK_PEMBIMBING) {
                $projectIds = $letter->items->pluck('thesis_project_id')->filter()->all();
                if ($projectIds !== []) {
                    ThesisProject::query()
                        ->whereIn('id', $projectIds)
                        ->update(['supervisor_sk_number' => $letter->letter_number]);
                }
            }
        });

        $letter->load([
            'items.thesisProject.student',
            'items.thesisProject.supervisor1',
            'items.thesisProject.supervisor2',
            'items.sidangRegistration.examiners.examiner',
            'items.sidangRegistration.schedule',
            'creator',
            'publisher',
        ]);

        return $this->mapPersistedLetter($letter);
    }

    /**
     * @return array{path: ?string, downloadName: string, fallbackTitle: string, fallbackLines: array<int, string>}|null
     */
    public function resolveScanDownload(Request $request, string $letterId): ?array
    {
        $letter = $this->findLetterRecord($request, $letterId);
        if ($letter === null || empty($letter['signedFileName'])) {
            return null;
        }

        return [
            'path' => is_string($letter['signedFilePath'] ?? null) && $letter['signedFilePath'] !== ''
                ? $letter['signedFilePath']
                : null,
            'downloadName' => (string) $letter['signedFileName'],
            'fallbackTitle' => mb_strtoupper((string) $letter['letterTypeLabel']),
            'fallbackLines' => [
                "Nomor Surat : {$letter['letterNumber']}",
                "Periode : {$letter['periodLabel']}",
                "Status : {$letter['statusLabel']}",
                "Berkas : {$letter['signedFileName']} ({$letter['signedFileSize']})",
            ],
        ];
    }

    /**
     * Kembalikan referensi surat resmi terbit untuk Dosen Pembimbing / Dewan Penguji.
     *
     * @return array{id: string, letterNumber: string, periodLabel: string, publishedAt: string, viewUrl: string, downloadUrl: string}|null
     */
    public function findPublishedLetterForDosen(
        Request $request,
        string $letterType,
        ?int $thesisProjectId,
        ?int $registrationId,
        string $nim = ''
    ): ?array {
        if (! $this->isPersistedUser($request->user())) {
            $letters = $this->getDemoState($request)['letters'];
            foreach ($letters as $letter) {
                if (($letter['letterType'] ?? '') !== $letterType || ($letter['status'] ?? '') !== 'published') {
                    continue;
                }
                foreach ($letter['items'] ?? [] as $item) {
                    if ($nim !== '' && ($item['nim'] ?? '') === $nim) {
                        $id = (string) $letter['id'];

                        return [
                            'id' => $id,
                            'letterNumber' => (string) $letter['letterNumber'],
                            'periodLabel' => (string) $letter['periodLabel'],
                            'publishedAt' => (string) ($letter['publishedAt'] ?? '-'),
                            'viewUrl' => "/dosen/surat/{$id}/unduh?inline=1",
                            'downloadUrl' => "/dosen/surat/{$id}/unduh",
                        ];
                    }
                }
            }

            return null;
        }

        if ($thesisProjectId === null && $registrationId === null) {
            return null;
        }

        $letter = OfficialLetter::query()
            ->where('letter_type', $letterType)
            ->where('status', 'published')
            ->whereHas('items', function ($q) use ($thesisProjectId, $registrationId, $letterType): void {
                if ($letterType !== OfficialLetter::TYPE_SK_PEMBIMBING && $registrationId !== null) {
                    $q->where('sidang_registration_id', $registrationId);
                } elseif ($thesisProjectId !== null) {
                    $q->where('thesis_project_id', $thesisProjectId);
                }
            })
            ->latest('published_at')
            ->latest('id')
            ->first();

        if ($letter === null) {
            return null;
        }

        $id = (string) $letter->id;

        return [
            'id' => $id,
            'letterNumber' => $letter->letter_number,
            'periodLabel' => $letter->period_label,
            'publishedAt' => $letter->published_at?->format('d M Y · H.i').' WIB' ?? '-',
            'viewUrl' => "/dosen/surat/{$id}/unduh?inline=1",
            'downloadUrl' => "/dosen/surat/{$id}/unduh",
        ];
    }

    /**
     * Resolusi unduhan PDF SK / Surat Tugas untuk Dosen dengan validasi kepemilikan ketat (anti-IDOR/BOLA).
     *
     * @return array{path: ?string, downloadName: string, fallbackTitle: string, fallbackLines: array<int, string>}|null
     */
    public function resolveDosenLetterDownload(Request $request, string $letterId): ?array
    {
        $user = $request->user();
        if ($user === null) {
            return null;
        }

        if (! $this->isPersistedUser($user)) {
            $letter = $this->findLetterRecord($request, $letterId);
            if ($letter === null || ($letter['status'] ?? '') !== 'published') {
                return null;
            }

            $lecturerName = mb_strtolower(trim((string) $user->name));
            $authorized = false;
            foreach ($letter['items'] ?? [] as $item) {
                if ($letter['letterType'] === OfficialLetter::TYPE_SK_PEMBIMBING) {
                    $sups = mb_strtolower(trim((string) ($item['supervisor1'] ?? '')).' '.trim((string) ($item['supervisor2'] ?? '')));
                    if ($lecturerName !== '' && str_contains($sups, $lecturerName)) {
                        $authorized = true;
                        break;
                    }
                } else {
                    foreach ($item['examiners'] ?? [] as $exName) {
                        if ($lecturerName !== '' && mb_strtolower(trim((string) $exName)) === $lecturerName) {
                            $authorized = true;
                            break 2;
                        }
                    }
                }
            }

            if (! $authorized) {
                return null;
            }

            return $this->resolveScanDownload($request, $letterId);
        }

        $letter = OfficialLetter::query()
            ->with(['items.thesisProject', 'items.sidangRegistration.examiners'])
            ->where('status', 'published')
            ->find((int) $letterId);

        if ($letter === null || empty($letter->signed_file_path)) {
            return null;
        }

        $userId = (int) $user->id;
        $isParticipant = $letter->items->contains(function (OfficialLetterItem $item) use ($letter, $userId): bool {
            if ($letter->letter_type === OfficialLetter::TYPE_SK_PEMBIMBING) {
                $proj = $item->thesisProject;

                return $proj !== null
                    && ((int) $proj->supervisor_1_id === $userId || (int) $proj->supervisor_2_id === $userId);
            }

            $examiners = $item->sidangRegistration?->examiners;

            return $examiners !== null && $examiners->contains(
                fn (SidangExaminer $ex): bool => (int) $ex->examiner_id === $userId
            );
        });

        if (! $isParticipant) {
            return null;
        }

        return [
            'path' => $letter->signed_file_path,
            'downloadName' => $letter->signed_file_name ?: 'Surat_Resmi_'.$letter->id.'.pdf',
            'fallbackTitle' => self::LETTER_TYPES[$letter->letter_type] ?? 'Surat Resmi Prodi',
            'fallbackLines' => ["Nomor Surat : {$letter->letter_number}"],
        ];
    }

    /**
     * Data read-only untuk Menu #3 Staff Kaprodi: Arsip Jadwal & Dokumen Prodi.
     *
     * @return array{schedules: array<int, array<string, mixed>>, documents: array<int, array<string, mixed>>}
     */
    public function getArchiveData(Request $request): array
    {
        if (! $this->isPersistedUser($request->user())) {
            $schedules = array_map(fn (array $s): array => [
                'id' => (string) $s['id'],
                'stageLabel' => (string) $s['stageLabel'],
                'studentName' => (string) $s['studentName'],
                'nim' => (string) $s['nim'],
                'dateLabel' => (string) $s['dateLabel'],
                'timeSlot' => (string) $s['timeSlot'],
                'roomName' => (string) $s['roomName'],
                'isPublished' => (bool) ($s['published'] ?? false),
            ], KaprodiWorkspaceState::getSchedules($request));

            $documents = [
                [
                    'nim' => '2300010',
                    'studentName' => 'Bagas Pratama Putra',
                    'thesisTitle' => 'Optimasi Inferensi Model NLP pada Edge Device Menggunakan ONNX Runtime',
                    'currentStage' => 'Sidang Akhir',
                    'supervisorSkNumber' => 'SK/088/UN40.C1/2025',
                    'kartuBimbinganUrl' => '/staff/arsip/2300010/dokumen/kartu-bimbingan',
                    'formRevisiKelayakanUrl' => '/staff/arsip/2300010/dokumen/form-revisi-kelayakan',
                    'formRevisiAkhirUrl' => '/staff/arsip/2300010/dokumen/form-revisi-sidang-akhir',
                ],
                [
                    'nim' => '2300012',
                    'studentName' => 'Clarissa Putri',
                    'thesisTitle' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir Prodi RPL',
                    'currentStage' => 'Sidang Kelayakan',
                    'supervisorSkNumber' => 'SK/091/UN40.C1/2025',
                    'kartuBimbinganUrl' => '/staff/arsip/2300012/dokumen/kartu-bimbingan',
                    'formRevisiKelayakanUrl' => '/staff/arsip/2300012/dokumen/form-revisi-kelayakan',
                    'formRevisiAkhirUrl' => '/staff/arsip/2300012/dokumen/form-revisi-sidang-akhir',
                ],
            ];

            return [
                'schedules' => $schedules,
                'documents' => $documents,
            ];
        }

        $schedules = SidangSchedule::query()
            ->with(['sidangRegistration.thesisProject.student'])
            ->orderByDesc('sidang_date')
            ->get()
            ->map(function (SidangSchedule $sched): array {
                $reg = $sched->sidangRegistration;
                $student = $reg?->thesisProject?->student;
                $stageLabel = match ($reg?->stage) {
                    'sempro' => 'Seminar Proposal',
                    'kelayakan' => 'Sidang Kelayakan',
                    'sidang-akhir' => 'Sidang Akhir',
                    default => (string) ($reg?->stage ?? '-'),
                };

                return [
                    'id' => (string) $sched->id,
                    'stageLabel' => $stageLabel,
                    'studentName' => $student?->name ?? 'Mahasiswa RPL',
                    'nim' => $student?->nim ?? '-',
                    'dateLabel' => $sched->date_label,
                    'timeSlot' => $sched->time_slot,
                    'roomName' => $sched->room_name,
                    'isPublished' => (bool) $sched->is_published,
                ];
            })
            ->values()
            ->all();

        $documents = ThesisProject::query()
            ->with(['student', 'sidangRegistrations'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (ThesisProject $project): array {
                $nim = $project->student?->nim ?? '-';
                $hasKelayakan = $project->sidangRegistrations->contains('stage', 'kelayakan');
                $hasAkhir = $project->sidangRegistrations->contains('stage', 'sidang-akhir');

                return [
                    'nim' => $nim,
                    'studentName' => $project->student?->name ?? 'Mahasiswa RPL',
                    'thesisTitle' => $project->title ?: '-',
                    'currentStage' => ucfirst((string) $project->current_stage),
                    'supervisorSkNumber' => $project->supervisor_sk_number ?: 'Belum terbit',
                    'kartuBimbinganUrl' => "/staff/arsip/{$nim}/dokumen/kartu-bimbingan",
                    'formRevisiKelayakanUrl' => $hasKelayakan ? "/staff/arsip/{$nim}/dokumen/form-revisi-kelayakan" : null,
                    'formRevisiAkhirUrl' => $hasAkhir ? "/staff/arsip/{$nim}/dokumen/form-revisi-sidang-akhir" : null,
                ];
            })
            ->values()
            ->all();

        return [
            'schedules' => $schedules,
            'documents' => $documents,
        ];
    }

    /**
     * @return array{binary: string, downloadName: string}|null
     */
    public function resolveArchiveDocument(
        Request $request,
        string $nim,
        string $docType,
        StageDocumentBuilder $builder,
        OfficialDocumentGenerator $generator
    ): ?array {
        $allowed = ['kartu-bimbingan', 'form-revisi-kelayakan', 'form-revisi-sidang-akhir'];
        if (! in_array($docType, $allowed, true)) {
            return null;
        }

        if (! $this->isPersistedUser($request->user())) {
            $binary = match ($docType) {
                'kartu-bimbingan' => $generator->buildKartuBimbingan([
                    'studentName' => 'Mahasiswa RPL ('.$nim.')',
                    'nim' => $nim,
                    'title' => 'Arsip Kartu Bimbingan Tugas Akhir',
                    'supervisor1' => 'Pembimbing 1',
                    'supervisor2' => 'Pembimbing 2',
                    'p1Sessions' => [],
                    'p2Sessions' => [],
                ]),
                'form-revisi-kelayakan' => $generator->buildFormRevisiKelayakan([
                    'studentName' => 'Mahasiswa RPL ('.$nim.')',
                    'nim' => $nim,
                    'title' => 'Arsip Form Catatan Perbaikan Sidang Kelayakan',
                    'defenseDate' => '-',
                    'supervisor1' => '-',
                    'supervisor2' => '-',
                    'statusLabel' => 'Layak dengan perbaikan kecil/minor',
                    'examiners' => [],
                ]),
                default => $generator->buildFormRevisiSidangAkhir([
                    'studentName' => 'Mahasiswa RPL ('.$nim.')',
                    'nim' => $nim,
                    'title' => 'Arsip Form Perbaikan Sidang Akhir',
                    'examiners' => [],
                ]),
            };

            $filename = match ($docType) {
                'kartu-bimbingan' => "Kartu_Bimbingan_{$nim}.docx",
                'form-revisi-kelayakan' => "Form_Catatan_Perbaikan_Sidang_Kelayakan_{$nim}.docx",
                default => "Form_Perbaikan_Sidang_Akhir_{$nim}.docx",
            };

            return [
                'binary' => $binary,
                'downloadName' => FilenameSanitizer::sanitize($filename, 'Arsip_Dokumen.docx'),
            ];
        }

        $project = ThesisProject::query()
            ->whereHas('student', fn ($q) => $q->where('nim', $nim))
            ->first();

        if ($project === null) {
            return null;
        }

        $binary = match ($docType) {
            'kartu-bimbingan' => $builder->buildKartuBimbingan($project),
            'form-revisi-kelayakan' => $builder->buildFormRevisiKelayakan($project),
            default => $builder->buildFormRevisiSidangAkhir($project),
        };

        $filename = match ($docType) {
            'kartu-bimbingan' => "Kartu_Bimbingan_{$nim}.docx",
            'form-revisi-kelayakan' => "Form_Catatan_Perbaikan_Sidang_Kelayakan_{$nim}.docx",
            default => "Form_Perbaikan_Sidang_Akhir_{$nim}.docx",
        };

        return [
            'binary' => $binary,
            'downloadName' => FilenameSanitizer::sanitize($filename, 'Arsip_Dokumen.docx'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLetterRecord(Request $request, string $letterId): ?array
    {
        foreach ($this->getLetters($request) as $letter) {
            if ((string) $letter['id'] === $letterId) {
                return $letter;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPersistedLetter(OfficialLetter $letter): array
    {
        $items = $letter->items->map(function (OfficialLetterItem $item) use ($letter): array {
            $project = $item->thesisProject;
            $reg = $item->sidangRegistration;
            $docs = is_array($reg?->documents) ? $reg->documents : [];

            $examiners = $reg
                ? $reg->examiners
                    ->sortBy('examiner_order')
                    ->map(fn (SidangExaminer $ex): string => $ex->examiner?->name ?? 'Penguji '.$ex->examiner_order)
                    ->values()
                    ->all()
                : [];

            $lecturers = $letter->letter_type === OfficialLetter::TYPE_SK_PEMBIMBING
                ? array_values(array_filter([
                    $project?->supervisor1 ? 'P1: '.$project->supervisor1->name : null,
                    $project?->supervisor2 ? 'P2: '.$project->supervisor2->name : null,
                ]))
                : array_map(
                    static fn (string $name, int $idx): string => 'Penguji '.($idx + 1).': '.$name,
                    $examiners,
                    array_keys($examiners)
                );

            return [
                'candidateId' => $reg ? 'reg-'.$reg->id : 'proj-'.($project?->id ?? 0),
                'nim' => $project?->student?->nim ?? '-',
                'studentName' => $project?->student?->name ?? 'Mahasiswa RPL',
                'title' => ! empty($docs['title']) ? (string) $docs['title'] : ($project?->title ?? '-'),
                'supervisor1' => $project?->supervisor1?->name ?? '-',
                'supervisor2' => $project?->supervisor2?->name ?? '-',
                'examiners' => $examiners,
                'lecturers' => $lecturers,
                'scheduleLabel' => $reg?->schedule
                    ? "{$reg->schedule->date_label} · {$reg->schedule->time_slot} ({$reg->schedule->room_name})"
                    : '-',
            ];
        })->values()->all();

        $id = (string) $letter->id;
        $statusLabel = match ($letter->status) {
            'awaiting_kaprodi' => 'Menunggu Pengesahan Kaprodi',
            'published' => 'Terbit & Terdistribusi ke Dosen',
            default => 'Draft Siap Cetak',
        };

        return [
            'id' => $id,
            'letterType' => $letter->letter_type,
            'letterTypeLabel' => self::LETTER_TYPES[$letter->letter_type] ?? $letter->letter_type,
            'letterNumber' => $letter->letter_number,
            'periodLabel' => $letter->period_label,
            'eventDateLabel' => $letter->event_date_label ?? '-',
            'status' => $letter->status,
            'statusLabel' => $statusLabel,
            'studentCount' => count($items),
            'items' => $items,
            'signedFilePath' => $letter->signed_file_path,
            'signedFileName' => $letter->signed_file_name,
            'signedFileSize' => $letter->signed_file_size,
            'createdByName' => $letter->creator?->name ?? 'Staff Kaprodi',
            'uploadedAt' => $letter->uploaded_at?->format('d M Y · H.i').' WIB',
            'publishedAt' => $letter->published_at?->format('d M Y · H.i').' WIB',
            'draftDownloadUrl' => "/staff/surat/{$id}/draft",
            'scanViewUrl' => $letter->signed_file_path ? "/staff/surat/{$id}/scan?inline=1" : null,
            'scanDownloadUrl' => $letter->signed_file_path ? "/staff/surat/{$id}/scan" : null,
        ];
    }

    /**
     * @return array{candidates: array<string, array<int, array<string, mixed>>>, letters: array<int, array<string, mixed>>}
     */
    private function getDemoState(Request $request): array
    {
        $state = $request->session()->get(self::SESSION_STATE_KEY);
        if (is_array($state) && isset($state['candidates'], $state['letters'])) {
            return $state;
        }

        $dosenName = 'Yulia Retnowati, S.Pd., M.T.';

        $default = [
            'candidates' => [
                OfficialLetter::TYPE_SK_PEMBIMBING => [
                    [
                        'candidateId' => 'demo-sk-1',
                        'thesisProjectId' => 1,
                        'sidangRegistrationId' => null,
                        'nim' => '2300010',
                        'studentName' => 'Bagas Pratama Putra',
                        'title' => 'Optimasi Inferensi Model NLP pada Edge Device Menggunakan ONNX Runtime',
                        'lecturers' => ["P1: {$dosenName}", 'P2: Siti Aminah, S.T., M.T.'],
                        'supervisor1' => $dosenName,
                        'supervisor2' => 'Siti Aminah, S.T., M.T.',
                        'examiners' => [],
                        'scheduleLabel' => 'Pembimbing ditetapkan Kaprodi',
                    ],
                    [
                        'candidateId' => 'demo-sk-2',
                        'thesisProjectId' => 2,
                        'sidangRegistrationId' => null,
                        'nim' => '2300012',
                        'studentName' => 'Clarissa Putri',
                        'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir Prodi RPL',
                        'lecturers' => ["P1: {$dosenName}", 'P2: Dr. Hendra Wijaya, M.T.'],
                        'supervisor1' => $dosenName,
                        'supervisor2' => 'Dr. Hendra Wijaya, M.T.',
                        'examiners' => [],
                        'scheduleLabel' => 'Pembimbing ditetapkan Kaprodi',
                    ],
                ],
                OfficialLetter::TYPE_ST_SEMPRO => [
                    [
                        'candidateId' => 'demo-sempro-1',
                        'thesisProjectId' => 3,
                        'sidangRegistrationId' => 11,
                        'nim' => '2300015',
                        'studentName' => 'Dimas Setiawan',
                        'title' => 'Sistem Presensi Geofencing Terdesentralisasi',
                        'lecturers' => ["Penguji 1: {$dosenName}", 'Penguji 2: Dian Anggraini, S.ST., M.T.'],
                        'supervisor1' => '-',
                        'supervisor2' => '-',
                        'examiners' => [$dosenName, 'Dian Anggraini, S.ST., M.T.'],
                        'scheduleLabel' => 'Senin, 15 Des 2026 · 09.00 - 10.30 WIB (Ruang Rapat Prodi)',
                    ],
                ],
                OfficialLetter::TYPE_ST_KELAYAKAN => [
                    [
                        'candidateId' => 'demo-kelayakan-1',
                        'thesisProjectId' => 1,
                        'sidangRegistrationId' => 12,
                        'nim' => '2300010',
                        'studentName' => 'Bagas Pratama Putra',
                        'title' => 'Optimasi Inferensi Model NLP pada Edge Device Menggunakan ONNX Runtime',
                        'lecturers' => ["Penguji 1: {$dosenName}", 'Penguji 2: Hendriyana, S.T., M.Kom.', 'Penguji 3: Fahmi Candra Permana, M.T.'],
                        'supervisor1' => '-',
                        'supervisor2' => '-',
                        'examiners' => [$dosenName, 'Hendriyana, S.T., M.Kom.', 'Fahmi Candra Permana, M.T.'],
                        'scheduleLabel' => 'Jumat, 19 Des 2026 · 08.30 - 10.00 WIB (Ruang Sidang 1)',
                    ],
                ],
                OfficialLetter::TYPE_ST_SIDANG_AKHIR => [
                    [
                        'candidateId' => 'demo-akhir-1',
                        'thesisProjectId' => 1,
                        'sidangRegistrationId' => 13,
                        'nim' => '2300010',
                        'studentName' => 'Bagas Pratama Putra',
                        'title' => 'Optimasi Inferensi Model NLP pada Edge Device Menggunakan ONNX Runtime',
                        'lecturers' => ["Penguji 1: {$dosenName}", 'Penguji 2: Dr. Agil Nanggala, M.Pd.', 'Penguji 3: Rina Fitriyani, M.Kom.'],
                        'supervisor1' => '-',
                        'supervisor2' => '-',
                        'examiners' => [$dosenName, 'Dr. Agil Nanggala, M.Pd.', 'Rina Fitriyani, M.Kom.'],
                        'scheduleLabel' => 'Selasa, 23 Des 2026 · 10.00 - 11.00 WIB (Ruang Sidang 1)',
                    ],
                ],
            ],
            'letters' => [],
        ];

        $this->saveDemoState($request, $default);

        return $default;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function saveDemoState(Request $request, array $state): void
    {
        $request->session()->put(self::SESSION_STATE_KEY, $state);
    }

    private function formatIndonesianDate(): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $now = now()->timezone(config('app.timezone', 'Asia/Jakarta'));

        return $now->format('d').' '.($months[(int) $now->format('n')] ?? $now->format('F')).' '.$now->format('Y');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024))).' KB';
    }
}
