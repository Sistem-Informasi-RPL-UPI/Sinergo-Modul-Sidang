<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LegacyArchiveController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const ALLOWED_STAGES = ['sempro', 'kelayakan', 'sidang-akhir'];

    public function store(Request $request, string $stage, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if (! in_array($stage, self::ALLOWED_STAGES, true)) {
            abort(404);
        }

        $archiveInfo = $repository->buildLegacyArchiveInfo($request, $stage);
        if (! $archiveInfo['isBypassed']) {
            abort(403, 'Tahap ini tidak berada dalam status arsip migrasi.');
        }

        $validated = $request->validate([
            'archive_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'archive_file.required' => 'Berkas arsip PDF wajib diunggah.',
            'archive_file.mimes' => 'Berkas arsip harus berformat PDF.',
            'archive_file.max' => 'Ukuran berkas arsip maksimal 15 MB.',
        ]);

        $file = $request->file('archive_file');
        $storedPath = app(UploadStorageService::class)->putFileAs(
            'legacy-archives/'.$stage,
            $file,
            Str::uuid()->toString().'.'.($file->extension() ?: 'pdf')
        );

        $sizeBytes = (int) $file->getSize();
        $sizeLabel = $sizeBytes >= 1048576
            ? number_format($sizeBytes / 1048576, 2).' MB'
            : number_format(max(1, (int) round($sizeBytes / 1024))).' KB';

        $repository->saveLegacyArchive($request, $stage, [
            'fileName' => FilenameSanitizer::sanitize($file->getClientOriginalName(), "arsip-{$stage}.pdf"),
            'fileSizeLabel' => $sizeLabel,
            'storedPath' => $storedPath,
            'uploadedAt' => now()->format('d M Y, H:i').' WIB',
            'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                ? trim((string) $validated['note'])
                : null,
        ]);

        return back()->with(
            'success',
            "Berkas arsip {$archiveInfo['stageLabel']} berhasil disimpan untuk pendataan Prodi."
        );
    }

    public function download(Request $request, string $stage, MahasiswaPortalRepository $repository): SymfonyResponse
    {
        if (! in_array($stage, self::ALLOWED_STAGES, true)) {
            abort(404);
        }

        $archive = $repository->getLegacyArchive($request, $stage);
        if ($archive === null || empty($archive['storedPath'])) {
            abort(404);
        }

        $path = (string) $archive['storedPath'];
        $safeName = FilenameSanitizer::sanitize((string) ($archive['fileName'] ?? "arsip-{$stage}.pdf"), "arsip-{$stage}.pdf");

        return app(UploadStorageService::class)->download($path, $safeName);
    }
}
