<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\GuidanceSession;
use App\Models\ThesisProject;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use App\Services\OfficialDocumentGenerator;
use App\Services\StageDocumentBuilder;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BimbinganController extends Controller
{
    public function index(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $students = $isEmptyPreview
            ? []
            : $repository->getBimbinganStudents($request);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $students = array_values(array_filter(
                $students,
                fn (array $student): bool => str_contains(mb_strtolower($student['studentName']), $needle)
                    || str_contains(mb_strtolower($student['nim']), $needle)
                    || str_contains(mb_strtolower($student['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Bimbingan/Index', [
            'lecturer' => $lecturer,
            'students' => $students,
            'search' => $search,
            'isEmptyState' => $isEmptyPreview,
        ]);
    }

    public function show(Request $request, string $nim, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $student = $this->findStudentOrFail($request, $nim, $repository);

        return Inertia::render('Dosen/Bimbingan/Show', [
            'lecturer' => $lecturer,
            'student' => $student,
        ]);
    }

    public function reviewSession(Request $request, string $nim, int $sessionNumber, DosenPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'lecturer_note' => ['nullable', 'string', 'max:500'],
        ], [
            'decision.required' => 'Keputusan verifikasi sesi wajib dipilih.',
            'decision.in' => 'Pilihan keputusan verifikasi sesi tidak valid.',
            'lecturer_note.max' => 'Saran atau catatan dosen maksimal 500 karakter.',
        ]);

        $note = trim((string) ($validated['lecturer_note'] ?? ''));
        if ($validated['decision'] === 'revision' && mb_strlen($note) < 5) {
            throw ValidationException::withMessages([
                'lecturer_note' => 'Saran atau catatan revisi minimal 5 karakter saat menandai sesi perlu revisi.',
            ]);
        }

        if ($validated['decision'] === 'approved' && $note === '') {
            $note = 'Sesi bimbingan disahkan.';
        }

        $repository->reviewGuidanceSession(
            $request,
            $nim,
            $sessionNumber,
            (string) $validated['decision'],
            $note
        );

        $message = $validated['decision'] === 'approved'
            ? "Sesi bimbingan #{$sessionNumber} berhasil disahkan."
            : "Sesi bimbingan #{$sessionNumber} ditandai perlu revisi mahasiswa.";

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function approveAllSessions(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $approvedCount = $repository->approveAllGuidanceSessions($request, $nim);

        $message = $approvedCount > 0
            ? "{$approvedCount} sesi bimbingan berhasil disahkan sekaligus."
            : 'Seluruh sesi bimbingan sudah dalam status disahkan.';

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function storeEvaluation(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $student = $this->findStudentOrFail($request, $nim, $repository);

        if ((int) $student['approvedCount'] < (int) $student['requiredSessions']) {
            throw ValidationException::withMessages([
                'sessions' => "Minimal {$student['requiredSessions']} sesi bimbingan harus disahkan sebelum mengisi Nilai Pembimbing.",
            ]);
        }

        $validated = $request->validate([
            'discipline_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'methodology_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'product_quality_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'discipline_score.required' => 'Nilai kedisiplinan & proses bimbingan wajib diisi.',
            'discipline_score.numeric' => 'Nilai kedisiplinan harus berupa angka.',
            'discipline_score.min' => 'Nilai kedisiplinan minimal 0.',
            'discipline_score.max' => 'Nilai kedisiplinan maksimal 100.',
            'methodology_score.required' => 'Nilai penguasaan materi & metodologi wajib diisi.',
            'methodology_score.numeric' => 'Nilai penguasaan materi harus berupa angka.',
            'methodology_score.min' => 'Nilai penguasaan materi minimal 0.',
            'methodology_score.max' => 'Nilai penguasaan materi maksimal 100.',
            'product_quality_score.required' => 'Nilai kualitas naskah & produk wajib diisi.',
            'product_quality_score.numeric' => 'Nilai kualitas naskah & produk harus berupa angka.',
            'product_quality_score.min' => 'Nilai kualitas naskah & produk minimal 0.',
            'product_quality_score.max' => 'Nilai kualitas naskah & produk maksimal 100.',
            'note.required' => 'Catatan evaluasi pembimbing wajib diisi.',
            'note.min' => 'Catatan evaluasi pembimbing minimal 5 karakter.',
            'note.max' => 'Catatan evaluasi pembimbing maksimal 1000 karakter.',
        ]);

        $studentName = $repository->storeSupervisorEvaluation($request, $nim, $validated);

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', "Nilai Akhir Pembimbing untuk {$studentName} berhasil disimpan dan dikunci.");
    }

    public function downloadCard(
        Request $request,
        string $nim,
        DosenPortalRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $student = $this->findStudentOrFail($request, $nim, $repository);

        $lecturerName = $request->user()?->exists
            ? $request->user()->name
            : DosenWorkspaceState::resolveLecturerSummary()['name'];

        $supervisor1 = $student['supervisorRole'] === 'Pembimbing 1' ? $lecturerName : '-';
        $supervisor2 = $student['supervisorRole'] === 'Pembimbing 2' ? $lecturerName : '-';

        $mapSessions = static fn (array $sessions): array => array_map(
            static fn (array $session): array => [
                'date' => (string) ($session['sessionDate'] ?? '-'),
                'topic' => (string) ($session['studentMaterial'] ?? '-'),
                'note' => (string) ($session['lecturerNote'] ?? '-'),
                'status' => match ($session['status'] ?? 'pending') {
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    default => 'Menunggu',
                },
            ],
            $sessions
        );

        $p1Sessions = $student['supervisorRole'] === 'Pembimbing 1' ? $mapSessions($student['sessions']) : [];
        $p2Sessions = $student['supervisorRole'] === 'Pembimbing 2' ? $mapSessions($student['sessions']) : [];

        if ($request->user()?->exists) {
            $project = ThesisProject::query()
                ->with(['supervisor1', 'supervisor2', 'guidanceSessions' => fn ($q) => $q->orderBy('session_number')])
                ->whereHas('student', fn ($q) => $q->where('nim', $nim))
                ->first();

            if ($project !== null) {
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
                            'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        },
                    ])
                    ->all();

                $p1Sessions = $mapModelSessions(1);
                $p2Sessions = $mapModelSessions(2);
            }
        }

        $binary = $generator->buildKartuBimbingan([
            'studentName' => (string) $student['studentName'],
            'nim' => (string) $student['nim'],
            'title' => (string) $student['thesisTitle'],
            'supervisor1' => $supervisor1,
            'supervisor2' => $supervisor2,
            'p1Sessions' => $p1Sessions,
            'p2Sessions' => $p2Sessions,
        ]);

        $fallbackName = "Kartu_Bimbingan_{$student['nim']}.docx";
        $rawName = preg_replace('/\.rtf$/i', '.docx', (string) ($student['guidanceCardFileName'] ?? $fallbackName)) ?: $fallbackName;
        $safeCardName = FilenameSanitizer::sanitize($rawName, 'Kartu_Bimbingan.docx');

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$safeCardName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reviewKelayakanRevision(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        return $this->reviewStageRevision($request, $nim, 'kelayakan', $repository);
    }

    public function reviewStageRevision(
        Request $request,
        string $nim,
        string $stage,
        DosenPortalRepository $repository
    ): RedirectResponse {
        $student = $this->findStudentOrFail($request, $nim, $repository);
        $stageRevisions = collect($student['stageRevisions'] ?? []);
        $targetRevision = $stageRevisions->firstWhere('stage', $stage);
        if ($targetRevision === null && $stage === 'kelayakan') {
            $targetRevision = $student['kelayakanRevision'] ?? null;
        }
        if (empty($targetRevision)) {
            abort(404);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'supervisor_feedback' => ['nullable', 'string', 'max:1000'],
        ], [
            'decision.required' => 'Keputusan paraf pembimbing wajib dipilih.',
            'supervisor_feedback.max' => 'Catatan pembimbing maksimal 1000 karakter.',
        ]);

        $feedback = trim((string) ($validated['supervisor_feedback'] ?? ''));
        if ($validated['decision'] === 'rejected' && mb_strlen($feedback) < 5) {
            throw ValidationException::withMessages([
                'supervisor_feedback' => 'Catatan pembimbing minimal 5 karakter saat meminta perbaikan ulang.',
            ]);
        }

        if ($validated['decision'] === 'approved' && $feedback === '') {
            $feedback = 'Revisi telah disetujui Pembimbing.';
        }

        $result = $repository->reviewStageRevision(
            $request,
            $nim,
            $stage,
            (string) $validated['decision'],
            $feedback
        );

        $stageLabel = match ($stage) {
            'sempro' => 'Seminar Proposal',
            'kelayakan' => 'Sidang Kelayakan',
            'sidang-akhir' => 'Sidang Akhir',
            default => $stage,
        };

        if ($validated['decision'] === 'approved') {
            $message = ($result['overallStatus'] ?? 'approved') === 'approved'
                ? "Revisi {$stageLabel} disetujui seluruh Pembimbing dan diteruskan untuk verifikasi Dewan Penguji."
                : "Paraf Pembimbing untuk revisi {$stageLabel} tersimpan. Menunggu persetujuan Pembimbing lainnya ({$result['approvedCount']}/{$result['totalRequired']}).";
        } else {
            $message = "Permintaan perbaikan ulang revisi {$stageLabel} telah dikirim ke mahasiswa.";
        }

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadKelayakanRevision(Request $request, string $nim, DosenPortalRepository $repository): SymfonyResponse
    {
        return $this->downloadStageRevision($request, $nim, 'kelayakan', $repository);
    }

    public function downloadStageRevision(
        Request $request,
        string $nim,
        string $stage,
        DosenPortalRepository $repository
    ): SymfonyResponse {
        $student = $this->findStudentOrFail($request, $nim, $repository);
        $stageRevisions = collect($student['stageRevisions'] ?? []);
        $revision = $stageRevisions->firstWhere('stage', $stage);
        if ($revision === null && $stage === 'kelayakan') {
            $revision = $student['kelayakanRevision'] ?? null;
        }
        if (empty($revision)) {
            abort(404);
        }

        $uploadedFile = $repository->resolveUploadedFilePath($request, "{$stage}-revision-bimbingan", $nim, 'revisi');
        if ($uploadedFile !== null) {
            return app(UploadStorageService::class)->download(
                $uploadedFile['path'],
                $uploadedFile['downloadName']
            );
        }

        $content = DosenWorkspaceState::buildRtfDocument('BERKAS PERBAIKAN SIDANG (PARAF PEMBIMBING)', [
            "Mahasiswa : {$student['studentName']} ({$student['nim']})",
            "Pembimbing : " . DosenWorkspaceState::resolveLecturerSummary()['name'] . " ({$student['supervisorRole']})",
            "Berkas : {$revision['fileName']} ({$revision['fileSize']})",
            "Catatan Mahasiswa : {$revision['studentNote']}",
        ]);

        $safeRevisionName = FilenameSanitizer::sanitize((string) $revision['fileName'], 'Perbaikan_Sidang.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeRevisionName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadRevisionForm(
        Request $request,
        string $nim,
        string $stage,
        DosenPortalRepository $repository,
        StageDocumentBuilder $builder,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        if (! in_array($stage, ['kelayakan', 'sidang-akhir'], true)) {
            abort(404);
        }

        $student = $this->findStudentOrFail($request, $nim, $repository);

        $binary = null;
        if ($request->user()?->exists) {
            $project = ThesisProject::query()
                ->whereHas('student', fn ($q) => $q->where('nim', $nim))
                ->first();

            if ($project !== null) {
                $binary = $stage === 'kelayakan'
                    ? $builder->buildFormRevisiKelayakan($project)
                    : $builder->buildFormRevisiSidangAkhir($project);
            }
        }

        if ($binary === null) {
            $binary = $stage === 'kelayakan'
                ? $generator->buildFormRevisiKelayakan([
                    'studentName' => (string) $student['studentName'],
                    'nim' => (string) $student['nim'],
                    'title' => (string) $student['thesisTitle'],
                    'defenseDate' => '-',
                    'supervisor1' => DosenWorkspaceState::resolveLecturerSummary()['name'],
                    'supervisor2' => '-',
                    'statusLabel' => 'Layak dengan perbaikan kecil/minor',
                    'examiners' => [],
                ])
                : $generator->buildFormRevisiSidangAkhir([
                    'studentName' => (string) $student['studentName'],
                    'nim' => (string) $student['nim'],
                    'title' => (string) $student['thesisTitle'],
                    'examiners' => [],
                ]);
        }

        $rawFileName = $stage === 'kelayakan'
            ? "Form_Catatan_Perbaikan_Sidang_Kelayakan_{$student['nim']}.docx"
            : "Form_Perbaikan_Sidang_Akhir_{$student['nim']}.docx";
        $safeFileName = FilenameSanitizer::sanitize($rawFileName, 'Form_Catatan_Perbaikan.docx');

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$safeFileName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findStudentOrFail(Request $request, string $nim, DosenPortalRepository $repository): array
    {
        foreach ($repository->getBimbinganStudents($request) as $student) {
            if ($student['nim'] === $nim) {
                return $student;
            }
        }

        abort(404);
    }
}
