<?php

namespace Tests\Feature\Kaprodi;

use App\Models\ThesisProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiStudentManagementTest extends TestCase
{
    public function test_only_kaprodi_can_access_student_management(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/kaprodi/mahasiswa')->assertStatus(403);
        $this->post('/kaprodi/mahasiswa/2201234/penempatan', [])->assertStatus(403);

        $this->actingAsDosen();
        $this->get('/kaprodi/mahasiswa')->assertStatus(403);

        $this->actingAsKaprodi();
        $this->get('/kaprodi/mahasiswa')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kaprodi/Mahasiswa/Index')
                ->has('students', 2)
                ->where('summary.totalStudents', 2)
            );
    }

    public function test_kaprodi_can_filter_and_update_student_fast_track_placement(): void
    {
        $this->actingAsKaprodi();

        $this->get('/kaprodi/mahasiswa?filter=fast_track')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kaprodi/Mahasiswa/Index')
                ->has('students', 1)
                ->where('students.0.nim', '2201234')
            );

        $sameSupervisor = $this->from('/kaprodi/mahasiswa')->post('/kaprodi/mahasiswa/2300010/penempatan', [
            'fast_track_stage' => 'sidang-akhir',
            'supervisor_1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor_2' => 'Dr. Hendra Wijaya, M.T.',
        ]);
        $sameSupervisor->assertRedirect('/kaprodi/mahasiswa');
        $sameSupervisor->assertSessionHasErrors('supervisor_2');

        $invalidStage = $this->from('/kaprodi/mahasiswa')->post('/kaprodi/mahasiswa/2300010/penempatan', [
            'fast_track_stage' => 'tahap-ilegal',
        ]);
        $invalidStage->assertRedirect('/kaprodi/mahasiswa');
        $invalidStage->assertSessionHasErrors('fast_track_stage');

        $validPlacement = $this->post('/kaprodi/mahasiswa/2300010/penempatan', [
            'fast_track_stage' => 'sidang-akhir',
            'fast_track_note' => 'Migrasi angkatan 2022: Sempro & Kelayakan lulus sebelum peluncuran.',
            'title' => 'Sistem Deteksi Anomali Jaringan Berbasis Flow',
            'supervisor_1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor_2' => 'Rina Fitriyani, M.Kom.',
            'supervisor_sk_number' => 'SK/499/UN40.C7/2026',
        ]);
        $validPlacement->assertRedirect('/kaprodi/mahasiswa');
        $validPlacement->assertSessionHas('success');

        $this->get('/kaprodi/mahasiswa?filter=fast_track&q=2300010')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('students', 1)
                ->where('students.0.fastTrackStage', 'sidang-akhir')
                ->where('students.0.supervisor1', 'Dr. Hendra Wijaya, M.T.')
                ->where('students.0.supervisor2', 'Rina Fitriyani, M.Kom.')
                ->where('students.0.supervisorSkNumber', 'SK/499/UN40.C7/2026')
            );
    }

    public function test_mahasiswa_fast_track_unlocks_target_stage_and_supports_parallel_legacy_archive(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        // Tanpa fast-track: Sidang Akhir masih terkunci
        $this->get('/mahasiswa/sidang-akhir')->assertRedirect('/mahasiswa/beranda');

        // Aktifkan fast-track ke Sidang Akhir di sesi mahasiswa
        $this->withSession([
            'mahasiswa_fast_track' => [
                'stage' => 'sidang-akhir',
                'note' => 'Angkatan 2022 — Sempro & Kelayakan lulus sebelum peluncuran.',
                'title' => 'Sistem Deteksi Anomali Lalu Lintas Jaringan Kampus Berbasis Flow',
                'archives' => [],
            ],
        ]);

        $this->get('/mahasiswa/beranda')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/Beranda')
                ->where('stages.0.status', 'completed')
                ->where('stages.1.status', 'completed')
                ->where('stages.2.status', 'available')
                ->where('stages.3.status', 'locked')
            );

        $this->get('/mahasiswa/sidang-akhir')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/SidangAkhir/Index')
                ->where('kelayakanCompleted', true)
                ->where('prefilledTitle', 'Sistem Deteksi Anomali Lalu Lintas Jaringan Kampus Berbasis Flow')
                ->where('legacyArchive.isBypassed', false)
            );

        $this->get('/mahasiswa/seminar-proposal')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('legacyArchive.isBypassed', true)
            );

        // Tahap target (sidang-akhir) tidak berada pada status arsip migrasi sehingga ditolak
        $this->post('/mahasiswa/arsip-migrasi/sidang-akhir', [
            'archive_file' => UploadedFile::fake()->create('arsip.zip', 128, 'application/zip'),
        ])->assertStatus(403);

        // Format PDF pada arsip migrasi harus ditolak (wajib .zip)
        $this->from('/mahasiswa/seminar-proposal')->post('/mahasiswa/arsip-migrasi/sempro', [
            'archive_file' => UploadedFile::fake()->create('Arsip_Sempro_Rizky.pdf', 512, 'application/pdf'),
        ])->assertSessionHasErrors('archive_file');

        // Unggah arsip migrasi tahap Seminar Proposal (.zip) berhasil
        $uploadResponse = $this->from('/mahasiswa/seminar-proposal')->post('/mahasiswa/arsip-migrasi/sempro', [
            'archive_file' => UploadedFile::fake()->create('Arsip_Sempro_Rizky.zip', 512, 'application/zip'),
            'note' => 'Gabungan proposal final dan berita acara sempro lama.',
        ]);
        $uploadResponse->assertRedirect('/mahasiswa/seminar-proposal');
        $uploadResponse->assertSessionHas('success');
        $this->assertCount(1, Storage::disk('local')->files('legacy-archives/sempro'));

        $this->get('/mahasiswa/arsip-migrasi/sempro/unduh')
            ->assertStatus(200)
            ->assertHeader('Content-Disposition', 'attachment; filename=Arsip_Sempro_Rizky.zip');
    }

    public function test_thesis_project_stage_rank_ordering(): void
    {
        $this->assertSame(0, ThesisProject::stageRank(null));
        $this->assertSame(1, ThesisProject::stageRank('sempro'));
        $this->assertSame(2, ThesisProject::stageRank('kelayakan'));
        $this->assertSame(3, ThesisProject::stageRank('sidang-akhir'));
        $this->assertSame(4, ThesisProject::stageRank('yudisium'));
    }
}
