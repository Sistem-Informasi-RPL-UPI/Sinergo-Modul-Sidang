<?php

namespace Tests\Feature\Dosen;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DosenBimbinganTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsDosen();
    }

    public function test_dosen_bimbingan_list_and_empty_state_render_correctly(): void
    {
        $response = $this->get('/dosen/bimbingan');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Bimbingan/Index')
            ->has('students', 3)
            ->where('isEmptyState', false)
        );

        $emptyResponse = $this->get('/dosen/bimbingan?empty=1');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Bimbingan/Index')
            ->has('students', 0)
            ->where('isEmptyState', true)
        );
    }

    public function test_dosen_cannot_submit_d04_before_8_sessions_approved_and_succeeds_after_approvals(): void
    {
        $blockedResponse = $this->from('/dosen/bimbingan/2300010')->post('/dosen/bimbingan/2300010/nilai-d04', [
            'discipline_score' => 90,
            'methodology_score' => 88,
            'product_quality_score' => 86,
            'note' => 'Evaluasi awal sebelum 8 sesi.',
        ]);
        $blockedResponse->assertRedirect('/dosen/bimbingan/2300010');
        $blockedResponse->assertSessionHasErrors('sessions');

        foreach ([6, 7, 8] as $sessionNumber) {
            $approveResponse = $this->post("/dosen/bimbingan/2300010/sesi/{$sessionNumber}", [
                'decision' => 'approved',
                'lecturer_note' => "Sesi #{$sessionNumber} telah diverifikasi dan disahkan.",
            ]);
            $approveResponse->assertRedirect('/dosen/bimbingan/2300010');
        }

        $submitResponse = $this->post('/dosen/bimbingan/2300010/nilai-d04', [
            'discipline_score' => 90,
            'methodology_score' => 88,
            'product_quality_score' => 86,
            'note' => 'Seluruh 8 sesi bimbingan telah tuntas dan kualitas produk memuaskan.',
        ]);
        $submitResponse->assertRedirect('/dosen/bimbingan/2300010');
        $submitResponse->assertSessionHas('success');

        $detailResponse = $this->get('/dosen/bimbingan/2300010');
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Bimbingan/Show')
            ->where('student.approvedCount', 8)
            ->where('student.d04Evaluation.finalScore', 87.9)
            ->where('student.d04Evaluation.weightedContribution', 35.16)
        );
    }

    public function test_dosen_can_download_kartu_bimbingan_for_assigned_student(): void
    {
        $okResponse = $this->get('/dosen/bimbingan/2300010/kartu-bimbingan');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Bagas_Kartu_Bimbingan.docx"');

        $missingResponse = $this->get('/dosen/bimbingan/9999999/kartu-bimbingan');
        $missingResponse->assertStatus(404);
    }

    public function test_dosen_pembimbing_can_review_and_download_kelayakan_revision(): void
    {
        $downloadResponse = $this->get('/dosen/bimbingan/2300012/revisi-kelayakan/unduh');
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('Content-Disposition', 'attachment; filename="Perbaikan_Kelayakan_Clarissa_2300012.rtf"');

        $missingRevisionDownload = $this->get('/dosen/bimbingan/2300010/revisi-kelayakan/unduh');
        $missingRevisionDownload->assertStatus(404);

        $approveResponse = $this->post('/dosen/bimbingan/2300012/revisi-kelayakan', [
            'decision' => 'approved',
            'supervisor_feedback' => 'Revisi Sidang Kelayakan telah diperiksa dan disetujui Pembimbing.',
        ]);
        $approveResponse->assertRedirect('/dosen/bimbingan/2300012');
        $approveResponse->assertSessionHas('success');

        $detail = $this->get('/dosen/bimbingan/2300012');
        $detail->assertInertia(fn (Assert $page) => $page
            ->where('student.kelayakanRevision.status', 'approved')
        );

        $formKelayakan = $this->get('/dosen/bimbingan/2300012/form-catatan/kelayakan');
        $formKelayakan->assertStatus(200);
        $formKelayakan->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $formKelayakan->getContent());

        $formAkhir = $this->get('/dosen/bimbingan/2300012/form-catatan/sidang-akhir');
        $formAkhir->assertStatus(200);
        $formAkhir->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $semproRev = $this->post('/dosen/bimbingan/2300012/revisi/sempro', [
            'decision' => 'approved',
        ]);
        $semproRev->assertStatus(404);
    }

    public function test_dosen_can_approve_guidance_session_with_empty_note_and_revision_requires_5_chars(): void
    {
        // Revisi dengan catatan kosong / < 5 karakter wajib ditolak dengan pesan error lecturer_note.
        $this->from('/dosen/bimbingan/2300010')
            ->post('/dosen/bimbingan/2300010/sesi/6', [
                'decision' => 'revision',
                'lecturer_note' => 'Oke',
            ])
            ->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHasErrors('lecturer_note');

        $this->from('/dosen/bimbingan/2300010')
            ->post('/dosen/bimbingan/2300010/sesi/6', [
                'decision' => 'revision',
                'lecturer_note' => '',
            ])
            ->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHasErrors('lecturer_note');

        // Sahkan Sesi tanpa mengisi catatan tetap harus berhasil dengan catatan default.
        $this->from('/dosen/bimbingan/2300010')
            ->post('/dosen/bimbingan/2300010/sesi/6', [
                'decision' => 'approved',
                'lecturer_note' => '',
            ])
            ->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $detail = $this->get('/dosen/bimbingan/2300010');
        $detail->assertInertia(fn (Assert $page) => $page
            ->where('student.sessions.5.status', 'approved')
            ->where('student.sessions.5.lecturerNote', 'Sesi bimbingan disahkan.')
        );
    }

    public function test_dosen_can_approve_all_sessions_at_once_and_scores_enforce_0_to_100(): void
    {
        $this->post('/dosen/bimbingan/2300010/sesi-sahkan-semua')
            ->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHas('success');

        $detail = $this->get('/dosen/bimbingan/2300010');
        $detail->assertInertia(fn (Assert $page) => $page
            ->where('student.approvedCount', 8)
            ->where('student.pendingCount', 0)
        );

        // Nilai negatif / > 100 / non-angka wajib ditolak, desimal diterima.
        $this->from('/dosen/bimbingan/2300010')
            ->post('/dosen/bimbingan/2300010/nilai-d04', [
                'discipline_score' => -5,
                'methodology_score' => 105,
                'product_quality_score' => 'abc',
                'note' => 'Evaluasi pembimbing',
            ])
            ->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHasErrors(['discipline_score', 'methodology_score', 'product_quality_score']);

        $this->post('/dosen/bimbingan/2300010/nilai-d04', [
            'discipline_score' => 88.5,
            'methodology_score' => 86.25,
            'product_quality_score' => 90.0,
            'note' => 'Progres sangat baik.',
        ])->assertRedirect('/dosen/bimbingan/2300010')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }
}
