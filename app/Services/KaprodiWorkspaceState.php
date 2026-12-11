<?php

namespace App\Services;

use Illuminate\Http\Request;

class KaprodiWorkspaceState
{
    public const ROOMS = [
        'Ruang Sidang Utama RPL / Lt. 2',
        'Lab Microteaching Gedung Baru Lt. 3',
        'Ruang Seminar B / Lab Jaringan',
    ];

    public const TIME_SLOTS_KELAYAKAN = [
        '08.30 - 10.00 WIB (90 Menit)',
        '10.30 - 12.00 WIB (90 Menit)',
        '13.30 - 15.00 WIB (90 Menit)',
    ];

    public const TIME_SLOTS_AKHIR = [
        '08.30 - 09.30 WIB (60 Menit)',
        '10.00 - 11.00 WIB (60 Menit)',
        '13.30 - 14.30 WIB (60 Menit)',
    ];

    /**
     * @return array<int, array{name: string, nip: string, expertise: string}>
     */
    public static function lecturersCatalog(): array
    {
        return [
            ['name' => 'Dr. Hendra Wijaya, M.T.', 'nip' => '197903112008121002', 'expertise' => 'Visi Komputer & AI'],
            ['name' => 'Yulia Retnowati, S.Pd., M.T.', 'nip' => '198904122019032011', 'expertise' => 'Rekayasa Perangkat Lunak'],
            ['name' => 'Rina Fitriyani, M.Kom.', 'nip' => '198811042015042001', 'expertise' => 'Cloud & Arsitektur Sistem'],
            ['name' => 'Andreas, S.Pd., M.T.', 'nip' => '199002192018031003', 'expertise' => 'DevOps & Keamanan Informasi'],
            ['name' => 'Fajar Nugroho, M.Kom.', 'nip' => '199107252020121006', 'expertise' => 'Mobile Computing & IoT'],
            ['name' => 'Siti Aminah, S.T., M.T.', 'nip' => '198706152014042002', 'expertise' => 'Sains Data & Basis Data'],
        ];
    }

    /**
     * @return array{name: string, firstName: string, nip: string, initials: string, roleLabel: string, studyProgram: string}
     */
    public static function resolveKaprodiSummary(): array
    {
        $user = auth()->user();
        $name = $user?->name ?: 'Dr. Raditya Pratama, M.T.';
        $nip = $user?->nip ?: '198205142010121004';
        $baseName = trim(explode(',', $name)[0]);
        $words = preg_split('/\s+/', $baseName) ?: [];
        $initials = collect($words)
            ->filter(fn (string $word) => ! str_ends_with($word, '.'))
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        $roleLabel = match ($user?->role) {
            'staff_kaprodi' => 'Staff Sekretariat Kaprodi RPL',
            'admin' => 'Administrator Prodi RPL',
            default => 'Ketua Program Studi RPL',
        };

        return [
            'name' => $name,
            'firstName' => $baseName !== '' ? $baseName : $name,
            'nip' => $nip,
            'initials' => $initials !== '' ? $initials : 'KP',
            'roleLabel' => $roleLabel,
            'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPlottingItems(Request $request): array
    {
        $items = $request->session()->get('kaprodi_plotting_items');
        if (! is_array($items)) {
            $items = self::defaultPlottingItems();
            $request->session()->put('kaprodi_plotting_items', $items);
        }

        return $items;
    }

    public static function savePlottingItems(Request $request, array $items): void
    {
        $request->session()->put('kaprodi_plotting_items', array_values($items));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getSchedules(Request $request): array
    {
        $items = $request->session()->get('kaprodi_schedules');
        if (! is_array($items)) {
            $items = self::defaultSchedules();
            $request->session()->put('kaprodi_schedules', $items);
        }

        return $items;
    }

    public static function saveSchedules(Request $request, array $items): void
    {
        $request->session()->put('kaprodi_schedules', array_values($items));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getYudisiumItems(Request $request): array
    {
        $items = $request->session()->get('kaprodi_yudisium_items');
        if (! is_array($items)) {
            $items = self::defaultYudisiumItems();
            $request->session()->put('kaprodi_yudisium_items', $items);
        }

        return $items;
    }

    public static function saveYudisiumItems(Request $request, array $items): void
    {
        $request->session()->put('kaprodi_yudisium_items', array_values($items));
    }

    /**
     * Hitung pemerataan jumlah pengujian (COUNT) dan pembimbingan secara live.
     *
     * @param  array<int, array<string, mixed>>  $plottingItems
     * @param  array<int, array{name: string, nip: string, expertise: string}>|null  $catalog
     * @return array<int, array{name: string, nip: string, expertise: string, examinerCount: int, supervisorCount: int}>
     */
    public static function calculateLecturerLoads(array $plottingItems, ?array $catalog = null): array
    {
        $loads = [];
        foreach (($catalog ?? self::lecturersCatalog()) as $lecturer) {
            $loads[$lecturer['name']] = [
                'name' => $lecturer['name'],
                'nip' => $lecturer['nip'],
                'expertise' => $lecturer['expertise'],
                'examinerCount' => 0,
                'supervisorCount' => 0,
            ];
        }

        foreach ($plottingItems as $item) {
            foreach ($item['examiners'] ?? [] as $examiner) {
                if (isset($loads[$examiner])) {
                    $loads[$examiner]['examinerCount']++;
                }
            }
            foreach ($item['supervisors'] ?? [] as $supervisor) {
                if (isset($loads[$supervisor])) {
                    $loads[$supervisor]['supervisorCount']++;
                }
            }
        }

        $values = array_values($loads);
        usort($values, fn (array $a, array $b): int => $b['examinerCount'] <=> $a['examinerCount']);

        return $values;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultPlottingItems(): array
    {
        return [
            [
                'id' => 'sempro-2300101',
                'stage' => 'sempro',
                'stageLabel' => 'Seminar Proposal',
                'nim' => '2300101',
                'studentName' => 'Nadia Putri Maharani',
                'angkatan' => 2023,
                'thesisTitle' => 'Optimasi Deteksi Anomali Lalu Lintas Kampus Berbasis Federated Learning',
                'thesisTrack' => 'Jalur Skripsi',
                'submittedAt' => '24 Okt 2025 · 09.15 WIB',
                'status' => 'pending_verification',
                'verificationNote' => '',
                'documents' => [
                    ['label' => 'Softfile Proposal Tugas Akhir (PDF)', 'info' => '2.3 MB · Lengkap'],
                    ['label' => 'Laporan Turnitin (PDF)', 'info' => '11% Similarity (< 20%)'],
                    ['label' => 'Bukti SIAS & 2 Resume Sah', 'info' => '124 SKS · 2/2 Resume Sah'],
                ],
                'supervisors' => ['Dr. Hendra Wijaya, M.T.', 'Rina Fitriyani, M.Kom.'],
                'supervisorSkNumber' => null,
                'examiners' => [],
                'scheduleId' => null,
            ],
            [
                'id' => 'sempro-2300108',
                'stage' => 'sempro',
                'stageLabel' => 'Seminar Proposal',
                'nim' => '2300108',
                'studentName' => 'Sauki Ramadhan',
                'angkatan' => 2023,
                'thesisTitle' => 'Implementasi Digital Twin Manajemen Energi Gedung Berbasis Protokol MQTT',
                'thesisTrack' => 'Jalur TTG',
                'submittedAt' => '23 Okt 2025 · 14.30 WIB',
                'status' => 'ready_plotting',
                'verificationNote' => 'Berkas syarat Sempro lengkap dan Turnitin 13% memenuhi ambang batas.',
                'documents' => [
                    ['label' => 'Softfile Proposal Tugas Akhir (PDF)', 'info' => '2.8 MB · Lengkap'],
                    ['label' => 'Laporan Turnitin (PDF)', 'info' => '13% Similarity'],
                    ['label' => 'Bukti SIAS & 2 Resume Sah', 'info' => '126 SKS · 2/2 Resume Sah'],
                ],
                'supervisors' => ['Andreas, S.Pd., M.T.', 'Siti Aminah, S.T., M.T.'],
                'supervisorSkNumber' => null,
                'examiners' => [],
                'scheduleId' => null,
            ],
            [
                'id' => 'kelayakan-2300010',
                'stage' => 'kelayakan',
                'stageLabel' => 'Sidang Kelayakan',
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'angkatan' => 2023,
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'thesisTrack' => 'Jalur Skripsi',
                'submittedAt' => '22 Okt 2025 · 11.00 WIB',
                'status' => 'scheduled',
                'verificationNote' => 'Syarat 8/8 sesi Pembimbing I & II sah dan draft lengkap.',
                'documents' => [
                    ['label' => 'Draft Skripsi Bab I–IV', 'info' => '4.6 MB · Lengkap'],
                    ['label' => 'Kartu Bimbingan (8/8 P1 & P2)', 'info' => 'Terverifikasi'],
                    ['label' => 'Laporan Turnitin & Transkrip', 'info' => '12% Similarity · 132 SKS'],
                ],
                'supervisors' => ['Dr. Hendra Wijaya, M.T.', 'Andreas, S.Pd., M.T.'],
                'supervisorSkNumber' => 'SK/442/UN40.C7/KM/2025',
                'examiners' => ['Yulia Retnowati, S.Pd., M.T.', 'Rina Fitriyani, M.Kom.', 'Fajar Nugroho, M.Kom.'],
                'scheduleId' => 'sch-kelayakan-2300010',
            ],
            [
                'id' => 'kelayakan-2300114',
                'stage' => 'kelayakan',
                'stageLabel' => 'Sidang Kelayakan',
                'nim' => '2300114',
                'studentName' => 'Rafa Gyieza',
                'angkatan' => 2023,
                'thesisTitle' => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web dengan Arsitektur Event-Driven',
                'thesisTrack' => 'Jalur Skripsi',
                'submittedAt' => '25 Okt 2025 · 08.40 WIB',
                'status' => 'plotted',
                'verificationNote' => 'Siap dijadwalkan ke salah satu ruang Sidang Kelayakan.',
                'documents' => [
                    ['label' => 'Draft Skripsi Bab I–IV', 'info' => '4.1 MB · Lengkap'],
                    ['label' => 'Kartu Bimbingan (8/8 P1 & P2)', 'info' => 'Terverifikasi'],
                    ['label' => 'Laporan Turnitin & Transkrip', 'info' => '9% Similarity · 134 SKS'],
                ],
                'supervisors' => ['Siti Aminah, S.T., M.T.', 'Dr. Hendra Wijaya, M.T.'],
                'supervisorSkNumber' => 'SK/458/UN40.C7/KM/2025',
                'examiners' => ['Yulia Retnowati, S.Pd., M.T.', 'Rina Fitriyani, M.Kom.', 'Fajar Nugroho, M.Kom.'],
                'scheduleId' => null,
            ],
            [
                'id' => 'sidang-akhir-2300012',
                'stage' => 'sidang-akhir',
                'stageLabel' => 'Sidang Akhir',
                'nim' => '2300012',
                'studentName' => 'Clarissa Putri',
                'angkatan' => 2023,
                'thesisTitle' => 'Rancang Bangun CI/CD Pipeline Otomatis Berbasis ArgoCD dan GitOps pada Klaster Kubernetes Multi-Tenant',
                'thesisTrack' => 'Jalur Artikel',
                'submittedAt' => '24 Okt 2025 · 16.05 WIB',
                'status' => 'ready_plotting',
                'verificationNote' => 'PTESOL 525 & Serkom Cloud terverifikasi, siap plotting dewan penguji.',
                'documents' => [
                    ['label' => 'Naskah Final & Turnitin', 'info' => '5.1 MB · 8% Similarity'],
                    ['label' => 'Sertifikat PTESOL', 'info' => 'Skor 525 (Memenuhi Syarat)'],
                    ['label' => 'Sertifikat Kompetensi (Serkom)', 'info' => 'Terverifikasi Prodi'],
                ],
                'supervisors' => ['Rina Fitriyani, M.Kom.', 'Andreas, S.Pd., M.T.'],
                'supervisorSkNumber' => 'SK/445/UN40.C7/KM/2025',
                'examiners' => [],
                'scheduleId' => null,
            ],
            [
                'id' => 'sidang-akhir-2300015',
                'stage' => 'sidang-akhir',
                'stageLabel' => 'Sidang Akhir',
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'angkatan' => 2023,
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'thesisTrack' => 'Jalur Skripsi',
                'submittedAt' => '21 Okt 2025 · 10.20 WIB',
                'status' => 'scheduled',
                'verificationNote' => 'Seluruh syarat Sidang Akhir terpenuhi.',
                'documents' => [
                    ['label' => 'Naskah Final & Turnitin', 'info' => '5.6 MB · 7% Similarity'],
                    ['label' => 'Sertifikat PTESOL', 'info' => 'Skor 540'],
                    ['label' => 'Sertifikat Kompetensi (Serkom)', 'info' => 'Terverifikasi Prodi'],
                ],
                'supervisors' => ['Dr. Hendra Wijaya, M.T.', 'Rina Fitriyani, M.Kom.'],
                'supervisorSkNumber' => 'SK/449/UN40.C7/KM/2025',
                'examiners' => ['Andreas, S.Pd., M.T.', 'Yulia Retnowati, S.Pd., M.T.', 'Fajar Nugroho, M.Kom.'],
                'scheduleId' => 'sch-akhir-2300015',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultSchedules(): array
    {
        return [
            [
                'id' => 'sch-kelayakan-2300010',
                'itemId' => 'kelayakan-2300010',
                'stage' => 'kelayakan',
                'stageLabel' => 'Sidang Kelayakan',
                'durationLabel' => '90 Menit',
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'dateLabel' => 'Jumat, 25 Okt 2025',
                'timeSlot' => '13.30 - 15.00 WIB (90 Menit)',
                'roomName' => 'Ruang Sidang Utama RPL / Lt. 2',
                'supervisors' => ['Dr. Hendra Wijaya, M.T.', 'Andreas, S.Pd., M.T.'],
                'supervisorSkNumber' => 'SK/442/UN40.C7/KM/2025',
                'examiners' => ['Yulia Retnowati, S.Pd., M.T.', 'Rina Fitriyani, M.Kom.', 'Fajar Nugroho, M.Kom.'],
                'isPublished' => true,
            ],
            [
                'id' => 'sch-akhir-2300015',
                'itemId' => 'sidang-akhir-2300015',
                'stage' => 'sidang-akhir',
                'stageLabel' => 'Sidang Akhir',
                'durationLabel' => '60 Menit',
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'dateLabel' => 'Senin, 28 Okt 2025',
                'timeSlot' => '08.30 - 09.30 WIB (60 Menit)',
                'roomName' => 'Lab Microteaching Gedung Baru Lt. 3',
                'supervisors' => ['Dr. Hendra Wijaya, M.T.', 'Rina Fitriyani, M.Kom.'],
                'supervisorSkNumber' => 'SK/449/UN40.C7/KM/2025',
                'examiners' => ['Andreas, S.Pd., M.T.', 'Yulia Retnowati, S.Pd., M.T.', 'Fajar Nugroho, M.Kom.'],
                'isPublished' => false,
            ],
            [
                'id' => 'sch-sempro-2300099',
                'itemId' => 'sempro-2300099',
                'stage' => 'sempro',
                'stageLabel' => 'Desk Evaluation Sempro',
                'durationLabel' => 'Asinkron',
                'nim' => '2300099',
                'studentName' => 'Alya Nurhaliza',
                'thesisTitle' => 'Deteksi Phishing Real-Time pada Ekstensi Peramban Menggunakan Transformer Ringan',
                'dateLabel' => 'Jumat, 25 Okt 2025',
                'timeSlot' => '08.30 - 10.00 WIB (90 Menit)',
                'roomName' => 'Ruang Seminar B / Lab Jaringan',
                'supervisors' => ['Yulia Retnowati, S.Pd., M.T.', 'Siti Aminah, S.T., M.T.'],
                'examiners' => ['Dr. Hendra Wijaya, M.T.', 'Andreas, S.Pd., M.T.'],
                'isPublished' => true,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultYudisiumItems(): array
    {
        return [
            [
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'angkatan' => 2023,
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'gpa' => '3.87',
                'totalCredits' => 146,
                'hasGradeE' => false,
                'transcriptVerified' => false,
                'gitRepoUrl' => 'https://github.com/Sistem-Informasi-RPL-UPI/geofencing-presensi-ta',
                'submittedAt' => '29 Okt 2025 · 10.15 WIB',
                'status' => 'pending_check',
                'predicate' => null,
                'yudisiumDate' => null,
                'skNumber' => null,
                'documents' => [
                    ['label' => 'Naskah Skripsi Final (TTD Lengkap)', 'status' => 'Tersedia'],
                    ['label' => 'Bukti Unggah Repositori UPI', 'status' => 'Tersedia'],
                    ['label' => 'Surat Bebas Pustaka & Bebas IKK', 'status' => 'Tersedia'],
                    ['label' => 'Ijazah SMA, Akta Kelahiran & Pasfoto', 'status' => 'Tersedia'],
                ],
            ],
            [
                'nim' => '2200041',
                'studentName' => 'Kirana Dewi Lestari',
                'angkatan' => 2022,
                'thesisTitle' => 'Analisis Sentimen Kebijakan Publik Menggunakan IndoBERT Terkuantisasi pada Layanan Aduan Warga',
                'gpa' => '3.74',
                'totalCredits' => 148,
                'hasGradeE' => false,
                'transcriptVerified' => true,
                'gitRepoUrl' => 'https://github.com/Sistem-Informasi-RPL-UPI/indobert-aduan-warga',
                'submittedAt' => '27 Okt 2025 · 13.45 WIB',
                'status' => 'ready_approval',
                'predicate' => null,
                'yudisiumDate' => null,
                'skNumber' => null,
                'documents' => [
                    ['label' => 'Naskah Skripsi Final (TTD Lengkap)', 'status' => 'Terverifikasi'],
                    ['label' => 'Bukti Unggah Repositori UPI', 'status' => 'Terverifikasi'],
                    ['label' => 'Surat Bebas Pustaka & Bebas IKK', 'status' => 'Terverifikasi'],
                    ['label' => 'Ijazah SMA, Akta Kelahiran & Pasfoto', 'status' => 'Terverifikasi'],
                ],
            ],
            [
                'nim' => '2200018',
                'studentName' => 'Reza Mahendra',
                'angkatan' => 2022,
                'thesisTitle' => 'Pemodelan Arsitektur Micro-Frontend pada Portal Akademik Terintegrasi Single Sign-On',
                'gpa' => '3.92',
                'totalCredits' => 146,
                'hasGradeE' => false,
                'transcriptVerified' => true,
                'gitRepoUrl' => 'https://github.com/Sistem-Informasi-RPL-UPI/portal-microfrontend-sso',
                'submittedAt' => '20 Okt 2025 · 09.00 WIB',
                'status' => 'approved',
                'predicate' => 'Dengan Pujian (Cumlaude)',
                'yudisiumDate' => '24 Okt 2025',
                'skNumber' => 'SK/118/UN40.C7/YUD/2025',
                'documents' => [
                    ['label' => 'Naskah Skripsi Final (TTD Lengkap)', 'status' => 'Terverifikasi'],
                    ['label' => 'Bukti Unggah Repositori UPI', 'status' => 'Terverifikasi'],
                    ['label' => 'Surat Bebas Pustaka & Bebas IKK', 'status' => 'Terverifikasi'],
                    ['label' => 'Ijazah SMA, Akta Kelahiran & Pasfoto', 'status' => 'Terverifikasi'],
                ],
            ],
        ];
    }
}
