<?php

namespace Tests\Feature\Staff;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StaffOfficialLetterTest extends TestCase
{
    public function test_staff_portal_pages_render_for_staff_kaprodi(): void
    {
        $this->actingAsStaff();

        $this->get('/staff/beranda')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Staff/Beranda')
                ->has('staff')
                ->has('summary.queueByType', 4)
            );

        $this->get('/staff/surat')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Staff/Surat/Index')
                ->has('candidates.sk_pembimbing', 2)
            );

        $this->get('/staff/arsip')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Staff/Arsip/Index')
                ->has('schedules')
                ->has('documents')
            );

        $archiveDoc = $this->get('/staff/arsip/2300010/dokumen/kartu-bimbingan');
        $archiveDoc->assertStatus(200);
        $archiveDoc->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $archiveDoc->getContent());
    }

    public function test_collective_sk_workflow_from_staff_to_kaprodi_to_dosen_and_anti_idor(): void
    {
        Storage::fake('local');
        $this->actingAsStaff();

        // 1. Staff generates collective SK Pembimbing batch for 2 students
        $createResponse = $this->post('/staff/surat', [
            'letter_type' => 'sk_pembimbing',
            'letter_number' => '138/UN40.C1/HK.00.03/2026',
            'period_label' => 'Periode Desember 2026',
            'candidate_ids' => ['demo-sk-1', 'demo-sk-2'],
        ]);
        $createResponse->assertRedirect('/staff/surat');
        $createResponse->assertSessionHas('success');

        // 2. Staff downloads ready-to-print collective .docx draft
        $draftResponse = $this->get('/staff/surat/ltr-1/draft');
        $draftResponse->assertStatus(200);
        $draftResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $draftResponse->getContent());

        // 3. Staff uploads 1 scanned signed PDF
        $uploadResponse = $this->post('/staff/surat/ltr-1/unggah-scan', [
            'signed_file' => UploadedFile::fake()->create('SK_Pembimbing_TTD_Wadir.pdf', 512, 'application/pdf'),
        ]);
        $uploadResponse->assertRedirect('/staff/surat');
        $this->assertCount(1, Storage::disk('local')->files('official-letters'));

        // 4. Kaprodi sees the batch & publishes with 1 click (no re-upload needed)
        $this->actingAsKaprodi();
        $this->get('/kaprodi/surat')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kaprodi/Surat/Index')
                ->has('letters', 1)
                ->where('letters.0.status', 'awaiting_kaprodi')
            );

        $publishResponse = $this->post('/kaprodi/surat/ltr-1/sahkan');
        $publishResponse->assertRedirect('/kaprodi/surat');
        $publishResponse->assertSessionHas('success');

        // 5. Listed Dosen sees SK Pembimbing in Bimbingan detail & can download PDF
        $this->actingAsDosen();
        $this->get('/dosen/bimbingan/2300010')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('student.officialLetter.letterNumber', '138/UN40.C1/HK.00.03/2026')
            );

        $dosenDownload = $this->get('/dosen/surat/ltr-1/unduh');
        $dosenDownload->assertStatus(200);

        // 6. Unlisted Dosen must be blocked (404 fail-closed anti-IDOR)
        $this->actingAsDosen([
            'id' => 999,
            'name' => 'Dosen Tidak Terdaftar Di Surat',
            'email' => 'lain@upi.edu',
        ]);
        $this->get('/dosen/surat/ltr-1/unduh')->assertStatus(404);
    }
}
