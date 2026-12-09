<?php

namespace Tests\Feature\Dosen;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DosenBerandaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsDosen();
    }

    public function test_dosen_root_redirects_to_beranda(): void
    {
        $response = $this->get('/dosen');

        $response->assertRedirect('/dosen/beranda');
    }

    public function test_dosen_beranda_page_renders_with_summary_and_schedules(): void
    {
        $response = $this->get('/dosen/beranda');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dosen/Beranda')
            ->where('lecturer.firstName', 'Yulia Retnowati')
            ->where('stats.activeGuidanceCount', 3)
            ->where('stats.pendingEvaluationsCount', 3)
            ->where('stats.pendingRevisionsCount', 3)
            ->where('stats.pendingGuidanceLogsCount', 3)
            ->where('charts.bimbingan.totalStudents', 3)
            ->where('charts.bimbingan.pendingLogsCount', 3)
            ->has('charts.bimbingan.students', 3)
            ->where('charts.bimbingan.students.0.nim', '2300010')
            ->where('charts.bimbingan.students.0.href', '/dosen/bimbingan/2300010')
            ->has('charts.bimbingan.segments', 3)
            ->where('charts.pengujian.totalAssignments', 9)
            ->where('charts.pengujian.stageBreakdown.sempro', 3)
            ->where('charts.pengujian.stageBreakdown.kelayakan', 3)
            ->where('charts.pengujian.stageBreakdown.sidangAkhir', 3)
            ->has('charts.pengujian.stages', 3)
            ->where('charts.pengujian.stages.0.href', '/dosen/pengujian/seminar-proposal')
            ->where('charts.pengujian.stages.0.pendingCount', 1)
            ->where('charts.pengujian.stages.1.href', '/dosen/pengujian/sidang-kelayakan')
            ->where('charts.pengujian.stages.1.pendingCount', 1)
            ->where('charts.pengujian.stages.2.href', '/dosen/pengujian/sidang-akhir')
            ->where('charts.pengujian.stages.2.pendingCount', 1)
            ->has('charts.pengujian.segments', 3)
            ->has('upcomingDefenses', 6)
            ->where('upcomingDefenses.0.id', 'sempro-2300010')
            ->where('upcomingDefenses.0.stage', 'Seminar Proposal')
            ->where('upcomingDefenses.0.href', '/dosen/pengujian/seminar-proposal/2300010')
            ->has('pendingActions', 6)
        );
    }
}
