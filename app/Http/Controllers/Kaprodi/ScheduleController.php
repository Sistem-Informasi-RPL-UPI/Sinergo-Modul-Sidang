<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\KaprodiPortalRepository;
use App\Services\KaprodiWorkspaceState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request, KaprodiPortalRepository $repository): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $schedules = $repository->getSchedules($request);
        $plottingItems = $repository->getPlottingItems($request);

        $unscheduledItems = array_values(array_filter(
            $plottingItems,
            fn (array $item): bool => $item['status'] === 'plotted'
        ));

        $stageFilter = (string) $request->query('stage', 'all');
        $roomFilter = (string) $request->query('room', 'all');
        $initialItemId = trim((string) $request->query('item_id', ''));

        $filteredSchedules = $schedules;
        if (in_array($stageFilter, ['sempro', 'kelayakan', 'sidang-akhir'], true)) {
            $filteredSchedules = array_values(array_filter(
                $filteredSchedules,
                fn (array $item): bool => $item['stage'] === $stageFilter
            ));
        }
        if ($roomFilter !== 'all' && in_array($roomFilter, KaprodiWorkspaceState::ROOMS, true)) {
            $filteredSchedules = array_values(array_filter(
                $filteredSchedules,
                fn (array $item): bool => $item['roomName'] === $roomFilter
            ));
        }

        return Inertia::render('Kaprodi/Jadwal/Index', [
            'kaprodi' => $kaprodi,
            'schedules' => $filteredSchedules,
            'unscheduledItems' => $unscheduledItems,
            'rooms' => KaprodiWorkspaceState::ROOMS,
            'timeSlotsKelayakan' => KaprodiWorkspaceState::TIME_SLOTS_KELAYAKAN,
            'timeSlotsAkhir' => KaprodiWorkspaceState::TIME_SLOTS_AKHIR,
            'stageFilter' => $stageFilter,
            'roomFilter' => $roomFilter,
            'initialItemId' => $initialItemId,
        ]);
    }

    public function store(Request $request, KaprodiPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'string'],
            'date_label' => ['required', 'string', 'min:5', 'max:80'],
            'time_slot' => ['required', 'string', 'max:80'],
            'room_name' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'item_id.required' => 'Mahasiswa yang akan dijadwalkan wajib dipilih.',
            'date_label.required' => 'Tanggal pelaksanaan sidang wajib diisi.',
            'date_label.min' => 'Tanggal pelaksanaan sidang minimal 5 karakter.',
            'time_slot.required' => 'Sesi jam sidang wajib diisi.',
            'room_name.required' => 'Ruang atau tempat sidang wajib diisi.',
            'room_name.min' => 'Nama ruang atau tempat sidang minimal 3 karakter.',
        ]);

        $created = $repository->createSchedule(
            $request,
            (string) $validated['item_id'],
            (string) $validated['date_label'],
            (string) $validated['time_slot'],
            (string) $validated['room_name']
        );

        return redirect()
            ->route('kaprodi.jadwal.index')
            ->with('success', "Jadwal {$created['stageLabel']} untuk {$created['studentName']} berhasil disimpan (Draft).");
    }

    public function togglePublish(Request $request, string $id, KaprodiPortalRepository $repository): RedirectResponse
    {
        $publishedState = $repository->toggleSchedulePublish($request, $id);

        $message = $publishedState
            ? 'Jadwal berhasil dipublikasikan ke Portal Mahasiswa & Angkatan -1.'
            : 'Jadwal dikembalikan ke status Draft.';

        return redirect()
            ->route('kaprodi.jadwal.index')
            ->with('success', $message);
    }
}
