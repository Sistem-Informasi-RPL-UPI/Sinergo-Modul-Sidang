<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsMahasiswa();
    }

    public function test_mahasiswa_beranda_page_renders_successfully(): void
    {
        $response = $this->get('/mahasiswa/beranda');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->has('student')
            ->has('featuredSchedules', 2)
            ->has('stages', 4)
            ->where('resumeProgress.approvedCount', 1)
            ->where('resumeProgress.requiredCount', 2)
            ->where('resumeProgress.isRequirementMet', false)
            ->where('stages.0.status', 'locked')
            ->where('stages.0.href', null)
            ->where('stageAccess.sempro', false)
        );
    }

    public function test_mahasiswa_jadwal_sidang_page_renders_successfully(): void
    {
        $response = $this->get('/mahasiswa/jadwal-sidang');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/JadwalSidang')
            ->has('student')
            ->has('scheduleGroups', 2)
            ->has('resumeProgress')
            ->has('audienceRules', 2)
        );
    }

    public function test_mahasiswa_can_upload_valid_attendance_resume(): void
    {
        Storage::fake('local');

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza - Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
            'resume_file' => UploadedFile::fake()->create('resume-rafa.pdf', 512, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHas('success');

        $storedFiles = Storage::disk('local')->files('resumes');
        $this->assertCount(1, $storedFiles);

        $berandaResponse = $this->get('/mahasiswa/beranda');
        $berandaResponse->assertStatus(200);
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->where('resumeProgress.approvedCount', 2)
            ->where('resumeProgress.isRequirementMet', true)
            ->where('stages.0.status', 'available')
            ->where('stages.0.href', '/mahasiswa/seminar-proposal')
            ->where('stageAccess.sempro', true)
        );

        $jadwalResponse = $this->get('/mahasiswa/jadwal-sidang');
        $jadwalResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/JadwalSidang')
            ->where('resumeProgress.isRequirementMet', true)
        );
    }

    public function test_mahasiswa_cannot_upload_invalid_or_oversized_resume(): void
    {
        Storage::fake('local');

        $invalidTypeResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('malware.txt', 50, 'text/plain'),
        ]);
        $invalidTypeResponse->assertSessionHasErrors('resume_file');

        $oversizedResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
        ]);
        $oversizedResponse->assertSessionHasErrors('resume_file');

        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_can_upload_resume_without_2x24_hour_deadline(): void
    {
        Storage::fake('local');

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 3,
            'defense_label' => 'Nadia Putri',
            'resume_file' => UploadedFile::fake()->create('resume-fleksibel.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');
        $this->assertCount(1, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_cannot_submit_resume_for_own_defense_schedule(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa(['nim' => '2300001']);

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('resume-sendiri.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHasErrors('defense_session_id');
        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_can_download_resume_template(): void
    {
        $response = $this->get('/mahasiswa/resume-kehadiran/template');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $response->assertHeader('Content-Disposition', 'attachment; filename="Template-Resume-Kehadiran-Sidang-RPL.docx"');
        $this->assertStringStartsWith('PK', (string) $response->getContent());
    }

    public function test_mahasiswa_seminar_proposal_page_renders_successfully(): void
    {
        $lockedResponse = $this->get('/mahasiswa/seminar-proposal');
        $lockedResponse->assertRedirect('/mahasiswa/beranda');
        $lockedResponse->assertSessionHas('warning');

        $response = $this->withSession([
            'attendance_resumes' => [
                [
                    'id' => 'sample-approved-2',
                    'defenseSessionId' => 1,
                    'defenseLabel' => 'Rafa Gyieza',
                    'fileName' => 'resume-2.pdf',
                    'fileSizeLabel' => '300 KB',
                    'uploadedAt' => '12 Mei 2025, 15:00 WIB',
                    'status' => 'approved',
                    'reviewerNote' => null,
                ],
            ],
        ])->get('/mahasiswa/seminar-proposal');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/SeminarProposal/Index')
            ->has('student')
            ->has('resumeProgress')
            ->has('thesisTracks', 3)
            ->has('statusData.steps', 5)
            ->has('statusData.examiners', 2)
            ->has('statusData.schedule')
            ->has('statusData.assignedExaminers')
        );
    }

    public function test_mahasiswa_cannot_submit_sempro_when_resume_requirement_not_met(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->from('/mahasiswa/seminar-proposal')->post('/mahasiswa/seminar-proposal', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang RPL UPI',
            'thesis_track' => 'Jalur Skripsi',
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
        ]);

        $response->assertRedirect('/mahasiswa/seminar-proposal');
        $response->assertSessionHasErrors('resume');
        $this->assertCount(0, Storage::disk('local')->files('sempro'));
    }

    public function test_mahasiswa_can_submit_sempro_after_meeting_2_resumes(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $this->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('resume-2.pdf', 300, 'application/pdf'),
        ]);

        $response = $this->post('/mahasiswa/seminar-proposal', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang RPL UPI',
            'thesis_track' => 'Jalur Skripsi',
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
        ]);

        $response->assertRedirect('/mahasiswa/seminar-proposal?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(3, Storage::disk('local')->files('sempro'));
    }

    public function test_mahasiswa_sempro_document_download_enforces_allowlist(): void
    {
        $okResponse = $this->get('/mahasiswa/seminar-proposal/dokumen/kartu-bimbingan');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Template_Kartu_Bimbingan.docx"');

        $evalResponse = $this->get('/mahasiswa/seminar-proposal/dokumen/hasil-evaluasi');
        $evalResponse->assertStatus(200);
        $evalResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $evalResponse->assertHeader('Content-Disposition', 'attachment; filename="Hasil_Evaluasi_Seminar_Proposal.docx"');

        $badResponse = $this->get('/mahasiswa/seminar-proposal/dokumen/../../.env');
        $badResponse->assertStatus(404);
    }

    public function test_mahasiswa_can_upload_sempro_revision_pdf(): void
    {
        Storage::fake('local');

        $response = $this->post('/mahasiswa/seminar-proposal/perbaikan', [
            'revision_file' => UploadedFile::fake()->create('Proposal_fiks.pdf', 1024, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/seminar-proposal?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(1, Storage::disk('local')->files('sempro/revisions'));
    }

    public function test_bimbingan_page_renders_and_unlocks_after_sempro(): void
    {
        $initialHome = $this->get('/mahasiswa/beranda');
        $initialHome->assertInertia(fn (Assert $page) => $page
            ->where('stageAccess.bimbingan', false)
        );

        $lockedBimbingan = $this->get('/mahasiswa/bimbingan');
        $lockedBimbingan->assertRedirect('/mahasiswa/beranda');
        $lockedBimbingan->assertSessionHas('warning');

        $unlockedHome = $this->withSession([
            'sempro_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/beranda');
        $unlockedHome->assertInertia(fn (Assert $page) => $page
            ->where('stageAccess.bimbingan', true)
            ->where('stageAccess.kelayakan', true)
        );

        $bimbinganPage = $this->withSession([
            'sempro_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/bimbingan');
        $bimbinganPage->assertStatus(200);
        $bimbinganPage->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Bimbingan/Index')
            ->where('guidanceSummary.p1Count', 8)
            ->where('guidanceSummary.p2Count', 8)
            ->where('guidanceSummary.isRequirementMet', true)
        );
    }

    public function test_mahasiswa_can_add_bimbingan_session(): void
    {
        $response = $this->post('/mahasiswa/bimbingan', [
            'supervisor_slot' => 1,
            'session_date' => '2025-06-01',
            'topic' => 'Konsultasi hasil implementasi halaman Bimbingan',
            'notes' => 'Lanjutkan ke Sidang Kelayakan.',
        ]);

        $response->assertRedirect('/mahasiswa/bimbingan');
        $response->assertSessionHas('success');

        $page = $this->withSession([
            'sempro_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/bimbingan');
        $page->assertInertia(fn (Assert $page) => $page
            ->where('guidanceSummary.p1Count', 9)
        );

        $cardDownload = $this->get('/mahasiswa/bimbingan/kartu-bimbingan');
        $cardDownload->assertStatus(200);
        $cardDownload->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $cardDownload->getContent());
    }

    public function test_sidang_kelayakan_page_renders_for_mahasiswa(): void
    {
        $lockedResponse = $this->get('/mahasiswa/sidang-kelayakan');
        $lockedResponse->assertRedirect('/mahasiswa/beranda');
        $lockedResponse->assertSessionHas('warning');

        $response = $this->withSession([
            'sempro_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/sidang-kelayakan');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/SidangKelayakan/Index')
            ->has('student')
            ->has('requirements', 4)
            ->has('statusData.steps', 5)
            ->has('statusData.examiners', 3)
            ->has('statusData.downloads', 3)
            ->where('semproCompleted', true)
        );
    }

    public function test_sidang_kelayakan_submission_requires_sempro_registration(): void
    {
        Storage::fake('local');

        $response = $this->from('/mahasiswa/sidang-kelayakan')->post('/mahasiswa/sidang-kelayakan', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            'draft_file' => UploadedFile::fake()->create('draft.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'guidance_card_file' => UploadedFile::fake()->create('kartu-bimbingan.pdf', 512, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-kelayakan');
        $response->assertSessionHasErrors('sempro');
        $this->assertCount(0, Storage::disk('local')->files('kelayakan'));
    }

    public function test_sidang_kelayakan_requires_8_guidance_sessions(): void
    {
        Storage::fake('local');

        $response = $this->withSession([
            'sempro_registration' => ['title' => 'Sistem Informasi Sidang'],
            'guidance_sessions_override' => [],
        ])->from('/mahasiswa/sidang-kelayakan')->post('/mahasiswa/sidang-kelayakan', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            'draft_file' => UploadedFile::fake()->create('draft.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'guidance_card_file' => UploadedFile::fake()->create('kartu-bimbingan.pdf', 512, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-kelayakan');
        $response->assertSessionHasErrors('bimbingan');
        $this->assertCount(0, Storage::disk('local')->files('kelayakan'));
    }

    public function test_sidang_kelayakan_submission_stores_four_pdfs_and_redirects_to_status(): void
    {
        Storage::fake('local');

        $response = $this->withSession([
            'sempro_registration' => [
                'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
                'researchField' => 'Rekayasa Perangkat Lunak & Web',
            ],
        ])->post('/mahasiswa/sidang-kelayakan', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            'draft_file' => UploadedFile::fake()->create('draft.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'guidance_card_file' => UploadedFile::fake()->create('kartu-bimbingan.pdf', 512, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transkrip.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-kelayakan?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(4, Storage::disk('local')->files('kelayakan'));

        $berandaResponse = $this->get('/mahasiswa/beranda');
        $berandaResponse->assertStatus(200);
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->where('stages.1.status', 'in_progress')
            ->where('stages.1.href', '/mahasiswa/sidang-kelayakan')
            ->where('stageAccess.kelayakan', true)
        );
    }

    public function test_sidang_kelayakan_revision_upload(): void
    {
        Storage::fake('local');

        $response = $this->post('/mahasiswa/sidang-kelayakan/perbaikan', [
            'revision_file' => UploadedFile::fake()->create('Skripsi_fiks.pdf', 1024, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-kelayakan?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(1, Storage::disk('local')->files('kelayakan/revisions'));
    }

    public function test_sidang_kelayakan_document_download_enforces_allowlist(): void
    {
        $okResponse = $this->get('/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-1');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Revisi_Kelayakan_Penguji_1.docx"');

        $badResponse = $this->get('/mahasiswa/sidang-kelayakan/dokumen/invalid-file');
        $badResponse->assertStatus(404);
    }

    public function test_sidang_akhir_page_renders_for_mahasiswa(): void
    {
        $lockedResponse = $this->get('/mahasiswa/sidang-akhir');
        $lockedResponse->assertRedirect('/mahasiswa/beranda');
        $lockedResponse->assertSessionHas('warning');

        $response = $this->withSession([
            'kelayakan_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/sidang-akhir');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/SidangAkhir/Index')
            ->has('student')
            ->has('requirements', 3)
            ->has('statusData.steps', 5)
            ->has('statusData.examiners', 3)
            ->has('statusData.downloads', 3)
            ->where('kelayakanCompleted', true)
        );
    }

    public function test_sidang_akhir_submission_requires_kelayakan_registration(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->from('/mahasiswa/sidang-akhir')->post('/mahasiswa/sidang-akhir', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            'draft_file' => UploadedFile::fake()->create('skripsi.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot_file' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
            'akmawa_doc_file' => UploadedFile::fake()->createWithContent('akmawa.png', $pngBytes),
            'revision_form_file' => UploadedFile::fake()->create('form-revisi.pdf', 256, 'application/pdf'),
            'ptesol_file' => UploadedFile::fake()->create('ptesol.pdf', 256, 'application/pdf'),
            'competency_file' => UploadedFile::fake()->create('kompetensi.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-akhir');
        $response->assertSessionHasErrors('kelayakan');
        $this->assertCount(0, Storage::disk('local')->files('sidang-akhir'));
    }

    public function test_sidang_akhir_submission_stores_seven_files_and_redirects_to_status(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->withSession([
            'kelayakan_registration' => [
                'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            ],
        ])->post('/mahasiswa/sidang-akhir', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang Tugas Akhir RPL',
            'draft_file' => UploadedFile::fake()->create('skripsi.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot_file' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
            'akmawa_doc_file' => UploadedFile::fake()->createWithContent('akmawa.png', $pngBytes),
            'revision_form_file' => UploadedFile::fake()->create('form-revisi.pdf', 256, 'application/pdf'),
            'ptesol_file' => UploadedFile::fake()->create('ptesol.pdf', 256, 'application/pdf'),
            'competency_file' => UploadedFile::fake()->create('kompetensi.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/sidang-akhir?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(7, Storage::disk('local')->files('sidang-akhir'));

        $berandaResponse = $this->get('/mahasiswa/beranda');
        $berandaResponse->assertStatus(200);
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->where('stages.2.status', 'in_progress')
            ->where('stages.2.href', '/mahasiswa/sidang-akhir')
            ->where('stageAccess.sidang-akhir', true)
        );
    }

    public function test_sidang_akhir_revision_confirmation_and_document_allowlist(): void
    {
        Storage::fake('local');

        $revisionResponse = $this->post('/mahasiswa/sidang-akhir/perbaikan', [
            'revision_file' => UploadedFile::fake()->create('Skripsi_Final.pdf', 1024, 'application/pdf'),
        ]);
        $revisionResponse->assertRedirect('/mahasiswa/sidang-akhir?tab=status');
        $revisionResponse->assertSessionHas('success');
        $this->assertCount(1, Storage::disk('local')->files('sidang-akhir/revisions'));

        $okResponse = $this->get('/mahasiswa/sidang-akhir/dokumen/revisi-penguji-1');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Revisi_Sidang_Akhir_Penguji_1.docx"');

        $badResponse = $this->get('/mahasiswa/sidang-akhir/dokumen/invalid-file');
        $badResponse->assertStatus(404);
    }

    public function test_yudisium_page_renders_for_mahasiswa(): void
    {
        $lockedResponse = $this->get('/mahasiswa/yudisium');
        $lockedResponse->assertRedirect('/mahasiswa/beranda');
        $lockedResponse->assertSessionHas('warning');

        $response = $this->withSession([
            'sidang_akhir_registration' => ['title' => 'Sistem Informasi Pengelolaan Sidang'],
        ])->get('/mahasiswa/yudisium');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Yudisium/Index')
            ->has('student')
            ->has('requirements', 3)
            ->has('statusData.steps', 4)
            ->has('statusData.yudisiumSchedule')
            ->where('sidangAkhirCompleted', true)
        );
    }

    public function test_yudisium_submission_requires_sidang_akhir_registration(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->from('/mahasiswa/yudisium')->post('/mahasiswa/yudisium', [
            'git_repo_url' => 'https://github.com/Sistem-Informasi-RPL-UPI/Sinergo-Modul-Sidang',
            'declaration_accepted' => '1',
            'final_thesis_file' => UploadedFile::fake()->create('naskah-final.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin-skripsi.pdf', 512, 'application/pdf'),
            'repository_receipt_file' => UploadedFile::fake()->createWithContent('repositori.png', $pngBytes),
            'revision_form_file' => UploadedFile::fake()->create('form-revisi.pdf', 256, 'application/pdf'),
            'ieee_article_file' => UploadedFile::fake()->create('artikel-ieee.pdf', 256, 'application/pdf'),
            'article_submit_proof_file' => UploadedFile::fake()->create('bukti-submit.pdf', 256, 'application/pdf'),
            'linkedin_screenshot_file' => UploadedFile::fake()->createWithContent('linkedin.png', $pngBytes),
            'library_handover_photo_file' => UploadedFile::fake()->createWithContent('foto-perpus.png', $pngBytes),
            'alumni_donation_proof_file' => UploadedFile::fake()->createWithContent('donasi-qris.png', $pngBytes),
        ]);

        $response->assertRedirect('/mahasiswa/yudisium');
        $response->assertSessionHasErrors('sidang_akhir');
        $this->assertCount(0, Storage::disk('local')->files('yudisium'));
    }

    public function test_yudisium_submission_stores_partner_required_files_and_redirects_to_status(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->withSession([
            'sidang_akhir_registration' => [
                'title' => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
            ],
        ])->post('/mahasiswa/yudisium', [
            'git_repo_url' => 'https://github.com/Sistem-Informasi-RPL-UPI/Sinergo-Modul-Sidang',
            'declaration_accepted' => '1',
            'final_thesis_file' => UploadedFile::fake()->create('naskah-final.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin-skripsi.pdf', 512, 'application/pdf'),
            'repository_receipt_file' => UploadedFile::fake()->createWithContent('repositori.png', $pngBytes),
            'revision_form_file' => UploadedFile::fake()->create('form-revisi.pdf', 256, 'application/pdf'),
            'ieee_article_file' => UploadedFile::fake()->create('artikel-ieee.pdf', 256, 'application/pdf'),
            'article_submit_proof_file' => UploadedFile::fake()->create('bukti-submit.pdf', 256, 'application/pdf'),
            'linkedin_screenshot_file' => UploadedFile::fake()->createWithContent('linkedin.png', $pngBytes),
            'library_handover_photo_file' => UploadedFile::fake()->createWithContent('foto-perpus.png', $pngBytes),
            'alumni_donation_proof_file' => UploadedFile::fake()->createWithContent('donasi-qris.png', $pngBytes),
        ]);

        $response->assertRedirect('/mahasiswa/yudisium?tab=status');
        $response->assertSessionHas('success');
        $this->assertCount(9, Storage::disk('local')->files('yudisium'));

        $berandaResponse = $this->get('/mahasiswa/beranda');
        $berandaResponse->assertStatus(200);
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->where('stages.3.status', 'in_progress')
            ->where('stages.3.href', '/mahasiswa/yudisium')
            ->where('stageAccess.yudisium', true)
        );
    }

    public function test_yudisium_accepts_source_code_zip_without_git_repo_url(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $response = $this->withSession([
            'sidang_akhir_registration' => [
                'title' => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
            ],
        ])->post('/mahasiswa/yudisium', [
            'git_repo_url' => '',
            'source_code_zip' => UploadedFile::fake()->create('source-code.zip', 1024, 'application/zip'),
            'declaration_accepted' => '1',
            'final_thesis_file' => UploadedFile::fake()->create('naskah-final.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin-skripsi.pdf', 512, 'application/pdf'),
            'repository_receipt_file' => UploadedFile::fake()->createWithContent('repositori.png', $pngBytes),
            'revision_form_file' => UploadedFile::fake()->create('form-revisi.pdf', 256, 'application/pdf'),
            'ieee_article_file' => UploadedFile::fake()->create('artikel-ieee.pdf', 256, 'application/pdf'),
            'article_submit_proof_file' => UploadedFile::fake()->create('bukti-submit.pdf', 256, 'application/pdf'),
            'linkedin_screenshot_file' => UploadedFile::fake()->createWithContent('linkedin.png', $pngBytes),
            'library_handover_photo_file' => UploadedFile::fake()->createWithContent('foto-perpus.png', $pngBytes),
            'alumni_donation_proof_file' => UploadedFile::fake()->createWithContent('donasi-qris.png', $pngBytes),
        ]);

        $response->assertRedirect('/mahasiswa/yudisium?tab=status');
        $response->assertSessionHasNoErrors();
        $this->assertCount(10, Storage::disk('local')->files('yudisium'));
    }

    public function test_yudisium_document_download_enforces_allowlist(): void
    {
        $sklResponse = $this->get('/mahasiswa/yudisium/dokumen/skl-sementara');
        $sklResponse->assertStatus(200);
        $sklResponse->assertHeader('Content-Disposition', 'attachment; filename="SKL_Sementara_Yudisium_RPL.rtf"');

        $guideResponse = $this->get('/mahasiswa/yudisium/dokumen/panduan-wisuda');
        $guideResponse->assertStatus(200);
        $guideResponse->assertHeader('Content-Disposition', 'attachment; filename="Panduan_Teknis_Wisuda_UPI.rtf"');

        $badResponse = $this->get('/mahasiswa/yudisium/dokumen/invalid-file');
        $badResponse->assertStatus(404);
    }
}
