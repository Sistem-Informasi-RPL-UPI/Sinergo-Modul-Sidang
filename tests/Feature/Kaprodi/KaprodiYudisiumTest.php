<?php

namespace Tests\Feature\Kaprodi;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiYudisiumTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsKaprodi();
    }

    public function test_kaprodi_yudisium_page_renders_with_applicants(): void
    {
        $response = $this->get('/kaprodi/yudisium');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Yudisium/Index')
            ->has('items', 3)
            ->has('predicates', 3)
        );
    }

    public function test_kaprodi_requires_transcript_verification_before_approving_yudisium_and_generating_skl(): void
    {
        $unverified = $this->from('/kaprodi/yudisium')->post('/kaprodi/yudisium/2300015/sahkan', [
            'transcript_verified' => '',
            'gpa' => 3.85,
            'total_credits' => 146,
            'predicate' => 'Dengan Pujian (Cumlaude)',
            'yudisium_date' => '31 Okt 2025',
            'sk_number' => 'SK/135/UN40.C7/YUD/2025',
        ]);
        $unverified->assertRedirect('/kaprodi/yudisium');
        $unverified->assertSessionHasErrors('transcript_verified');

        $blockedSkDownload = $this->get('/kaprodi/yudisium/2300015/skl');
        $blockedSkDownload->assertStatus(404);

        $approved = $this->post('/kaprodi/yudisium/2300015/sahkan', [
            'transcript_verified' => '1',
            'gpa' => 3.88,
            'total_credits' => 146,
            'predicate' => 'Dengan Pujian (Cumlaude)',
            'yudisium_date' => '31 Okt 2025',
            'sk_number' => 'SK/135/UN40.C7/YUD/2025',
        ]);
        $approved->assertRedirect('/kaprodi/yudisium');
        $approved->assertSessionHas('success');

        $page = $this->get('/kaprodi/yudisium?q=2300015');
        $page->assertInertia(fn (Assert $page) => $page
            ->where('items.0.nim', '2300015')
            ->where('items.0.gpa', '3.88')
            ->where('items.0.totalCredits', 146)
        );

        $sklResponse = $this->get('/kaprodi/yudisium/2300015/skl');
        $sklResponse->assertStatus(200);
        $sklResponse->assertHeader('Content-Disposition', 'attachment; filename="SK_Yudisium_SKL_2300015.rtf"');
    }

    public function test_kaprodi_can_schedule_then_acc_yudisium_and_inspect_documents(): void
    {
        $docResponse = $this->get('/kaprodi/yudisium/2300015/dokumen/doc-0');
        $docResponse->assertStatus(200);
        $docResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $scheduleResponse = $this->post('/kaprodi/yudisium/2300015/jadwalkan', [
            'transcript_verified' => '1',
            'gpa' => 3.88,
            'total_credits' => 146,
            'predicate' => 'Dengan Pujian (Cumlaude)',
            'yudisium_date' => '15 Nov 2025',
            'sk_number' => '',
        ]);
        $scheduleResponse->assertRedirect('/kaprodi/yudisium');
        $scheduleResponse->assertSessionHas('success');

        $scheduledPage = $this->get('/kaprodi/yudisium?q=2300015');
        $scheduledPage->assertInertia(fn (Assert $page) => $page
            ->where('items.0.status', 'scheduled')
            ->where('items.0.yudisiumDate', '15 Nov 2025')
        );

        $accResponse = $this->post('/kaprodi/yudisium/2300015/sahkan', [
            'sk_number' => 'SK/150/UN40.C7/YUD/2025',
        ]);
        $accResponse->assertRedirect('/kaprodi/yudisium');
        $accResponse->assertSessionHas('success');

        $approvedPage = $this->get('/kaprodi/yudisium?q=2300015');
        $approvedPage->assertInertia(fn (Assert $page) => $page
            ->where('items.0.status', 'approved')
            ->where('items.0.skNumber', 'SK/150/UN40.C7/YUD/2025')
        );
    }
}
