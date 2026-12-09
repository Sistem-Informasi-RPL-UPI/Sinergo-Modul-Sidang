<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\ThesisProject;
use App\Models\User;
use App\Services\MahasiswaPortalRepository;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class StageUnlockGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_persisted_student_stage_is_completed_only_when_status_is_completed(): void
    {
        $student = new User([
            'name' => 'Mahasiswa Uji',
            'nim' => '2300999',
            'role' => 'mahasiswa',
        ]);
        $request = Request::create('/mahasiswa/beranda', 'GET');
        $request->setUserResolver(fn (): User => $student);

        $repo = Mockery::mock(MahasiswaPortalRepository::class)->makePartial();
        $repo->shouldReceive('isPersistedStudent')->andReturn(true);
        $repo->shouldReceive('getStageRegistration')
            ->with($request, 'sempro')
            ->andReturn(['status' => 'pending_verification']);
        $repo->shouldReceive('getStageRegistration')
            ->with($request, 'kelayakan')
            ->andReturn(['status' => 'awaiting_revision']);
        $repo->shouldReceive('getStageRegistration')
            ->with($request, 'sidang-akhir')
            ->andReturn(['status' => 'completed']);

        $this->assertFalse($repo->isStageCompleted($request, 'sempro'));
        $this->assertFalse($repo->isStageCompleted($request, 'kelayakan'));
        $this->assertTrue($repo->isStageCompleted($request, 'sidang-akhir'));
    }

    public function test_persisted_student_requires_both_supervisors_assigned_before_unlocking_guidance(): void
    {
        $student = new User([
            'name' => 'Mahasiswa Uji',
            'nim' => '2300999',
            'role' => 'mahasiswa',
        ]);
        $request = Request::create('/mahasiswa/beranda', 'GET');
        $request->setUserResolver(fn (): User => $student);

        $projectWithoutSecondSupervisor = new ThesisProject([
            'supervisor_1_id' => 11,
            'supervisor_2_id' => null,
        ]);
        $projectWithBothSupervisors = new ThesisProject([
            'supervisor_1_id' => 11,
            'supervisor_2_id' => 22,
        ]);

        $repoPartial = Mockery::mock(MahasiswaPortalRepository::class)->makePartial();
        $repoPartial->shouldReceive('isPersistedStudent')->andReturn(true);
        $repoPartial->shouldReceive('getThesisProject')
            ->with($student)
            ->andReturn($projectWithoutSecondSupervisor);
        $this->assertFalse($repoPartial->hasAssignedSupervisors($request));

        $repoReady = Mockery::mock(MahasiswaPortalRepository::class)->makePartial();
        $repoReady->shouldReceive('isPersistedStudent')->andReturn(true);
        $repoReady->shouldReceive('getThesisProject')
            ->with($student)
            ->andReturn($projectWithBothSupervisors);
        $this->assertTrue($repoReady->hasAssignedSupervisors($request));
    }
}
