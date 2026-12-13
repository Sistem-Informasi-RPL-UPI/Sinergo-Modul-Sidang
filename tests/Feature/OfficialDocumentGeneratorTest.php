<?php

namespace Tests\Feature;

use App\Services\OfficialDocumentGenerator;
use Tests\TestCase;
use ZipArchive;

class OfficialDocumentGeneratorTest extends TestCase
{
    public function test_kartu_bimbingan_docx_preserves_template_and_fills_data(): void
    {
        $generator = app(OfficialDocumentGenerator::class);

        $binary = $generator->buildKartuBimbingan([
            'studentName' => 'Rizky Ramadhan',
            'nim' => '2201234',
            'title' => 'Implementasi Deteksi Anomali Trafik Jaringan Kampus',
            'supervisor1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor2' => 'Rina Fitriyani, M.Kom.',
            'p1Sessions' => [
                [
                    'date' => '2026-10-10',
                    'topic' => 'Review Bab I dan Rumusan Masalah',
                    'note' => 'Perkuat urgensi dataset lokal.',
                    'status' => 'Disetujui',
                ],
            ],
            'p2Sessions' => [
                [
                    'date' => '2026-10-12',
                    'topic' => 'Arsitektur Ekstraksi Fitur',
                    'note' => 'Lanjutkan ke implementasi prototipe.',
                    'status' => 'Disetujui',
                ],
            ],
        ]);

        $xml = $this->extractDocumentXml($binary);

        $this->assertStringContainsString('KARTU KEGIATAN', $xml);
        $this->assertStringContainsString('Rizky Ramadhan', $xml);
        $this->assertStringContainsString('2201234', $xml);
        $this->assertStringContainsString('Dr. Hendra Wijaya, M.T.', $xml);
        $this->assertStringContainsString('Review Bab I dan Rumusan Masalah', $xml);
        $this->assertStringContainsString('Arsitektur Ekstraksi Fitur', $xml);
    }

    public function test_form_revisi_sempro_docx_fills_identity_and_notes(): void
    {
        $generator = app(OfficialDocumentGenerator::class);

        $binary = $generator->buildFormRevisiSempro([
            'periodLabel' => 'Periode Desember 2026',
            'studentName' => 'Clarissa Putri',
            'nim' => '2300012',
            'cohort' => '2023',
            'title' => 'Rancang Bangun Pipeline GitOps Multi-Tenant',
            'notes' => [
                'Tambahkan metrik pemulihan failover.',
                'Rapikan format sitasi IEEE pada Bab II.',
            ],
        ]);

        $xml = $this->extractDocumentXml($binary);

        $this->assertStringContainsString('FORMULIR HASIL EVALUASI SEMINAR PROPOSAL', $xml);
        $this->assertStringContainsString('Periode Desember 2026', $xml);
        $this->assertStringContainsString('Clarissa Putri', $xml);
        $this->assertStringContainsString('2300012', $xml);
        $this->assertStringContainsString('Tambahkan metrik pemulihan failover.', $xml);
        $this->assertStringContainsString('Rapikan format sitasi IEEE pada Bab II.', $xml);
    }

    public function test_form_revisi_kelayakan_docx_fills_three_aspects(): void
    {
        $generator = app(OfficialDocumentGenerator::class);

        $binary = $generator->buildFormRevisiKelayakan([
            'studentName' => 'Dimas Setiawan',
            'nim' => '2300015',
            'title' => 'Sistem Presensi Geofencing Terdesentralisasi',
            'defenseDate' => 'Senin, 15 Desember 2026',
            'supervisor1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor2' => 'Rina Fitriyani, M.Kom.',
            'statusLabel' => 'Layak dengan perbaikan kecil/minor',
            'examiners' => [
                [
                    'tataTulis' => 'Seragamkan penomoran gambar Bab IV.',
                    'penguasaanKonsep' => 'Jelaskan skema tanda tangan kriptografi.',
                    'substansiPenelitian' => 'Tambahkan uji beban 200 perangkat.',
                ],
                [
                    'tataTulis' => 'Perbaiki typo pada abstrak.',
                    'penguasaanKonsep' => 'Cukup baik.',
                    'substansiPenelitian' => 'Lampirkan skenario spoofing GPS.',
                ],
                [
                    'tataTulis' => 'Rapikan tabel perbandingan.',
                    'penguasaanKonsep' => 'Baik.',
                    'substansiPenelitian' => 'Sertakan evaluasi latensi jaringan.',
                ],
            ],
            'supervisor1Approved' => true,
            'supervisor2Approved' => true,
            'examinerApprovals' => [true, true, false],
        ]);

        $xml = $this->extractDocumentXml($binary);

        $this->assertStringContainsString('FORM CATATAN PERBAIKAN', $xml);
        $this->assertStringContainsString('Dimas Setiawan', $xml);
        $this->assertStringContainsString('Seragamkan penomoran gambar Bab IV.', $xml);
        $this->assertStringContainsString('Sertakan evaluasi latensi jaringan.', $xml);
        $this->assertStringContainsString('✓', $xml);
    }

    public function test_form_revisi_sidang_akhir_docx_strips_mergefields_and_fills_examiners(): void
    {
        $generator = app(OfficialDocumentGenerator::class);

        $binary = $generator->buildFormRevisiSidangAkhir([
            'studentName' => 'Karina Fauzia Setiadi',
            'nim' => '2402838',
            'title' => 'Portal Layanan Sidang Tugas Akhir RPL',
            'examiners' => [
                ['name' => 'Dr. Budi Santoso, M.Kom.', 'notes' => 'Perluas pengujian regresi keamanan.', 'approved' => true],
                ['name' => 'Yulia Retnowati, S.Pd., M.T.', 'notes' => 'Lengkapi lampiran dokumentasi API.', 'approved' => true],
                ['name' => 'Rina Fitriyani, M.Kom.', 'notes' => 'Rapikan kesimpulan Bab V.', 'approved' => false],
            ],
        ]);

        $xml = $this->extractDocumentXml($binary);

        $this->assertStringContainsString('FORM PERBAIKAN', $xml);
        $this->assertStringContainsString('Karina Fauzia Setiadi', $xml);
        $this->assertStringContainsString('Dr. Budi Santoso, M.Kom.', $xml);
        $this->assertStringContainsString('Perluas pengujian regresi keamanan.', $xml);
        $this->assertStringNotContainsString('MERGEFIELD', $xml);
        $this->assertStringContainsString('✓', $xml);
    }

    public function test_sk_pembimbing_and_surat_tugas_penguji_batch_docx_build_valid_archives(): void
    {
        $generator = app(OfficialDocumentGenerator::class);

        $skBinary = $generator->buildSkPembimbingBatch([
            'letterNumber' => '138/UN40.C1/HK.00.03/2026',
            'periodLabel' => 'Periode November 2026',
            'issueDateLabel' => '12 Desember 2026',
            'rows' => [
                [
                    'nim' => '2300010',
                    'studentName' => 'Bagas & Clarissa',
                    'title' => 'Optimasi NLP Edge & Inference',
                    'supervisor1' => 'Yulia Retnowati, S.Pd., M.T.',
                    'supervisor2' => 'Siti Aminah, S.T., M.T.',
                ],
            ],
        ]);

        $skXml = $this->extractDocumentXml($skBinary);
        $this->assertStringContainsString('KEPUTUSAN DIREKTUR KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU', $skXml);
        $this->assertStringContainsString('138/UN40.C1/HK.00.03/2026', $skXml);
        $this->assertStringContainsString('2300010', $skXml);
        $this->assertStringContainsString('Bagas &amp; Clarissa', $skXml);
        $this->assertStringContainsString('Times New Roman', $skXml);
        $this->assertStringContainsString('w:orient="landscape"', $skXml);
        $this->assertStringContainsString('w:vMerge', $skXml);
        $this->assertTrue($this->archiveContainsEntry($skBinary, 'word/media/logo-upi.jpeg'));

        $stKelayakanBinary = $generator->buildSuratTugasPengujiBatch([
            'letterType' => 'st_kelayakan',
            'letterNumber' => 'B-287/UN40.C1.4.4.1/PK.03.05/2026',
            'stageLabel' => 'Sidang Kelayakan',
            'periodLabel' => 'Periode Desember 2026',
            'eventDateLabel' => 'Jumat, 19 Desember 2026',
            'issueDateLabel' => '12 Desember 2026',
            'rows' => [
                [
                    'nim' => '2300012',
                    'studentName' => 'Clarissa Putri',
                    'title' => 'Portal Layanan Sidang RPL',
                    'examiners' => ['Dian Anggraini, S.ST., M.T.', 'Hendriyana, S.T., M.Kom.'],
                    'scheduleLabel' => '08.30 - 10.00 WIB · Ruang Sidang 1',
                ],
            ],
        ]);

        $stKelXml = $this->extractDocumentXml($stKelayakanBinary);
        $this->assertStringContainsString('REKAYASA PERANGKAT LUNAK', $stKelXml);
        $this->assertStringContainsString('SURAT TUGAS', $stKelXml);
        $this->assertStringContainsString('B-287/UN40.C1.4.4.1/PK.03.05/2026', $stKelXml);
        $this->assertStringContainsString('NIPT. 920190219910328101', $stKelXml);
        $this->assertStringContainsString('Clarissa Putri', $stKelXml);
        $this->assertStringContainsString('Dian Anggraini, S.ST., M.T.', $stKelXml);
        $this->assertStringContainsString('w:orient="landscape"', $stKelXml);
        $this->assertTrue($this->archiveContainsEntry($stKelayakanBinary, 'word/media/logo-upi.jpeg'));

        $stSemproBinary = $generator->buildSuratTugasPengujiBatch([
            'letterType' => 'st_sempro',
            'letterNumber' => 'T-4619/UN40.C1/PK.03.05/2026',
            'stageLabel' => 'Seminar Proposal',
            'periodLabel' => 'Periode November 2026',
            'eventDateLabel' => 'Jumat, 11 September 2026',
            'issueDateLabel' => '11 September 2026',
            'rows' => [
                [
                    'nim' => '2300015',
                    'studentName' => 'Dimas Setiawan',
                    'title' => 'Sistem Presensi Geofencing',
                    'examiners' => ['Raditya Muhammad, M.T.'],
                    'scheduleLabel' => '09.00 WIB · Ruang Prodi RPL',
                ],
            ],
        ]);

        $stSemproXml = $this->extractDocumentXml($stSemproBinary);
        $this->assertStringContainsString('KAMPUS UPI DI CIBIRU', $stSemproXml);
        $this->assertStringContainsString('Yeni Yuniarti', $stSemproXml);
        $this->assertStringContainsString('Tembusan:', $stSemproXml);
        $this->assertStringContainsString('DAFTAR PEJABAT/PEGAWAI YANG DIBERI TUGAS', $stSemproXml);

        $stAkhirBinary = $generator->buildSuratTugasPengujiBatch([
            'letterType' => 'st_sidang_akhir',
            'letterNumber' => 'T-3989/UN40.C1/PK.03.05/2026',
            'stageLabel' => 'Sidang Akhir',
            'periodLabel' => 'Periode Agustus 2026',
            'eventDateLabel' => 'Selasa, 11 Agustus 2026',
            'issueDateLabel' => '11 Agustus 2026',
            'rows' => [
                [
                    'nim' => '2204737',
                    'studentName' => 'Ahmad Deva Tajul Muluk',
                    'title' => 'Rekomendasi Pekerjaan SBERT',
                    'examiners' => ['M. Iqbal Ardimansyah, S.T., M.Kom.'],
                    'scheduleLabel' => '08.00 WIB · Lab. RPL',
                ],
            ],
        ]);

        $stAkhirXml = $this->extractDocumentXml($stAkhirBinary);
        $this->assertStringContainsString('DAFTAR PEJABAT/PEGAWAI YANG DITUGASKAN', $stAkhirXml);
        $this->assertStringContainsString('T-3989/UN40.C1/PK.03.05/2026', $stAkhirXml);
    }

    public function test_template_resume_kehadiran_docx_matches_official_format(): void
    {
        $path = resource_path('templates/Template-Resume-Kehadiran-Sidang-RPL.docx');
        $this->assertFileExists($path);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $docXml = $zip->getFromName('word/document.xml');
        $headerXml = $zip->getFromName('word/header1.xml');
        $zip->close();

        $this->assertIsString($docXml);
        $this->assertIsString($headerXml);
        $this->assertStringContainsString('UNIVERSITAS PENDIDIKAN INDONESIA', $headerXml);
        $this->assertStringContainsString('LEMBAR RINGKASAN MATERI SIDANG', $docXml);
        $this->assertStringContainsString('A. IDENTITAS MAHASISWA', $docXml);
        $this->assertStringContainsString('B. IDENTITAS SIDANG YANG DIIKUTI', $docXml);
        $this->assertStringContainsString('C. RINGKASAN MATERI YANG DIPRESENTASIKAN', $docXml);
        $this->assertStringContainsString('Mahasiswa yang Disidangkan', $docXml);
        $this->assertStringContainsString('M. Iqbal Ardimansyah, S.T., M.Kom.', $docXml);
        $this->assertStringContainsString('w:leader="dot"', $docXml);
        $this->assertGreaterThanOrEqual(40, substr_count($docXml, '<w:tab/>'));
    }

    private function archiveContainsEntry(string $binary, string $entryName): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx_entry_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($tmp) === true);
            $found = $zip->locateName($entryName) !== false;
            $zip->close();

            return $found;
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private function extractDocumentXml(string $binary): string
    {
        $this->assertStringStartsWith('PK', $binary);

        $tmp = tempnam(sys_get_temp_dir(), 'docx_test_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($tmp) === true);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertIsString($xml);

            return $xml;
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
