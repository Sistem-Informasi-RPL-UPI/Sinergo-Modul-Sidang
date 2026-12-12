<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\OfficialLetter;
use App\Services\DosenWorkspaceState;
use App\Services\OfficialDocumentGenerator;
use App\Services\OfficialLetterRepository;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class OfficialLetterController extends Controller
{
    public function index(Request $request, OfficialLetterRepository $repository): Response
    {
        $typeFilter = (string) $request->query('type', 'all');

        return Inertia::render('Staff/Surat/Index', [
            'staff' => $repository->resolveStaffSummary($request->user()),
            'candidates' => $repository->getEligibleCandidates($request),
            'letters' => $repository->getLetters($request, $typeFilter),
            'letterTypeLabels' => OfficialLetterRepository::LETTER_TYPES,
            'typeFilter' => $typeFilter,
        ]);
    }

    public function store(Request $request, OfficialLetterRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'letter_type' => ['required', Rule::in(array_keys(OfficialLetterRepository::LETTER_TYPES))],
            'letter_number' => ['required', 'string', 'min:3', 'max:120'],
            'period_label' => ['required', 'string', 'min:3', 'max:120'],
            'event_date_label' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'candidate_ids' => ['required', 'array', 'min:1'],
            'candidate_ids.*' => ['required', 'string', 'max:60'],
        ], [
            'letter_type.required' => 'Jenis surat resmi wajib dipilih.',
            'letter_number.required' => 'Nomor surat wajib diisi.',
            'letter_number.min' => 'Nomor surat minimal 3 karakter.',
            'period_label.required' => 'Periode atau gelombang wajib diisi.',
            'candidate_ids.required' => 'Pilih minimal satu mahasiswa yang sudah di-plotting/dijadwalkan.',
            'candidate_ids.min' => 'Pilih minimal satu mahasiswa yang sudah di-plotting/dijadwalkan.',
        ]);

        $record = $repository->createBatchLetter($request, $validated);

        return redirect()
            ->route('staff.surat.index')
            ->with('success', "Draft {$record['letterTypeLabel']} ({$record['letterNumber']}) untuk {$record['studentCount']} mahasiswa berhasil dibuat. Unduh draft .docx lalu cetak untuk TTD basah.");
    }

    public function downloadDraft(
        Request $request,
        string $letterId,
        OfficialLetterRepository $repository,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $draft = $repository->buildDraftDocx($request, $letterId, $generator);

        return response($draft['binary'], 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$draft['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function uploadScan(
        Request $request,
        string $letterId,
        OfficialLetterRepository $repository
    ): RedirectResponse {
        $request->validate([
            'signed_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'signed_file.required' => 'Berkas PDF hasil scan TTD basah wajib dipilih.',
            'signed_file.mimes' => 'Berkas scan resmi wajib berformat PDF.',
            'signed_file.max' => 'Ukuran berkas PDF maksimal 15 MB.',
        ]);

        $record = $repository->uploadSignedScan($request, $letterId, $request->file('signed_file'));

        return redirect()
            ->route('staff.surat.index')
            ->with('success', "Hasil scan PDF {$record['letterTypeLabel']} ({$record['letterNumber']}) berhasil diunggah dan diteruskan ke Kaprodi untuk pengesahan.");
    }

    public function serveScan(
        Request $request,
        string $letterId,
        OfficialLetterRepository $repository
    ): SymfonyResponse {
        $resolved = $repository->resolveScanDownload($request, $letterId);
        if ($resolved === null) {
            abort(404);
        }

        $inline = $request->boolean('inline');
        if ($resolved['path'] !== null) {
            return app(UploadStorageService::class)->serve(
                $resolved['path'],
                $resolved['downloadName'],
                $inline
            );
        }

        $content = DosenWorkspaceState::buildRtfDocument($resolved['fallbackTitle'], $resolved['fallbackLines']);
        $safeFilename = FilenameSanitizer::sanitize($resolved['downloadName'], 'Surat_Resmi.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
