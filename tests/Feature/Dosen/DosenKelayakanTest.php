<?php

namespace Tests\Feature\Dosen;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DosenKelayakanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsDosen();
    }

    public function test_dosen_kelayakan_list_and_empty_state_render_correctly(): void
    {
        $response = $this->get('/dosen/pengujian/sidang-kelayakan');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangKelayakan/Index')
            ->has('assignments', 3)
            ->where('isEmptyState', false)
        );

        $emptyResponse = $this->get('/dosen/pengujian/sidang-kelayakan?empty=1');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangKelayakan/Index')
            ->has('assignments', 0)
            ->where('isEmptyState', true)
        );
    }

    public function test_dosen_can_submit_kelayakan_evaluation_and_verify_revision(): void
    {
        $submitResponse = $this->post('/dosen/pengujian/sidang-kelayakan/2300010/nilai', [
            'tata_tulis' => 84,
            'penguasaan_konsep' => 88,
            'substansi_penelitian' => 89,
            'note_tata_tulis' => 'Rapikan penomoran tabel Bab IV sesuai pedoman UPI.',
            'note_penguasaan_konsep' => 'Tambahkan komparasi studi pustaka arsitektur edge inference.',
            'note_substansi_penelitian' => 'Lengkapi lampiran hasil uji black-box.',
            'decision' => 'layak_perbaikan_minor',
        ]);

        $submitResponse->assertRedirect('/dosen/pengujian/sidang-kelayakan/2300010');
        $submitResponse->assertSessionHas('success');

        $detailResponse = $this->get('/dosen/pengujian/sidang-kelayakan/2300010');
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangKelayakan/Show')
            ->where('assignment.finalScore', 87)
            ->where('assignment.status', 'awaiting_revision')
        );

        $verifyResponse = $this->post('/dosen/pengujian/sidang-kelayakan/2300010/verifikasi-revisi', [
            'decision' => 'approved',
            'lecturer_feedback' => 'Perbaikan Bab IV dan lampiran pengujian telah sesuai.',
        ]);

        $verifyResponse->assertRedirect('/dosen/pengujian/sidang-kelayakan/2300010');
        $verifyResponse->assertSessionHas('success');

        $afterVerify = $this->get('/dosen/pengujian/sidang-kelayakan/2300010');
        $afterVerify->assertInertia(fn (Assert $page) => $page
            ->where('assignment.status', 'completed')
            ->where('assignment.revision.verificationStatus', 'approved')
        );
    }

    public function test_dosen_kelayakan_document_download_enforces_allowlist(): void
    {
        $okResponse = $this->get('/dosen/pengujian/sidang-kelayakan/2300010/dokumen/draft');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Draft_Skripsi_Bagas_2300010.rtf"');

        $formResponse = $this->get('/dosen/pengujian/sidang-kelayakan/2300010/dokumen/form-revisi');
        $formResponse->assertStatus(200);
        $formResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $formResponse->getContent());

        $badResponse = $this->get('/dosen/pengujian/sidang-kelayakan/2300010/dokumen/secret');
        $badResponse->assertStatus(404);
    }
}
