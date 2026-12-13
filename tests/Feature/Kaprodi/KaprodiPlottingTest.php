<?php

namespace Tests\Feature\Kaprodi;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiPlottingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsKaprodi();
    }

    public function test_kaprodi_plotting_page_renders_and_filters_by_stage(): void
    {
        $response = $this->get('/kaprodi/plotting');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Plotting/Index')
            ->has('items', 6)
            ->has('lecturerLoads', 6)
        );

        $semproOnly = $this->get('/kaprodi/plotting?stage=sempro');
        $semproOnly->assertStatus(200);
        $semproOnly->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Plotting/Index')
            ->has('items', 2)
            ->where('stage', 'sempro')
        );
    }

    public function test_kaprodi_prevents_supervisor_or_duplicate_examiner_and_allows_valid_plotting(): void
    {
        // Nadia (sempro-2300101) has supervisors: Dr. Hendra Wijaya, M.T. & Rina Fitriyani, M.Kom.
        $verifyResponse = $this->post('/kaprodi/plotting/sempro/2300101/verifikasi', [
            'decision' => 'approved',
            'note' => 'Dokumen lengkap dan Turnitin 11% memenuhi syarat.',
        ]);
        $verifyResponse->assertRedirect('/kaprodi/plotting?stage=sempro');

        $supervisorConflict = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Dr. Hendra Wijaya, M.T.',
                'examiner_2' => 'Yulia Retnowati, S.Pd., M.T.',
            ]);
        $supervisorConflict->assertRedirect('/kaprodi/plotting?stage=sempro');
        $supervisorConflict->assertSessionHasErrors('examiners');

        $duplicateConflict = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
                'examiner_2' => 'Yulia Retnowati, S.Pd., M.T.',
            ]);
        $duplicateConflict->assertRedirect('/kaprodi/plotting?stage=sempro');
        $duplicateConflict->assertSessionHasErrors('examiners');

        $validAssign = $this->post('/kaprodi/plotting/sempro/2300101/penguji', [
            'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
            'examiner_2' => 'Fajar Nugroho, M.Kom.',
        ]);
        $validAssign->assertRedirect('/kaprodi/plotting?stage=sempro');
        $validAssign->assertSessionHas('success');

        $afterAssign = $this->get('/kaprodi/plotting?stage=sempro');
        $afterAssign->assertInertia(fn (Assert $page) => $page
            ->where('items.0.status', 'plotted')
            ->where('items.0.examiners.0', 'Yulia Retnowati, S.Pd., M.T.')
            ->where('items.0.examiners.1', 'Fajar Nugroho, M.Kom.')
        );
    }

    public function test_kaprodi_can_assign_distinct_supervisors_and_sk_number_for_sempro(): void
    {
        $duplicateSupervisors = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300108/pembimbing', [
                'supervisor_1' => 'Andreas, S.Pd., M.T.',
                'supervisor_2' => 'Andreas, S.Pd., M.T.',
                'sk_number' => 'SK/468/UN40.C7/KM/2025',
            ]);
        $duplicateSupervisors->assertRedirect('/kaprodi/plotting?stage=sempro');
        $duplicateSupervisors->assertSessionHasErrors('supervisors');

        $validAssign = $this->post('/kaprodi/plotting/sempro/2300108/pembimbing', [
            'supervisor_1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor_2' => 'Siti Aminah, S.T., M.T.',
            'sk_number' => 'SK/468/UN40.C7/KM/2025',
        ]);
        $validAssign->assertRedirect('/kaprodi/plotting?stage=sempro');
        $validAssign->assertSessionHas('success');

        $afterAssign = $this->get('/kaprodi/plotting?stage=sempro');
        $afterAssign->assertInertia(fn (Assert $page) => $page
            ->where('items.1.supervisors.0', 'Dr. Hendra Wijaya, M.T.')
            ->where('items.1.supervisors.1', 'Siti Aminah, S.T., M.T.')
            ->where('items.1.supervisorSkNumber', 'SK/468/UN40.C7/KM/2025')
        );
    }

    public function test_kaprodi_blocks_verification_and_examiner_revision_after_evaluation_or_completion(): void
    {
        // kelayakan-2300010 berstatus 'scheduled': verifikasi ulang ditolak, tetapi revisi penguji (sebelum ada nilai) diizinkan.
        $this->from('/kaprodi/plotting?stage=kelayakan')
            ->post('/kaprodi/plotting/kelayakan/2300010/verifikasi', [
                'decision' => 'rejected',
                'note' => 'Mencoba ubah verifikasi setelah terjadwal.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=kelayakan')
            ->assertSessionHasErrors('verification');

        // sempro-2300101 berstatus 'pending_verification': tidak boleh plot sebelum berkas disetujui.
        $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
                'examiner_2' => 'Fajar Nugroho, M.Kom.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=sempro')
            ->assertSessionHasErrors('examiners');

        // Setelah verifikasi & plotting awal ('plotted'), revisi penguji masih diizinkan sebelum ada nilai.
        $this->post('/kaprodi/plotting/sempro/2300101/verifikasi', [
            'decision' => 'approved',
            'note' => 'Berkas memenuhi syarat.',
        ])->assertRedirect('/kaprodi/plotting?stage=sempro');

        $this->post('/kaprodi/plotting/sempro/2300101/penguji', [
            'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
            'examiner_2' => 'Fajar Nugroho, M.Kom.',
        ])->assertSessionHas('success');

        $this->post('/kaprodi/plotting/sempro/2300101/penguji', [
            'examiner_1' => 'Andreas, S.Pd., M.T.',
            'examiner_2' => 'Siti Aminah, S.T., M.T.',
        ])->assertSessionHas('success');

        // Simulasikan sudah ada penilaian penguji yang terkunci (hasEvaluations = true) & status completed.
        $items = session('kaprodi_plotting_items');
        foreach ($items as &$item) {
            if ($item['nim'] === '2300101' && $item['stage'] === 'sempro') {
                $item['hasEvaluations'] = true;
            }
            if ($item['nim'] === '2300108' && $item['stage'] === 'sempro') {
                $item['status'] = 'completed';
            }
        }
        unset($item);

        $this->withSession(['kaprodi_plotting_items' => $items])
            ->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
                'examiner_2' => 'Fajar Nugroho, M.Kom.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=sempro')
            ->assertSessionHasErrors('examiners');

        $this->withSession(['kaprodi_plotting_items' => $items])
            ->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/verifikasi', [
                'decision' => 'rejected',
                'note' => 'Mencoba revisi verifikasi setelah ada penilaian.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=sempro')
            ->assertSessionHasErrors('verification');

        $this->withSession(['kaprodi_plotting_items' => $items])
            ->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300108/verifikasi', [
                'decision' => 'rejected',
                'note' => 'Mencoba verifikasi ulang setelah tahap completed.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=sempro')
            ->assertSessionHasErrors('verification');

        $this->withSession(['kaprodi_plotting_items' => $items])
            ->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300108/penguji', [
                'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
                'examiner_2' => 'Fajar Nugroho, M.Kom.',
            ])
            ->assertRedirect('/kaprodi/plotting?stage=sempro')
            ->assertSessionHasErrors('examiners');
    }

    public function test_kaprodi_can_view_and_download_plotting_registration_documents(): void
    {
        $docResponse = $this->get('/kaprodi/plotting/sempro/2300101/dokumen/doc-0');
        $docResponse->assertStatus(200);
        $docResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $inlineResponse = $this->get('/kaprodi/plotting/sempro/2300101/dokumen/doc-0?inline=1');
        $inlineResponse->assertStatus(200);

        $missingResponse = $this->get('/kaprodi/plotting/sempro/2300101/dokumen/not-found');
        $missingResponse->assertStatus(404);
    }
}
