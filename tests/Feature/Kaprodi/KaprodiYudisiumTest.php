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
}
