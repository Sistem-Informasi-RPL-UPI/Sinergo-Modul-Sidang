<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use App\Services\KaprodiPortalRepository;
use App\Services\KaprodiWorkspaceState;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class YudisiumController extends Controller
{
    private const PREDICATES = [
        'Dengan Pujian (Cumlaude)',
        'Sangat Memuaskan',
        'Memuaskan',
    ];

    public function index(Request $request, KaprodiPortalRepository $repository): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $search = trim((string) $request->query('q', ''));
        $items = $repository->getYudisiumItems($request);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Kaprodi/Yudisium/Index', [
            'kaprodi' => $kaprodi,
            'items' => $items,
            'predicates' => self::PREDICATES,
            'search' => $search,
        ]);
    }

    public function approve(Request $request, string $nim, KaprodiPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'transcript_verified' => ['accepted'],
            'predicate' => ['required', Rule::in(self::PREDICATES)],
            'yudisium_date' => ['required', 'string', 'min:4', 'max:80'],
            'sk_number' => ['required', 'string', 'min:5', 'max:100'],
        ], [
            'transcript_verified.accepted' => 'Kaprodi wajib memverifikasi bahwa transkrip nilai mahasiswa bebas nilai E sebelum mengesahkan Yudisium.',
            'predicate.required' => 'Predikat kelulusan wajib dipilih.',
            'yudisium_date.required' => 'Tanggal yudisium wajib diisi.',
            'yudisium_date.min' => 'Tanggal yudisium minimal 4 karakter.',
            'sk_number.required' => 'Nomor SK Yudisium wajib diisi.',
            'sk_number.min' => 'Nomor SK Yudisium minimal 5 karakter.',
            'sk_number.max' => 'Nomor SK Yudisium maksimal 100 karakter.',
        ]);

        $targetStudentName = $repository->approveYudisium($request, $nim, $validated);

        return redirect()
            ->route('kaprodi.yudisium.index')
            ->with('success', "Yudisium dan SKL untuk {$targetStudentName} berhasil disahkan ({$validated['sk_number']}).");
    }

    public function downloadSk(Request $request, string $nim, KaprodiPortalRepository $repository): HttpResponse
    {
        $target = null;
        foreach ($repository->getYudisiumItems($request) as $item) {
            if ($item['nim'] === $nim) {
                $target = $item;
                break;
            }
        }

        if ($target === null || $target['status'] !== 'approved') {
            abort(404);
        }

        $content = DosenWorkspaceState::buildRtfDocument('SURAT KEPUTUSAN YUDISIUM & SKL — SI RPL UPI', [
            "Nomor SK : {$target['skNumber']}",
            "Tanggal Yudisium : {$target['yudisiumDate']}",
            "Nama Mahasiswa : {$target['studentName']}",
            "NIM : {$target['nim']}",
            "IPK / Total SKS : {$target['gpa']} / {$target['totalCredits']} SKS (Bebas Nilai E)",
            "Predikat Kelulusan : {$target['predicate']}",
            "Judul Tugas Akhir : {$target['thesisTitle']}",
            "Repositori Kode : {$target['gitRepoUrl']}",
            'Disahkan Oleh : ' . KaprodiWorkspaceState::resolveKaprodiSummary()['name'],
        ]);

        $safeFilename = FilenameSanitizer::sanitize('SK_Yudisium_SKL_'.$nim.'.rtf', 'SK_Yudisium_SKL.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
