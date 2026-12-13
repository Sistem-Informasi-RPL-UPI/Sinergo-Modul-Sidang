<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use App\Services\OfficialLetterRepository;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class OfficialLetterController extends Controller
{
    public function serve(
        Request $request,
        string $letterId,
        OfficialLetterRepository $repository
    ): SymfonyResponse {
        $resolved = $repository->resolveDosenLetterDownload($request, $letterId);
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
        $safeFilename = FilenameSanitizer::sanitize($resolved['downloadName'], 'Surat_Resmi_Dosen.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
