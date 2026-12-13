<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param array<string, mixed> $overrides
     */
    protected function actingAsMahasiswa(array $overrides = []): User
    {
        $user = new User();
        $user->forceFill(array_merge([
            'id' => 101,
            'name' => 'Mahasiswa Uji',
            'email' => 'mahasiswa.uji@students.upi.edu',
            'role' => 'mahasiswa',
            'nim' => '2105001',
            'angkatan' => 2021,
        ], $overrides));

        $this->actingAs($user);

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function actingAsDosen(array $overrides = []): User
    {
        $user = new User();
        $user->forceFill(array_merge([
            'id' => 201,
            'name' => 'Yulia Retnowati, S.Pd., M.T.',
            'email' => 'yulia.retnowati@upi.edu',
            'role' => 'dosen',
            'nip' => '198711042014042001',
        ], $overrides));

        $this->actingAs($user);

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function actingAsKaprodi(array $overrides = []): User
    {
        $user = new User();
        $user->forceFill(array_merge([
            'id' => 301,
            'name' => 'Dr. Iqbal Al-Farisi, M.T.',
            'email' => 'iqbal@upi.edu',
            'role' => 'kaprodi',
            'nip' => '198204152008121002',
        ], $overrides));

        $this->actingAs($user);

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function actingAsStaff(array $overrides = []): User
    {
        $user = new User();
        $user->forceFill(array_merge([
            'id' => 401,
            'name' => 'Staff Administrasi Prodi',
            'email' => 'staff.rpl@upi.edu',
            'role' => 'staff_kaprodi',
            'nip' => '199104122020121004',
        ], $overrides));

        $this->actingAs($user);

        return $user;
    }
}
