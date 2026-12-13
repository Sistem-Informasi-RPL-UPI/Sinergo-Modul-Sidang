<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\OfficialDocumentGenerator;
use App\Services\OfficialLetterRepository;
use App\Services\StageDocumentBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ArchiveController extends Controller
{
    public function index(Request $request, OfficialLetterRepository $repository): Response
    {
        $archive = $repository->getArchiveData($request);

        return Inertia::render('Staff/Arsip/Index', [
            'staff' => $repository->resolveStaffSummary($request->user()),
            'schedules' => $archive['schedules'],
            'documents' => $archive['documents'],
            'publishedLetters' => array_values(array_filter(
                $repository->getLetters($request),
                static fn (array $l): bool => ($l['status'] ?? '') === 'published'
            )),
        ]);
    }

    public function downloadDocument(
        Request $request,
        string $nim,
        string $docType,
        OfficialLetterRepository $repository,
        StageDocumentBuilder $builder,
        OfficialDocumentGenerator $generator
    ): HttpResponse {
        $doc = $repository->resolveArchiveDocument($request, $nim, $docType, $builder, $generator);
        if ($doc === null) {
            abort(404);
        }

        return response($doc['binary'], 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="'.$doc['downloadName'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
