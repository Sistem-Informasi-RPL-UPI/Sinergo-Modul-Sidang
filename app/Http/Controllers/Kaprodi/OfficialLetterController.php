<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use App\Services\KaprodiWorkspaceState;
use App\Services\OfficialDocumentGenerator;
use App\Services\OfficialLetterRepository;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class OfficialLetterController extends Controller
{
    public function index(Request $request, OfficialLetterRepository $repository): Response
    {
        $statusFilter = (string) $request->query('status', 'all');
        $letters = $repository->getLetters($request);

        return Inertia::render('Kaprodi/Surat/Index', [
            'kaprodi' => KaprodiWorkspaceState::resolveKaprodiSummary(),
            'letters' => $letters,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function publish(Request $request, string $letterId, OfficialLetterRepository $repository): RedirectResponse
    {
        $record = $repository->publishLetter($request, $letterId);

        return redirect()
            ->route('kaprodi.surat.index')
            ->with('success', "{$record['letterTypeLabel']} ({$record['letterNumber']}) untuk {$record['studentCount']} mahasiswa resmi disahkan dan didistribusikan ke seluruh Dosen terkait.");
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

    public function serveScan(Request $request, string $letterId, OfficialLetterRepository $repository): SymfonyResponse
    {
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
