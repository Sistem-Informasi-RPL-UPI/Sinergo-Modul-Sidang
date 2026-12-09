<?php

namespace App\Services;

use Illuminate\Http\Request;

class DosenWorkspaceState
{
    public const SEMPRO_WEIGHTS = [
        'relevance' => 10,
        'problemAnalysis' => 10,
        'literatureGap' => 25,
        'methodology' => 25,
        'writingQuality' => 30,
    ];

    /**
     * @return array{name: string, firstName: string, nip: string, initials: string, roleLabel: string, studyProgram: string}
     */
    public static function resolveLecturerSummary(): array
    {
        $user = auth()->user();
        $name = $user?->name ?: 'Yulia Retnowati, S.Pd., M.T.';
        $nip = $user?->nip ?: '198904122019032011';
        $baseName = trim(explode(',', $name)[0]);
        $words = preg_split('/\s+/', $baseName) ?: [];
        $initials = collect($words)
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return [
            'name' => $name,
            'firstName' => $baseName !== '' ? $baseName : $name,
            'nip' => $nip,
            'initials' => $initials !== '' ? $initials : 'DS',
            'roleLabel' => 'Dosen Pembimbing & Penguji',
            'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getBimbinganStudents(Request $request): array
    {
        $students = $request->session()->get('dosen_bimbingan_students');
        if (! is_array($students)) {
            $students = self::defaultBimbinganStudents();
            $request->session()->put('dosen_bimbingan_students', $students);
        }

        return array_map([self::class, 'hydrateBimbinganCounts'], $students);
    }

    public static function saveBimbinganStudents(Request $request, array $students): void
    {
        $request->session()->put('dosen_bimbingan_students', array_values($students));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getSemproAssignments(Request $request): array
    {
        $items = $request->session()->get('dosen_sempro_assignments');
        if (! is_array($items)) {
            $items = self::defaultSemproAssignments();
            $request->session()->put('dosen_sempro_assignments', $items);
        }

        return $items;
    }

    public static function saveSemproAssignments(Request $request, array $items): void
    {
        $request->session()->put('dosen_sempro_assignments', array_values($items));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getKelayakanAssignments(Request $request): array
    {
        $items = $request->session()->get('dosen_kelayakan_assignments');
        if (! is_array($items)) {
            $items = self::defaultKelayakanAssignments();
            $request->session()->put('dosen_kelayakan_assignments', $items);
        }

        return $items;
    }

    public static function saveKelayakanAssignments(Request $request, array $items): void
    {
        $request->session()->put('dosen_kelayakan_assignments', array_values($items));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getSidangAkhirAssignments(Request $request): array
    {
        $items = $request->session()->get('dosen_sidang_akhir_assignments');
        if (! is_array($items)) {
            $items = self::defaultSidangAkhirAssignments();
            $request->session()->put('dosen_sidang_akhir_assignments', $items);
        }

        return $items;
    }

    public static function saveSidangAkhirAssignments(Request $request, array $items): void
    {
        $request->session()->put('dosen_sidang_akhir_assignments', array_values($items));
    }

    /**
     * @param  array<string, int|float>  $scores
     */
    public static function calculateSemproScore(array $scores): float
    {
        $total = 0.0;
        foreach (self::SEMPRO_WEIGHTS as $key => $weight) {
            $total += ((float) ($scores[$key] ?? 0)) * ($weight / 100);
        }

        return round($total, 2);
    }

    /**
     * @param  array<string, int|float>  $scores
     */
    public static function calculateKelayakanScore(array $scores): float
    {
        $values = [
            (float) ($scores['tataTulis'] ?? 0),
            (float) ($scores['penguasaanKonsep'] ?? 0),
            (float) ($scores['substansiPenelitian'] ?? 0),
        ];

        return round(array_sum($values) / 3, 2);
    }

    /**
     * @param  array<string, int|float>  $scores
     */
    public static function calculateSidangAkhirExaminerAverage(array $scores): float
    {
        $values = [
            (float) ($scores['perbaikanIsi'] ?? 0),
            (float) ($scores['penyajian'] ?? 0),
            (float) ($scores['mempertahankan'] ?? 0),
            (float) ($scores['etikaBahasa'] ?? 0),
        ];

        return round(array_sum($values) / 4, 2);
    }

    public static function calculateIntegratedFinalScore(float $supervisorAverage, float $examinerAverage): float
    {
        return round(($supervisorAverage * 0.40) + ($examinerAverage * 0.60), 2);
    }

    public static function resolveGradeLetter(float $score): string
    {
        if ($score >= 86) {
            return 'A';
        }
        if ($score >= 81) {
            return 'A-';
        }
        if ($score >= 76) {
            return 'B+';
        }
        if ($score >= 71) {
            return 'B';
        }
        if ($score >= 66) {
            return 'C+';
        }
        if ($score >= 60) {
            return 'C';
        }
        if ($score >= 50) {
            return 'D';
        }

        return 'E';
    }

    public static function buildRtfDocument(string $title, array $lines): string
    {
        $escapedTitle = str_replace(['\\', '{', '}'], ['\\\\', '\\{', '\\}'], $title);
        $body = "{\\rtf1\\ansi\\deff0{\\fonttbl{\\f0 Calibri;}}\n";
        $body .= "\\fs28\\b {$escapedTitle}\\b0\\par\\par\n";

        foreach ($lines as $line) {
            $escaped = str_replace(['\\', '{', '}'], ['\\\\', '\\{', '\\}'], (string) $line);
            $body .= "\\fs22 {$escaped}\\par\n";
        }

        $body .= '}';

        return $body;
    }

    private static function hydrateBimbinganCounts(array $student): array
    {
        $sessions = $student['sessions'] ?? [];
        $approvedCount = 0;
        $pendingCount = 0;

        foreach ($sessions as $session) {
            $status = $session['status'] ?? 'pending';
            if ($status === 'approved') {
                $approvedCount++;
            } else {
                $pendingCount++;
            }
        }

        $student['approvedCount'] = $approvedCount;
        $student['pendingCount'] = $pendingCount;

        return $student;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultBimbinganStudents(): array
    {
        $bagasSessions = [
            ['sessionNumber' => 1, 'sessionDate' => '12 Sep 2025', 'studentMaterial' => 'Identifikasi urgensi penelitian dan perumusan masalah deteksi retinopati diabetik.', 'lecturerNote' => 'Perjelas dataset klinis publik yang akan dipakai dan baseline akurasinya.', 'status' => 'approved'],
            ['sessionNumber' => 2, 'sessionDate' => '19 Sep 2025', 'studentMaterial' => 'Tinjauan pustaka model deteksi objek real-time pada perangkat edge.', 'lecturerNote' => 'Tambahkan komparasi YOLOv8n vs YOLOv8s dari sisi FLOPs dan memori.', 'status' => 'approved'],
            ['sessionNumber' => 3, 'sessionDate' => '26 Sep 2025', 'studentMaterial' => 'Perancangan skema pra-pemrosesan CLAHE dan augmentasi citra fundus.', 'lecturerNote' => 'Validasi parameter clip limit agar pembuluh darah retina tetap tajam.', 'status' => 'approved'],
            ['sessionNumber' => 4, 'sessionDate' => '03 Okt 2025', 'studentMaterial' => 'Penyusunan instrumen evaluasi inferensi TensorRT/ONNX pada Jetson Orin Nano.', 'lecturerNote' => 'Cantumkan metrik mAP@50, precision, recall, serta latency per frame.', 'status' => 'approved'],
            ['sessionNumber' => 5, 'sessionDate' => '10 Okt 2025', 'studentMaterial' => 'Finalisasi draf Bab I–III dan pemeriksaan turnitin pra-kelayakan.', 'lecturerNote' => 'Pastikan sitasi IEEE konsisten di seluruh paragraf metodologi.', 'status' => 'approved'],
            ['sessionNumber' => 6, 'sessionDate' => '17 Okt 2025', 'studentMaterial' => 'Uji coba kuantisasi FP16 dan INT8 pada model terlatih.', 'lecturerNote' => 'Catat selisih degradasi akurasi terhadap penghematan daya.', 'status' => 'pending'],
            ['sessionNumber' => 7, 'sessionDate' => '21 Okt 2025', 'studentMaterial' => 'Integrasi antarmuka pemantauan hasil skrining untuk tenaga medis.', 'lecturerNote' => 'Tambahkan indikator tingkat kepercayaan prediksi per kelas keparahan.', 'status' => 'pending'],
            ['sessionNumber' => 8, 'sessionDate' => '24 Okt 2025', 'studentMaterial' => 'Penyusunan draf lengkap Bab IV–V beserta ringkasan hasil pengujian.', 'lecturerNote' => 'Lampirkan tabel skenario pengujian black-box dan performa edge device.', 'status' => 'pending'],
        ];

        $clarissaSessions = [];
        for ($i = 1; $i <= 8; $i++) {
            $clarissaSessions[] = [
                'sessionNumber' => $i,
                'sessionDate' => sprintf('%02d Okt 2025', $i + 2),
                'studentMaterial' => "Konsultasi tahap #{$i} implementasi GitOps pipeline ArgoCD dan uji ketahanan rollback.",
                'lecturerNote' => "Progres tahap #{$i} sesuai rencana; lanjutkan dokumentasi pengujian beban.",
                'status' => 'approved',
            ];
        }

        $dimasSessions = [];
        for ($i = 1; $i <= 8; $i++) {
            $dimasSessions[] = [
                'sessionNumber' => $i,
                'sessionDate' => sprintf('%02d Sep 2025', $i + 4),
                'studentMaterial' => "Bimbingan sesi #{$i} pengembangan sistem presensi geofencing dan validasi akurasi GPS.",
                'lecturerNote' => "Sesi #{$i} disetujui; dokumentasikan skenario anti-spoofing lokasi.",
                'status' => 'approved',
            ];
        }

        return [
            [
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'supervisorRole' => 'Pembimbing 1',
                'coSupervisorInfo' => 'Sesi bimbingan bersama Pembimbing 2 (Rina Fitriyani, M.Kom.) tidak ditampilkan di sini sesuai kebijakan pemisahan logbook independen prodi. Pengesahan lembar konsultasi gabungan akan disinkronisasikan otomatis oleh sistem sebelum pendaftaran Sidang Kelayakan.',
                'skNumber' => 'SK Bimbingan: 442/UN40.C7/KM/2025',
                'defenseDeadline' => '15/01/26',
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'researchField' => 'Visi Komputer & AI Medika',
                'requiredSessions' => 8,
                'guidanceCardFileName' => 'Bagas_Kartu_Bimbingan.docx',
                'guidanceCardFileSize' => '1.1 MB · Laporan resmi',
                'sessions' => $bagasSessions,
                'd04Evaluation' => null,
                'kelayakanRevision' => null,
            ],
            [
                'nim' => '2300012',
                'studentName' => 'Clarissa Putri',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'supervisorRole' => 'Pembimbing 1',
                'coSupervisorInfo' => 'Sesi bimbingan bersama Pembimbing 2 (Andreas, S.Pd., M.T.) dikelola pada logbook masing-masing pembimbing dan telah disinkronisasikan untuk syarat Sidang Kelayakan & Sidang Akhir.',
                'skNumber' => 'SK Bimbingan: 445/UN40.C7/KM/2025',
                'defenseDeadline' => '20/01/26',
                'thesisTitle' => 'Rancang Bangun CI/CD Pipeline Otomatis Berbasis ArgoCD dan GitOps pada Klaster Kubernetes Multi-Tenant',
                'researchField' => 'DevOps & Cloud Architecture',
                'requiredSessions' => 8,
                'guidanceCardFileName' => 'Clarissa_Kartu_Bimbingan.docx',
                'guidanceCardFileSize' => '1.3 MB · Laporan resmi',
                'sessions' => $clarissaSessions,
                'd04Evaluation' => null,
                'kelayakanRevision' => [
                    'fileName' => 'Perbaikan_Kelayakan_Clarissa_2300012.rtf',
                    'fileSize' => '4.5 MB · PDF',
                    'uploadedAt' => '26 Okt 2025 · 08.45 WIB',
                    'studentNote' => 'Lampiran log failover dan tabel komparasi ArgoCD vs FluxCD telah diperbarui pada Bab II dan IV sesuai masukan penguji.',
                    'status' => 'pending',
                    'supervisorFeedback' => '',
                ],
            ],
            [
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'supervisorRole' => 'Pembimbing 2',
                'coSupervisorInfo' => 'Sesi bimbingan bersama Pembimbing 1 (Dr. Hendra Wijaya, M.T.) telah sinkron dengan total 8 sesi sah pada masing-masing pembimbing.',
                'skNumber' => 'SK Bimbingan: 449/UN40.C7/KM/2025',
                'defenseDeadline' => '22/01/26',
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'researchField' => 'Mobile Computing & Keamanan',
                'requiredSessions' => 8,
                'guidanceCardFileName' => 'Dimas_Kartu_Bimbingan.docx',
                'guidanceCardFileSize' => '1.4 MB · Laporan resmi',
                'sessions' => $dimasSessions,
                'd04Evaluation' => [
                    'disciplineScore' => 90,
                    'methodologyScore' => 88,
                    'productQualityScore' => 87,
                    'finalScore' => 88.25,
                    'weightedContribution' => 35.30,
                    'note' => 'Mahasiswa konsisten menyelesaikan seluruh target bimbingan tepat waktu dan menguji skenario keamanan dengan baik.',
                    'submittedAt' => '18 Okt 2025 · 14.20 WIB',
                ],
                'kelayakanRevision' => [
                    'fileName' => 'Perbaikan_Kelayakan_Dimas_2300015.rtf',
                    'fileSize' => '4.8 MB · PDF',
                    'uploadedAt' => '23 Okt 2025 · 10.10 WIB',
                    'studentNote' => 'Seluruh catatan revisi penguji Sidang Kelayakan telah dilengkapi.',
                    'status' => 'approved',
                    'supervisorFeedback' => 'Perbaikan telah diverifikasi Pembimbing. Mahasiswa dipersilakan melanjutkan konfirmasi ke Dewan Penguji.',
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultSemproAssignments(): array
    {
        return [
            [
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'researchField' => 'Visi Komputer & Kecerdasan Artifisial Medika',
                'status' => 'pending',
                'schedule' => [
                    'dateLabel' => 'Rabu, 12 Nov 2025',
                    'timeSlot' => '09.00 - 10.30 WIB',
                    'roomName' => 'Ruang Sidang 1 · Gd. Prodi RPL',
                ],
                'proposalFileName' => 'Proposal_Bagas_2300010.rtf',
                'proposalFileSize' => '2.4 MB · PDF',
                'turnitinFileName' => 'Turnitin_Bagas_2300010.rtf',
                'turnitinFileSize' => '890 KB · 14% Similarity',
                'examiners' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Sudah Dinilai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Sedang Ditelaah', 'isCurrentUser' => true],
                ],
                'scores' => [
                    'relevance' => 85,
                    'problemAnalysis' => 85,
                    'literatureGap' => 85,
                    'methodology' => 85,
                    'writingQuality' => 85,
                ],
                'finalScore' => 85.0,
                'note' => 'Tambahkan diagram deployment arsitektur model inferensi saat dipasang pada edge device. Rinci parameter kuantisasi model TensorRT/ONNX yang direncanakan.',
                'decision' => null,
                'submittedAt' => null,
                'revision' => null,
            ],
            [
                'nim' => '2300012',
                'studentName' => 'Clarissa Putri',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Rancang Bangun CI/CD Pipeline Otomatis Berbasis ArgoCD dan GitOps pada Klaster Kubernetes Multi-Tenant',
                'researchField' => 'DevOps & Cloud Architecture',
                'status' => 'awaiting_revision',
                'proposalFileName' => 'Proposal_Clarissa_2300012.rtf',
                'proposalFileSize' => '2.1 MB · PDF',
                'turnitinFileName' => 'Turnitin_Clarissa_2300012.rtf',
                'turnitinFileSize' => '740 KB · 11% Similarity',
                'examiners' => [
                    ['order' => 1, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Sudah Dinilai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Penilaian Terkunci', 'isCurrentUser' => true],
                ],
                'scores' => [
                    'relevance' => 88,
                    'problemAnalysis' => 86,
                    'literatureGap' => 84,
                    'methodology' => 85,
                    'writingQuality' => 86,
                ],
                'finalScore' => 85.45,
                'note' => 'Lengkapi batasan isolasi RBAC antar namespace tenant dan sertakan skenario uji rollback otomatis saat deployment gagal.',
                'decision' => 'pass_with_revision',
                'submittedAt' => '14 Okt 2025 · 10.15 WIB',
                'revision' => [
                    'fileName' => 'Perbaikan_Proposal_Clarissa_2300012.rtf',
                    'fileSize' => '2.3 MB · PDF',
                    'uploadedAt' => '16 Okt 2025 · 09.30 WIB',
                    'studentNote' => 'Telah ditambahkan diagram RBAC multi-tenant dan skenario rollback otomatis pada Bab III.',
                    'verificationStatus' => 'pending',
                    'lecturerFeedback' => '',
                ],
            ],
            [
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'researchField' => 'Mobile Computing & Keamanan',
                'status' => 'completed',
                'proposalFileName' => 'Proposal_Dimas_2300015.rtf',
                'proposalFileSize' => '1.9 MB · PDF',
                'turnitinFileName' => 'Turnitin_Dimas_2300015.rtf',
                'turnitinFileSize' => '680 KB · 9% Similarity',
                'examiners' => [
                    ['order' => 1, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Selesai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Selesai', 'isCurrentUser' => true],
                ],
                'scores' => [
                    'relevance' => 90,
                    'problemAnalysis' => 88,
                    'literatureGap' => 85,
                    'methodology' => 88,
                    'writingQuality' => 87,
                ],
                'finalScore' => 87.15,
                'note' => 'Proposal solid dan siap dilanjutkan ke tahap implementasi serta bimbingan intensif.',
                'decision' => 'pass_with_revision',
                'submittedAt' => '09 Okt 2025 · 15.40 WIB',
                'revision' => [
                    'fileName' => 'Perbaikan_Proposal_Dimas_2300015.rtf',
                    'fileSize' => '2.0 MB · PDF',
                    'uploadedAt' => '11 Okt 2025 · 11.05 WIB',
                    'studentNote' => 'Format sitasi IEEE dan batasan ancaman GPS spoofing telah diperbaiki.',
                    'verificationStatus' => 'approved',
                    'lecturerFeedback' => 'Revisi disetujui. Silakan lanjutkan bimbingan menuju Sidang Kelayakan.',
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultKelayakanAssignments(): array
    {
        return [
            [
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'researchField' => 'Visi Komputer & Kecerdasan Artifisial Medika',
                'status' => 'pending',
                'schedule' => [
                    'dateLabel' => 'Jumat, 25 Okt 2025',
                    'timeSlot' => '13.30 - 15.00 WIB (90 Menit)',
                    'roomName' => 'Ruang Sidang Utama RPL / Lab Komputer 1',
                ],
                'files' => [
                    'draftName' => 'Draft_Skripsi_Bagas_2300010.rtf',
                    'draftSize' => '4.6 MB · PDF',
                    'turnitinName' => 'Turnitin_Kelayakan_Bagas_2300010.rtf',
                    'turnitinSize' => '950 KB · 12% Similarity',
                    'guidanceCardName' => 'Kartu_Bimbingan_Bagas_2300010.rtf',
                    'guidanceCardSize' => '1.1 MB · 8/8 Sah',
                    'transcriptName' => 'Transkrip_Nilai_Bagas_2300010.rtf',
                    'transcriptSize' => '420 KB · PDF',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Pendamping'],
                    ['order' => 2, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Pendamping'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Sudah Dinilai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Sedang Ditelaah', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Sudah Dinilai'],
                ],
                'scores' => [
                    'tataTulis' => 84,
                    'penguasaanKonsep' => 86,
                    'substansiPenelitian' => 85,
                ],
                'finalScore' => 85.0,
                'notes' => [
                    'tataTulis' => "- Perbaiki sesuai pedoman penulisan karya ilmiah UPI.\n- Rapikan penomoran tabel pada Bab IV dan daftar singkatan.",
                    'penguasaanKonsep' => 'Perbanyak rujukan jurnal bereputasi (Scopus/Sinta 1-2) terkait modifikasi modul arsitektur YOLOv8. Tambahkan sintesis tabel perbandingan riset terdahulu.',
                    'substansiPenelitian' => "- Jelaskan skenario black-box testing pada prototipe aplikasi klinis.\n- Sesuaikan diagram tahapan penelitian antara Bab I dan Bab III.",
                ],
                'decision' => null,
                'submittedAt' => null,
                'revision' => null,
            ],
            [
                'nim' => '2300012',
                'studentName' => 'Clarissa Putri',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Rancang Bangun CI/CD Pipeline Otomatis Berbasis ArgoCD dan GitOps pada Klaster Kubernetes Multi-Tenant',
                'researchField' => 'DevOps & Cloud Architecture',
                'status' => 'awaiting_revision',
                'schedule' => [
                    'dateLabel' => 'Kamis, 24 Okt 2025',
                    'timeSlot' => '10.00 - 11.30 WIB (90 Menit)',
                    'roomName' => 'Ruang Seminar B / Lab Jaringan',
                ],
                'files' => [
                    'draftName' => 'Draft_Skripsi_Clarissa_2300012.rtf',
                    'draftSize' => '4.2 MB · PDF',
                    'turnitinName' => 'Turnitin_Kelayakan_Clarissa_2300012.rtf',
                    'turnitinSize' => '810 KB · 10% Similarity',
                    'guidanceCardName' => 'Kartu_Bimbingan_Clarissa_2300012.rtf',
                    'guidanceCardSize' => '1.3 MB · 8/8 Sah',
                    'transcriptName' => 'Transkrip_Nilai_Clarissa_2300012.rtf',
                    'transcriptSize' => '390 KB · PDF',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Pendamping'],
                    ['order' => 2, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Pendamping'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Penilaian Terkunci'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Penilaian Terkunci', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Fajar Nugroho, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Penilaian Terkunci'],
                ],
                'scores' => [
                    'tataTulis' => 86,
                    'penguasaanKonsep' => 88,
                    'substansiPenelitian' => 87,
                ],
                'finalScore' => 87.0,
                'notes' => [
                    'tataTulis' => 'Perbaiki konsistensi istilah teknis Kubernetes pada abstrak dan Bab II.',
                    'penguasaanKonsep' => 'Jelaskan perbandingan drift detection antara ArgoCD dan FluxCD.',
                    'substansiPenelitian' => 'Lampirkan log uji stress-test klaster pada kondisi failover.',
                ],
                'decision' => 'layak_perbaikan_minor',
                'submittedAt' => '24 Okt 2025 · 12.10 WIB',
                'revision' => [
                    'fileName' => 'Perbaikan_Kelayakan_Clarissa_2300012.rtf',
                    'fileSize' => '4.5 MB · PDF',
                    'uploadedAt' => '26 Okt 2025 · 08.45 WIB',
                    'studentNote' => 'Lampiran log failover dan tabel komparasi ArgoCD vs FluxCD telah diperbarui pada Bab II dan IV.',
                    'verificationStatus' => 'pending',
                    'lecturerFeedback' => '',
                ],
            ],
            [
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'researchField' => 'Mobile Computing & Keamanan',
                'status' => 'completed',
                'schedule' => [
                    'dateLabel' => 'Selasa, 22 Okt 2025',
                    'timeSlot' => '09.00 - 10.30 WIB (90 Menit)',
                    'roomName' => 'Ruang Sidang Utama RPL',
                ],
                'files' => [
                    'draftName' => 'Draft_Skripsi_Dimas_2300015.rtf',
                    'draftSize' => '4.8 MB · PDF',
                    'turnitinName' => 'Turnitin_Kelayakan_Dimas_2300015.rtf',
                    'turnitinSize' => '760 KB · 9% Similarity',
                    'guidanceCardName' => 'Kartu_Bimbingan_Dimas_2300015.rtf',
                    'guidanceCardSize' => '1.4 MB · 8/8 Sah',
                    'transcriptName' => 'Transkrip_Nilai_Dimas_2300015.rtf',
                    'transcriptSize' => '410 KB · PDF',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Pendamping'],
                    ['order' => 2, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Pendamping'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Selesai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Selesai', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Fajar Nugroho, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Selesai'],
                ],
                'scores' => [
                    'tataTulis' => 89,
                    'penguasaanKonsep' => 90,
                    'substansiPenelitian' => 88,
                ],
                'finalScore' => 89.0,
                'notes' => [
                    'tataTulis' => 'Penulisan naskah sangat rapi dan sesuai pedoman UPI.',
                    'penguasaanKonsep' => 'Penguasaan protokol verifikasi kriptografi lokasi sudah baik.',
                    'substansiPenelitian' => 'Hasil uji lapangan geofencing lengkap dan siap dibawa ke Sidang Akhir.',
                ],
                'decision' => 'layak_tanpa_perbaikan',
                'submittedAt' => '22 Okt 2025 · 11.00 WIB',
                'revision' => null,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultSidangAkhirAssignments(): array
    {
        return [
            [
                'nim' => '2300010',
                'studentName' => 'Bagas Aditya Pratama',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Analisis Kinerja Algoritma YOLOv8 pada Deteksi Citra Medis untuk Klasifikasi Dini Retinopati Diabetik Berbasis Edge Device',
                'researchField' => 'Visi Komputer & Kecerdasan Artifisial Medika',
                'status' => 'pending',
                'schedule' => [
                    'dateLabel' => 'Senin, 28 Okt 2025',
                    'timeSlot' => '13.30 - 15.00 WIB (90 Menit)',
                    'roomName' => 'Ruang Sidang Utama RPL / Lab Komputer 1',
                ],
                'files' => [
                    'thesisName' => 'Naskah_Final_Bagas_2300010.rtf',
                    'thesisSize' => '5.4 MB · PDF',
                    'turnitinName' => 'Turnitin_Akhir_Bagas_2300010.rtf',
                    'turnitinSize' => '880 KB · 10% Similarity',
                    'ptesolName' => 'Sertifikat_PTESOL_Bagas_2300010.rtf',
                    'ptesolSize' => '310 KB · Skor 510',
                    'competencyName' => 'Sertifikat_Kompetensi_Bagas_2300010.rtf',
                    'competencySize' => '450 KB · BNSP',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                    ['order' => 2, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Sudah Dinilai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Sedang Dinilai', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Sudah Dinilai'],
                ],
                'supervisorScoreAverage' => 87.50,
                'scores' => [
                    'perbaikanIsi' => 86,
                    'penyajian' => 85,
                    'mempertahankan' => 86,
                    'etikaBahasa' => 87,
                ],
                'examinerScoreAverage' => 86.0,
                'integratedFinalScore' => 86.6,
                'gradeLetter' => 'A',
                'notes' => [
                    'tataTulis' => "- Sesuaikan judul antara halaman sampul dan abstrak.\n- Periksa usia rujukan maksimal 10 tahun terakhir.",
                    'penguasaanKonsep' => 'Jelaskan indikator kecepatan latency pada perangkat edge saat sesi tanya jawab.',
                    'substansiPenelitian' => 'Pastikan bagian simpulan dan rekomendasi menjawab seluruh rumusan masalah secara eksplisit.',
                ],
                'decision' => null,
                'submittedAt' => null,
                'revision' => null,
            ],
            [
                'nim' => '2300012',
                'studentName' => 'Clarissa Putri',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Rancang Bangun CI/CD Pipeline Otomatis Berbasis ArgoCD dan GitOps pada Klaster Kubernetes Multi-Tenant',
                'researchField' => 'DevOps & Cloud Architecture',
                'status' => 'awaiting_revision',
                'schedule' => [
                    'dateLabel' => 'Sabtu, 26 Okt 2025',
                    'timeSlot' => '10.00 - 11.30 WIB (90 Menit)',
                    'roomName' => 'Ruang Seminar B / Lab Jaringan',
                ],
                'files' => [
                    'thesisName' => 'Naskah_Final_Clarissa_2300012.rtf',
                    'thesisSize' => '5.1 MB · PDF',
                    'turnitinName' => 'Turnitin_Akhir_Clarissa_2300012.rtf',
                    'turnitinSize' => '790 KB · 8% Similarity',
                    'ptesolName' => 'Sertifikat_PTESOL_Clarissa_2300012.rtf',
                    'ptesolSize' => '320 KB · Skor 525',
                    'competencyName' => 'Sertifikat_Kompetensi_Clarissa_2300012.rtf',
                    'competencySize' => '410 KB · Cloud',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                    ['order' => 2, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Penilaian Terkunci'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Penilaian Terkunci', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Fajar Nugroho, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Penilaian Terkunci'],
                ],
                'supervisorScoreAverage' => 88.0,
                'scores' => [
                    'perbaikanIsi' => 88,
                    'penyajian' => 86,
                    'mempertahankan' => 87,
                    'etikaBahasa' => 88,
                ],
                'examinerScoreAverage' => 87.25,
                'integratedFinalScore' => 87.55,
                'gradeLetter' => 'A',
                'notes' => [
                    'tataTulis' => 'Rapikan format lampiran konfigurasi manifest YAML pada bagian lampiran.',
                    'penguasaanKonsep' => 'Argumentasi keamanan RBAC multi-tenant disampaikan sangat meyakinkan.',
                    'substansiPenelitian' => 'Tambahkan ringkasan hasil throughput deployment dalam satu tabel pada Bab V.',
                ],
                'decision' => 'lulus_dengan_perbaikan',
                'submittedAt' => '26 Okt 2025 · 12.00 WIB',
                'revision' => [
                    'fileName' => 'Perbaikan_Akhir_Clarissa_2300012.rtf',
                    'fileSize' => '5.2 MB · PDF',
                    'uploadedAt' => '27 Okt 2025 · 16.15 WIB',
                    'studentNote' => 'Format lampiran YAML dan tabel ringkasan throughput Bab V telah diperbarui sesuai catatan dewan penguji.',
                    'verificationStatus' => 'pending',
                    'lecturerFeedback' => '',
                ],
            ],
            [
                'nim' => '2300015',
                'studentName' => 'Dimas Setiawan',
                'studyProgram' => 'Program Studi Rekayasa Perangkat Lunak S1 — UPI Kampus Cibiru',
                'thesisTitle' => 'Pengembangan Sistem Presensi Geofencing Kampus Terdesentralisasi Menggunakan Verifikasi Kriptografi Lokasi',
                'researchField' => 'Mobile Computing & Keamanan',
                'status' => 'completed',
                'schedule' => [
                    'dateLabel' => 'Rabu, 23 Okt 2025',
                    'timeSlot' => '09.00 - 10.30 WIB (90 Menit)',
                    'roomName' => 'Ruang Sidang Utama RPL',
                ],
                'files' => [
                    'thesisName' => 'Naskah_Final_Dimas_2300015.rtf',
                    'thesisSize' => '5.6 MB · PDF',
                    'turnitinName' => 'Turnitin_Akhir_Dimas_2300015.rtf',
                    'turnitinSize' => '750 KB · 7% Similarity',
                    'ptesolName' => 'Sertifikat_PTESOL_Dimas_2300015.rtf',
                    'ptesolSize' => '335 KB · Skor 540',
                    'competencyName' => 'Sertifikat_Kompetensi_Dimas_2300015.rtf',
                    'competencySize' => '470 KB · Security',
                ],
                'supervisors' => [
                    ['order' => 1, 'name' => 'Dr. Hendra Wijaya, M.T.', 'roleLabel' => 'Pembimbing I', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                    ['order' => 2, 'name' => 'Rina Fitriyani, M.Kom.', 'roleLabel' => 'Pembimbing II', 'statusLabel' => 'Nilai Pembimbing Terkunci'],
                ],
                'examiners' => [
                    ['order' => 1, 'name' => 'Andreas, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji I', 'statusLabel' => 'Selesai'],
                    ['order' => 2, 'name' => 'Yulia Retnowati, S.Pd., M.T.', 'roleLabel' => 'Dewan Penguji II (Anda)', 'statusLabel' => 'Selesai', 'isCurrentUser' => true],
                    ['order' => 3, 'name' => 'Fajar Nugroho, M.Kom.', 'roleLabel' => 'Dewan Penguji III', 'statusLabel' => 'Selesai'],
                ],
                'supervisorScoreAverage' => 88.25,
                'scores' => [
                    'perbaikanIsi' => 91,
                    'penyajian' => 89,
                    'mempertahankan' => 90,
                    'etikaBahasa' => 90,
                ],
                'examinerScoreAverage' => 90.0,
                'integratedFinalScore' => 89.30,
                'gradeLetter' => 'A',
                'notes' => [
                    'tataTulis' => 'Naskah final memenuhi seluruh standar tata tulis UPI.',
                    'penguasaanKonsep' => 'Menguasai analisis keamanan dan trade-off privasi dengan sangat baik.',
                    'substansiPenelitian' => 'Aplikasi dan dokumentasi pengujian sudah layak langsung diteruskan ke Yudisium.',
                ],
                'decision' => 'lulus_tanpa_perbaikan',
                'submittedAt' => '23 Okt 2025 · 11.15 WIB',
                'revision' => null,
            ],
        ];
    }
}
