<?php

namespace Tests\Feature\E2E;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrossRoleWorkflowTest extends TestCase
{
    public function test_external_manual_resume_without_valid_rpl_schedule_is_rejected(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        $zeroSessionResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 0,
            'defense_label' => 'Ahmad Fauzi (2101234) - Sistem Monitoring Kehadiran Mahasiswa',
            'resume_file' => UploadedFile::fake()->create('resume-eksternal.pdf', 256, 'application/pdf'),
        ]);

        $zeroSessionResponse->assertRedirect('/mahasiswa/jadwal-sidang');
        $zeroSessionResponse->assertSessionHasErrors('defense_session_id');

        $missingSessionResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_label' => 'Siti Rahmawati (2105678) - Implementasi Automated Testing REST API',
            'resume_file' => UploadedFile::fake()->create('resume-eksternal-2.pdf', 256, 'application/pdf'),
        ]);

        $missingSessionResponse->assertRedirect('/mahasiswa/jadwal-sidang');
        $missingSessionResponse->assertSessionHasErrors('defense_session_id');
        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_stage_guards_redirect_locked_stages_and_unlock_after_sempro(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        foreach ([
            '/mahasiswa/seminar-proposal',
            '/mahasiswa/bimbingan',
            '/mahasiswa/sidang-kelayakan',
            '/mahasiswa/sidang-akhir',
            '/mahasiswa/yudisium',
        ] as $lockedRoute) {
            $lockedResponse = $this->get($lockedRoute);
            $lockedResponse->assertRedirect('/mahasiswa/beranda');
            $lockedResponse->assertSessionHas('warning');
        }

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $this->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza - Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
            'resume_file' => UploadedFile::fake()->create('resume-sidang-rpl.pdf', 256, 'application/pdf'),
        ])->assertRedirect();

        $this->post('/mahasiswa/seminar-proposal', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang RPL UPI',
            'thesis_track' => 'Jalur Skripsi',
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
            'kating_resume_file' => UploadedFile::fake()->create('resume-kating.pdf', 256, 'application/pdf'),
        ])->assertRedirect('/mahasiswa/seminar-proposal?tab=status');

        $this->get('/mahasiswa/seminar-proposal')->assertStatus(200);
        $this->get('/mahasiswa/bimbingan')->assertStatus(200);
        $this->get('/mahasiswa/sidang-kelayakan')->assertStatus(200);
        $this->get('/mahasiswa/sidang-akhir')->assertRedirect('/mahasiswa/beranda');
        $this->get('/mahasiswa/yudisium')->assertRedirect('/mahasiswa/beranda');
    }

    public function test_cross_role_rbac_enforces_strict_portal_isolation(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/dosen/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->post('/kaprodi/jadwal', [])->assertStatus(403);

        $this->actingAsDosen();
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->get('/dosen/beranda')->assertStatus(200);

        $this->actingAsKaprodi();
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(200);
    }
}
