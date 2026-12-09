<?php

namespace Tests\Feature\Dosen;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DosenSemproTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsDosen();
    }

    public function test_dosen_sempro_list_and_empty_state_render_correctly(): void
    {
        $response = $this->get('/dosen/pengujian/seminar-proposal');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SeminarProposal/Index')
            ->has('assignments', 3)
            ->where('isEmptyState', false)
        );

        $emptyResponse = $this->get('/dosen/pengujian/seminar-proposal?empty=1');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SeminarProposal/Index')
            ->has('assignments', 0)
            ->where('isEmptyState', true)
        );
    }

    public function test_dosen_can_submit_sempro_evaluation_and_verify_revision(): void
    {
        $submitResponse = $this->post('/dosen/pengujian/seminar-proposal/2300010/nilai', [
            'relevance' => 80,
            'problem_analysis' => 90,
            'literature_gap' => 80,
            'methodology' => 88,
            'writing_quality' => 90,
            'note' => 'Perkuat justifikasi kuantisasi model TensorRT dan skenario pengujian latency.',
            'decision' => 'pass_with_revision',
        ]);

        $submitResponse->assertRedirect('/dosen/pengujian/seminar-proposal/2300010');
        $submitResponse->assertSessionHas('success');

        $detailResponse = $this->get('/dosen/pengujian/seminar-proposal/2300010');
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SeminarProposal/Show')
            ->where('assignment.finalScore', 86)
            ->where('assignment.status', 'awaiting_revision')
        );

        $verifyResponse = $this->post('/dosen/pengujian/seminar-proposal/2300010/verifikasi-revisi', [
            'decision' => 'approved',
            'lecturer_feedback' => 'Revisi proposal lengkap dan disetujui.',
        ]);

        $verifyResponse->assertRedirect('/dosen/pengujian/seminar-proposal/2300010');
        $verifyResponse->assertSessionHas('success');

        $afterVerify = $this->get('/dosen/pengujian/seminar-proposal/2300010');
        $afterVerify->assertInertia(fn (Assert $page) => $page
            ->where('assignment.status', 'completed')
            ->where('assignment.revision.verificationStatus', 'approved')
        );
    }

    public function test_dosen_sempro_document_download_enforces_allowlist(): void
    {
        $okResponse = $this->get('/dosen/pengujian/seminar-proposal/2300010/dokumen/proposal');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Proposal_Bagas_2300010.rtf"');

        $badResponse = $this->get('/dosen/pengujian/seminar-proposal/2300010/dokumen/invalid');
        $badResponse->assertStatus(404);
    }

    public function test_dosen_sempro_validation_returns_clear_errors_and_accepts_5_char_note(): void
    {
        $invalidResponse = $this->from('/dosen/pengujian/seminar-proposal/2300010')
            ->post('/dosen/pengujian/seminar-proposal/2300010/nilai', [
                'relevance' => 85,
                'problem_analysis' => 85,
                'literature_gap' => 85,
                'methodology' => 85,
                'writing_quality' => '',
                'note' => 'Oke',
                'decision' => '',
            ]);

        $invalidResponse->assertRedirect('/dosen/pengujian/seminar-proposal/2300010');
        $invalidResponse->assertSessionHasErrors([
            'writing_quality',
            'note',
            'decision',
        ]);

        $validShortNoteResponse = $this->post('/dosen/pengujian/seminar-proposal/2300010/nilai', [
            'relevance' => 85,
            'problem_analysis' => 85,
            'literature_gap' => 85,
            'methodology' => 85,
            'writing_quality' => 85,
            'note' => 'Baik.',
            'decision' => 'pass_no_revision',
        ]);

        $validShortNoteResponse->assertRedirect('/dosen/pengujian/seminar-proposal/2300010');
        $validShortNoteResponse->assertSessionHasNoErrors();
        $validShortNoteResponse->assertSessionHas('success');
    }
}
