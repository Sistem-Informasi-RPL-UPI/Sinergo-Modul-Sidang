<?php

namespace App\Services;

use App\Support\FilenameSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class UploadStorageService
{
    /**
     * @var array<int, string>
     */
    private const SAFE_INLINE_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function isSupabase(): bool
    {
        if (config('filesystems.uploads_disk') !== 'supabase') {
            return false;
        }

        return $this->supabaseUrl() !== ''
            && $this->supabaseKey() !== ''
            && $this->supabaseBucket() !== '';
    }

    public function putFileAs(string $directory, UploadedFile $file, string $filename): string
    {
        $cleanDir = $this->normalizeRelativePath($directory);
        $cleanFilename = trim(basename($filename));
        if ($cleanFilename === '' || str_contains($cleanFilename, '..')) {
            throw new InvalidArgumentException('Nama berkas penyimpanan tidak valid.');
        }

        $objectPath = $cleanDir !== '' ? "{$cleanDir}/{$cleanFilename}" : $cleanFilename;

        if (! $this->isSupabase()) {
            $stored = Storage::disk($this->localDiskName())->putFileAs($cleanDir, $file, $cleanFilename);
            if ($stored === false) {
                throw new RuntimeException('Gagal menyimpan berkas ke penyimpanan lokal.');
            }

            return $stored;
        }

        $realPath = $file->getRealPath();
        $contents = $realPath !== false ? file_get_contents($realPath) : false;
        if ($contents === false) {
            throw new RuntimeException('Gagal membaca konten berkas unggahan.');
        }

        $mimeType = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream');

        $response = Http::timeout(60)
            ->withHeaders(array_merge($this->authHeaders(), [
                'x-upsert' => 'true',
            ]))
            ->withBody($contents, $mimeType)
            ->post($this->objectEndpoint($objectPath));

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengunggah berkas ke Supabase Storage (HTTP '.$response->status().').');
        }

        return $objectPath;
    }

    public function exists(string $path): bool
    {
        $cleanPath = $this->tryNormalizeRelativePath($path);
        if ($cleanPath === null) {
            return false;
        }

        if (! $this->isSupabase()) {
            return Storage::disk($this->localDiskName())->exists($cleanPath);
        }

        $response = Http::timeout(15)
            ->withHeaders($this->authHeaders())
            ->head($this->objectEndpoint($cleanPath));

        return $response->successful();
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function download(string $path, string $downloadName, array $headers = []): SymfonyResponse
    {
        return $this->serve($path, $downloadName, false, $headers);
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function serve(string $path, string $downloadName, bool $inline = false, array $headers = []): SymfonyResponse
    {
        $cleanPath = $this->tryNormalizeRelativePath($path);
        if ($cleanPath === null) {
            abort(404);
        }

        $safeName = FilenameSanitizer::sanitize($downloadName, 'dokumen.pdf');
        $mergedHeaders = array_merge(['X-Content-Type-Options' => 'nosniff'], $headers);

        if (! $this->isSupabase()) {
            $disk = Storage::disk($this->localDiskName());
            if (! $disk->exists($cleanPath)) {
                abort(404);
            }

            if (! $inline) {
                return $disk->download($cleanPath, $safeName, $mergedHeaders);
            }

            $mimeType = (string) ($disk->mimeType($cleanPath) ?: 'application/octet-stream');
            if (! in_array(strtolower(explode(';', $mimeType)[0]), self::SAFE_INLINE_MIMES, true)) {
                return $disk->download($cleanPath, $safeName, $mergedHeaders);
            }

            return $disk->response($cleanPath, $safeName, array_merge($mergedHeaders, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            ]));
        }

        $response = Http::timeout(60)
            ->withHeaders($this->authHeaders())
            ->get($this->objectEndpoint($cleanPath));

        if (! $response->successful()) {
            abort(404);
        }

        $rawMime = (string) ($response->header('Content-Type') ?: 'application/octet-stream');
        $baseMime = strtolower(trim(explode(';', $rawMime)[0]));
        $dispositionType = ($inline && in_array($baseMime, self::SAFE_INLINE_MIMES, true))
            ? 'inline'
            : 'attachment';

        return response($response->body(), 200, array_merge([
            'Content-Type' => $rawMime,
            'Content-Disposition' => $dispositionType.'; filename="'.$safeName.'"',
        ], $mergedHeaders));
    }

    private function localDiskName(): string
    {
        $configured = (string) config('filesystems.uploads_disk', 'local');

        return $configured === 'supabase' || $configured === '' ? 'local' : $configured;
    }

    private function supabaseUrl(): string
    {
        return rtrim((string) config('filesystems.supabase.url', ''), '/');
    }

    private function supabaseKey(): string
    {
        return (string) config('filesystems.supabase.service_role_key', '');
    }

    private function supabaseBucket(): string
    {
        return trim((string) config('filesystems.supabase.bucket', ''), '/');
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        $key = $this->supabaseKey();

        if (str_starts_with($key, 'sb_secret_')) {
            return [
                'apikey' => $key,
            ];
        }

        return [
            'apikey' => $key,
            'Authorization' => 'Bearer '.$key,
        ];
    }

    private function objectEndpoint(string $cleanPath): string
    {
        $segments = array_map('rawurlencode', explode('/', $cleanPath));
        $encodedBucket = rawurlencode($this->supabaseBucket());

        return $this->supabaseUrl().'/storage/v1/object/'.$encodedBucket.'/'.implode('/', $segments);
    }

    private function normalizeRelativePath(string $path): string
    {
        $normalized = $this->tryNormalizeRelativePath($path);
        if ($normalized === null) {
            throw new InvalidArgumentException('Path berkas tidak valid.');
        }

        return $normalized;
    }

    private function tryNormalizeRelativePath(string $path): ?string
    {
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $path), '/');
        if ($trimmed === '') {
            return null;
        }

        $segments = explode('/', $trimmed);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return implode('/', $segments);
    }
}
