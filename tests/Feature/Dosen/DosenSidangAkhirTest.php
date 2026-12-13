<?php

namespace Tests\Feature\Dosen;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DosenSidangAkhirTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsDosen();
    }

    public function test_dosen_sidang_akhir_list_and_empty_state_render_correctly(): void
    {
        $response = $this->get('/dosen/pengujian/sidang-akhir');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangAkhir/Index')
            ->has('assignments', 3)
            ->where('isEmptyState', false)
        );

        $emptyResponse = $this->get('/dosen/pengujian/sidang-akhir?empty=1');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangAkhir/Index')
            ->has('assignments', 0)
            ->where('isEmptyState', true)
        );
    }

    public function test_dosen_can_submit_sidang_akhir_evaluation_with_40_60_integration_and_verify_revision(): void
    {
        // Supervisor average for 2300010 is 87.50 (40% = 35.0)
        // Examiner scores: (88 + 86 + 88 + 90) / 4 = 88.0 (60% = 52.8) => integrated 87.80 -> Grade A
        $submitResponse = $this->post('/dosen/pengujian/sidang-akhir/2300010/nilai', [
            'perbaikan_isi' => 88,
            'penyajian' => 86,
            'mempertahankan' => 88,
            'etika_bahasa' => 90,
            'note_tata_tulis' => 'Sesuaikan format abstrak dwibahasa dan rujukan maks 10 tahun.',
            'note_penguasaan_konsep' => 'Jelaskan batasan inferensi quantized ONNX pada perangkat edge.',
            'note_substansi_penelitian' => 'Simpulan sudah menjawab rumusan masalah dengan jelas.',
            'decision' => 'lulus_dengan_perbaikan',
        ]);

        $submitResponse->assertRedirect('/dosen/pengujian/sidang-akhir/2300010');
        $submitResponse->assertSessionHas('success');

        $detailResponse = $this->get('/dosen/pengujian/sidang-akhir/2300010');
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Pengujian/SidangAkhir/Show')
            ->where('assignment.examinerScoreAverage', 88)
            ->where('assignment.integratedFinalScore', 87.8)
            ->where('assignment.gradeLetter', 'A')
            ->where('assignment.status', 'awaiting_revision')
        );

        $verifyResponse = $this->post('/dosen/pengujian/sidang-akhir/2300010/verifikasi-revisi', [
            'decision' => 'approved',
            'lecturer_feedback' => 'Perbaikan final disetujui, siap menuju Yudisium.',
        ]);

        $verifyResponse->assertRedirect('/dosen/pengujian/sidang-akhir/2300010');
        $verifyResponse->assertSessionHas('success');

        $afterVerify = $this->get('/dosen/pengujian/sidang-akhir/2300010');
        $afterVerify->assertInertia(fn (Assert $page) => $page
            ->where('assignment.status', 'completed')
            ->where('assignment.revision.verificationStatus', 'approved')
        );
    }

    public function test_dosen_sidang_akhir_document_download_enforces_allowlist(): void
    {
        $okResponse = $this->get('/dosen/pengujian/sidang-akhir/2300010/dokumen/skripsi');
        $okResponse->assertStatus(200);
        $okResponse->assertHeader('Content-Disposition', 'attachment; filename="Naskah_Final_Bagas_2300010.rtf"');

        $formResponse = $this->get('/dosen/pengujian/sidang-akhir/2300010/dokumen/form-revisi');
        $formResponse->assertStatus(200);
        $formResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->assertStringStartsWith('PK', (string) $formResponse->getContent());

        $badResponse = $this->get('/dosen/pengujian/sidang-akhir/2300010/dokumen/unauthorized');
        $badResponse->assertStatus(404);
    }
}
