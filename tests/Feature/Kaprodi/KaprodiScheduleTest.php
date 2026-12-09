<?php

namespace Tests\Feature\Kaprodi;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsKaprodi();
    }

    public function test_kaprodi_jadwal_page_renders_with_schedules_and_unscheduled_items(): void
    {
        $response = $this->get('/kaprodi/jadwal');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Jadwal/Index')
            ->has('schedules', 3)
            ->has('unscheduledItems', 1)
            ->has('rooms', 3)
            ->where('initialItemId', '')
        );

        $preselectedResponse = $this->get('/kaprodi/jadwal?item_id=kelayakan-2300114');
        $preselectedResponse->assertStatus(200);
        $preselectedResponse->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Jadwal/Index')
            ->where('initialItemId', 'kelayakan-2300114')
        );
    }

    public function test_kaprodi_rejects_room_and_examiner_conflicts_and_allows_valid_parallel_schedule(): void
    {
        // Rafa (kelayakan-2300114) has examiners: Yulia Retnowati, Rina Fitriyani, Fajar Nugroho
        // Existing schedule: Bagas on Jumat, 25 Okt 2025 | 13.30 - 15.00 WIB (90 Menit) | Ruang Sidang Utama RPL / Lt. 2 with same examiners!
        $roomConflict = $this->from('/kaprodi/jadwal')->post('/kaprodi/jadwal', [
            'item_id' => 'kelayakan-2300114',
            'date_label' => 'Jumat, 25 Okt 2025',
            'time_slot' => '13.30 - 15.00 WIB (90 Menit)',
            'room_name' => 'Ruang Sidang Utama RPL / Lt. 2',
        ]);
        $roomConflict->assertRedirect('/kaprodi/jadwal');
        $roomConflict->assertSessionHasErrors('room_name');

        // Different room, same date + time_slot => examiner conflict (Yulia / Rina / Fajar already in Room 1)
        $examinerConflict = $this->from('/kaprodi/jadwal')->post('/kaprodi/jadwal', [
            'item_id' => 'kelayakan-2300114',
            'date_label' => 'Jumat, 25 Okt 2025',
            'time_slot' => '13.30 - 15.00 WIB (90 Menit)',
            'room_name' => 'Lab Microteaching Gedung Baru Lt. 3',
        ]);
        $examinerConflict->assertRedirect('/kaprodi/jadwal');
        $examinerConflict->assertSessionHasErrors('schedule');

        // Non-conflicting slot with custom time range & manual location => succeeds
        $validSchedule = $this->post('/kaprodi/jadwal', [
            'item_id' => 'kelayakan-2300114',
            'date_label' => 'Senin, 28 Okt 2025',
            'time_slot' => '14.00 - 15.30 WIB',
            'room_name' => 'Aula Gedung Cibiru Lt. 1',
        ]);
        $validSchedule->assertRedirect('/kaprodi/jadwal');
        $validSchedule->assertSessionHas('success');

        $afterCreate = $this->get('/kaprodi/jadwal');
        $afterCreate->assertInertia(fn (Assert $page) => $page
            ->has('schedules', 4)
            ->has('unscheduledItems', 0)
            ->where('schedules.0.roomName', 'Aula Gedung Cibiru Lt. 1')
        );
    }

    public function test_kaprodi_can_toggle_schedule_publication_only_for_sidang_akhir(): void
    {
        // Sidang Kelayakan tidak boleh dipublikasikan ke mahasiswa/adik tingkat.
        $blockedKelayakan = $this->from('/kaprodi/jadwal')
            ->post('/kaprodi/jadwal/sch-kelayakan-2300010/publikasi');
        $blockedKelayakan->assertRedirect('/kaprodi/jadwal');
        $blockedKelayakan->assertSessionHasErrors('schedule');

        // Sidang Akhir diizinkan untuk dipublikasikan.
        $response = $this->post('/kaprodi/jadwal/sch-akhir-2300015/publikasi');

        $response->assertRedirect('/kaprodi/jadwal');
        $response->assertSessionHas('success');

        $page = $this->get('/kaprodi/jadwal');
        $page->assertInertia(fn (Assert $page) => $page
            ->where('schedules.1.id', 'sch-akhir-2300015')
            ->where('schedules.1.isPublished', true)
        );
    }
}
