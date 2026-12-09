<?php

namespace Tests\Feature;

use App\Services\UploadStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class UploadStorageServiceTest extends TestCase
{
    public function test_local_mode_stores_checks_and_downloads_files(): void
    {
        Storage::fake('local');
        config()->set('filesystems.uploads_disk', 'local');

        $service = app(UploadStorageService::class);
        $this->assertFalse($service->isSupabase());

        $file = UploadedFile::fake()->create('proposal-uji.pdf', 128, 'application/pdf');
        $path = $service->putFileAs('sempro', $file, 'doc-123.pdf');

        $this->assertSame('sempro/doc-123.pdf', $path);
        $this->assertTrue($service->exists($path));

        $response = $service->download($path, 'Proposal Resmi.pdf');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_supabase_mode_uploads_checks_and_downloads_via_private_bucket_api(): void
    {
        config()->set('filesystems.uploads_disk', 'supabase');
        config()->set('filesystems.supabase.url', 'https://demo-project.supabase.co');
        config()->set('filesystems.supabase.service_role_key', 'service-role-secret-test');
        config()->set('filesystems.supabase.bucket', 'sinergo-uploads');

        Http::fake([
            'https://demo-project.supabase.co/storage/v1/object/sinergo-uploads/*' => Http::sequence()
                ->push(['Key' => 'sinergo-uploads/sempro/abc.pdf'], 200)
                ->push('', 200)
                ->push('%PDF-1.4 mock content', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $service = app(UploadStorageService::class);
        $this->assertTrue($service->isSupabase());

        $file = UploadedFile::fake()->createWithContent('proposal.pdf', '%PDF-1.4 mock content');
        $path = $service->putFileAs('sempro', $file, 'abc.pdf');

        $this->assertSame('sempro/abc.pdf', $path);
        $this->assertTrue($service->exists($path));

        $download = $service->download($path, 'Proposal Mahasiswa.pdf');
        $this->assertSame(200, $download->getStatusCode());
        $this->assertSame('%PDF-1.4 mock content', $download->getContent());
        $this->assertSame('application/pdf', $download->headers->get('Content-Type'));
        $this->assertSame('nosniff', $download->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('Proposal Mahasiswa.pdf', (string) $download->headers->get('Content-Disposition'));

        Http::assertSent(function ($request): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://demo-project.supabase.co/storage/v1/object/sinergo-uploads/sempro/abc.pdf'
                && $request->hasHeader('apikey', 'service-role-secret-test')
                && $request->hasHeader('Authorization', 'Bearer service-role-secret-test')
                && $request->hasHeader('x-upsert', 'true');
        });
    }

    public function test_storage_service_rejects_path_traversal(): void
    {
        config()->set('filesystems.uploads_disk', 'local');
        $service = app(UploadStorageService::class);

        $this->assertFalse($service->exists('../.env'));
        $this->assertFalse($service->exists('sempro/../../secret.pdf'));

        $this->expectException(InvalidArgumentException::class);
        $file = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');
        $service->putFileAs('../outside', $file, 'x.pdf');
    }

    public function test_supabase_modern_sb_secret_key_uses_apikey_header_without_bearer(): void
    {
        config()->set('filesystems.uploads_disk', 'supabase');
        config()->set('filesystems.supabase.url', 'https://demo-project.supabase.co');
        config()->set('filesystems.supabase.service_role_key', 'sb_secret_modern_key_value');
        config()->set('filesystems.supabase.bucket', 'sinergo-uploads');

        Http::fake([
            'https://demo-project.supabase.co/storage/v1/object/sinergo-uploads/*' => Http::response(['Key' => 'sinergo-uploads/resumes/r1.pdf'], 200),
        ]);

        $service = app(UploadStorageService::class);
        $file = UploadedFile::fake()->createWithContent('resume.pdf', '%PDF-1.4 resume');
        $path = $service->putFileAs('resumes', $file, 'r1.pdf');

        $this->assertSame('resumes/r1.pdf', $path);

        Http::assertSent(function ($request): bool {
            return $request->method() === 'POST'
                && $request->hasHeader('apikey', 'sb_secret_modern_key_value')
                && ! $request->hasHeader('Authorization');
        });
    }
}
