<?php

namespace App\Services;

use App\Models\OfficialLetter;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class OfficialDocumentGenerator
{
    public const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const XML_NS = 'http://www.w3.org/XML/1998/namespace';

    /**
     * Bangun Kartu Bimbingan Resmi Prodi (.docx) dari template institusi.
     *
     * @param  array{
     *     studentName: string,
     *     nim: string,
     *     title: string,
     *     supervisor1: string,
     *     supervisor2: string,
     *     p1Sessions: array<int, array{date: string, topic: string, note: string, status: string}>,
     *     p2Sessions: array<int, array{date: string, topic: string, note: string, status: string}>
     * }  $data
     */
    public function buildKartuBimbingan(array $data): string
    {
        return $this->generateFromTemplate('Template-Kartu-Bimbingan.docx', function (DOMDocument $dom, DOMXPath $xpath) use ($data): void {
            $this->appendToParagraphByPrefix($dom, $xpath, 'Nama Mahasiswa', (string) ($data['studentName'] ?? '-'));
            $this->appendToParagraphByPrefix($dom, $xpath, 'NIM', (string) ($data['nim'] ?? '-'));
            $this->appendToParagraphByPrefix($dom, $xpath, 'Pembimbing I:', (string) ($data['supervisor1'] ?? '-'));
            $this->appendToParagraphByPrefix($dom, $xpath, 'Pembimbing II:', (string) ($data['supervisor2'] ?? '-'));

            $tables = $xpath->query('//w:body/w:tbl');
            if ($tables === false) {
                return;
            }

            // Table[0]: Judul Skripsi (Row 1 Cell 0)
            $titleCell = $this->findTableCell($xpath, $tables->item(0), 1, 0);
            if ($titleCell !== null) {
                $this->setCellText($dom, $xpath, $titleCell, (string) ($data['title'] ?? '-'));
            }

            // Table[1]: PEMBIMBING I (Row 1..8)
            $this->populateGuidanceTable($dom, $xpath, $tables->item(1), $data['p1Sessions'] ?? []);

            // Table[2]: PEMBIMBING II (Row 1..8)
            $this->populateGuidanceTable($dom, $xpath, $tables->item(2), $data['p2Sessions'] ?? []);
        });
    }

    /**
     * Bangun Formulir Hasil Evaluasi Seminar Proposal (.docx) dari template resmi.
     *
     * @param  array{
     *     periodLabel: string,
     *     studentName: string,
     *     nim: string,
     *     cohort: string,
     *     title: string,
     *     notes: array<int, string>
     * }  $data
     */
    public function buildFormRevisiSempro(array $data): string
    {
        return $this->generateFromTemplate('Form-Revisi-Sempro.docx', function (DOMDocument $dom, DOMXPath $xpath) use ($data): void {
            $this->replaceParagraphByPrefix(
                $dom,
                $xpath,
                'Periode',
                (string) ($data['periodLabel'] ?? 'Periode Semester Berjalan')
            );

            $tables = $xpath->query('//w:body/w:tbl');
            if ($tables === false) {
                return;
            }

            // Table[1]: Identitas Mahasiswa
            $identityTable = $tables->item(1);
            $identityRows = [
                0 => (string) ($data['studentName'] ?? '-'),
                1 => (string) ($data['nim'] ?? '-'),
                2 => (string) ($data['cohort'] ?? '-'),
                3 => (string) ($data['title'] ?? '-'),
            ];
            foreach ($identityRows as $rowIndex => $value) {
                $cell = $this->findTableCell($xpath, $identityTable, $rowIndex, 2);
                if ($cell !== null) {
                    $this->setCellText($dom, $xpath, $cell, $value);
                }
            }

            // Table[3]: Catatan Evaluator (R1..R3, Cell 1)
            $notesTable = $tables->item(3);
            $rawNotes = array_values(array_filter(
                array_map(static fn ($note): string => trim((string) $note), $data['notes'] ?? []),
                static fn (string $note): bool => $note !== ''
            ));

            if ($rawNotes === []) {
                $rawNotes = ['-'];
            }

            $slotNotes = [
                0 => $rawNotes[0],
                1 => $rawNotes[1] ?? null,
                2 => count($rawNotes) > 3
                    ? implode("\n", array_slice($rawNotes, 2))
                    : ($rawNotes[2] ?? null),
            ];

            foreach ([2, 1, 0] as $idx) {
                $noteText = $slotNotes[$idx];
                $cell = $this->findTableCell($xpath, $notesTable, $idx + 1, 1);
                if ($cell === null) {
                    continue;
                }

                if ($noteText === null) {
                    $row = $cell->parentNode;
                    $row?->parentNode?->removeChild($row);
                    continue;
                }

                $this->setCellText($dom, $xpath, $cell, $noteText);
            }
        });
    }

    /**
     * Bangun Form Catatan Perbaikan Sidang Kelayakan (.docx) dari template resmi.
     *
     * @param  array{
     *     studentName: string,
     *     nim: string,
     *     title: string,
     *     defenseDate: string,
     *     supervisor1: string,
     *     supervisor2: string,
     *     statusLabel: string,
     *     examiners: array<int, array{tataTulis?: string, penguasaanKonsep?: string, substansiPenelitian?: string}>,
     *     supervisor1Approved?: bool,
     *     supervisor2Approved?: bool,
     *     examinerApprovals?: array<int, bool>
     * }  $data
     */
    public function buildFormRevisiKelayakan(array $data): string
    {
        return $this->generateFromTemplate('Form-Revisi-Sidang-Kelayakan.docx', function (DOMDocument $dom, DOMXPath $xpath) use ($data): void {
            $tables = $xpath->query('//w:body/w:tbl');
            if ($tables === false) {
                return;
            }

            // Table[0]: Identitas Mahasiswa
            $identityTable = $tables->item(0);
            $identityValues = [
                0 => (string) ($data['studentName'] ?? '-'),
                1 => (string) ($data['nim'] ?? '-'),
                2 => (string) ($data['title'] ?? '-'),
                3 => (string) ($data['defenseDate'] ?? '-'),
                4 => (string) ($data['supervisor1'] ?? '-'),
                5 => (string) ($data['supervisor2'] ?? '-'),
            ];
            foreach ($identityValues as $rowIndex => $value) {
                $cell = $this->findTableCell($xpath, $identityTable, $rowIndex, 2);
                if ($cell !== null) {
                    $this->setCellText($dom, $xpath, $cell, $value);
                }
            }

            $examiners = array_values($data['examiners'] ?? []);
            $aspectTables = [
                1 => 'tataTulis',
                2 => 'penguasaanKonsep',
                3 => 'substansiPenelitian',
            ];

            foreach ($aspectTables as $tableIndex => $aspectKey) {
                $table = $tables->item($tableIndex);
                for ($row = 0; $row < 3; $row++) {
                    $cell = $this->findTableCell($xpath, $table, $row, 2);
                    if ($cell !== null) {
                        $value = trim((string) ($examiners[$row][$aspectKey] ?? ''));
                        $this->setCellText($dom, $xpath, $cell, $value !== '' ? $value : '-');
                    }
                }
            }

            $statusLabel = trim((string) ($data['statusLabel'] ?? 'Layak dengan perbaikan kecil/minor'));
            $this->replaceParagraphByPrefix(
                $dom,
                $xpath,
                'STATUS SIDANG KELAYAKAN',
                'STATUS SIDANG KELAYAKAN : '.($statusLabel !== '' ? $statusLabel : '-')
            );

            // Table[4]: Section C — Pengecekan penyelesaian catatan perbaikan oleh Pembimbing
            $supervisorTable = $tables->item(4);
            $sup1Approved = ! empty($data['supervisor1Approved']);
            $sup2Approved = ! empty($data['supervisor2Approved']);
            if ($supervisorTable !== null && ($sup1Approved || $sup2Approved)) {
                $bothSupApproved = $sup1Approved && $sup2Approved;
                for ($row = 2; $row <= 4; $row++) {
                    if ($bothSupApproved) {
                        $statusCell = $this->findTableCell($xpath, $supervisorTable, $row, 1);
                        if ($statusCell !== null) {
                            $this->setCellText($dom, $xpath, $statusCell, '✓');
                        }
                    }
                    if ($sup1Approved) {
                        $p1Cell = $this->findTableCell($xpath, $supervisorTable, $row, 2);
                        if ($p1Cell !== null) {
                            $this->setCellText($dom, $xpath, $p1Cell, '✓');
                        }
                    }
                    if ($sup2Approved) {
                        $p2Cell = $this->findTableCell($xpath, $supervisorTable, $row, 3);
                        if ($p2Cell !== null) {
                            $this->setCellText($dom, $xpath, $p2Cell, '✓');
                        }
                    }
                }
            }

            // Table[5]: Section D — Pengecekan penyelesaian catatan perbaikan oleh Penguji
            $examinerCheckTable = $tables->item(5);
            $examinerApprovals = array_values($data['examinerApprovals'] ?? []);
            if ($examinerCheckTable !== null) {
                for ($i = 0; $i < 3; $i++) {
                    if (empty($examinerApprovals[$i])) {
                        continue;
                    }
                    $row = $i + 1;
                    $statusCell = $this->findTableCell($xpath, $examinerCheckTable, $row, 1);
                    if ($statusCell !== null) {
                        $this->setCellText($dom, $xpath, $statusCell, '✓');
                    }
                    $parafCell = $this->findTableCell($xpath, $examinerCheckTable, $row, 2);
                    if ($parafCell !== null) {
                        $this->setCellText($dom, $xpath, $parafCell, '✓');
                    }
                }
            }
        });
    }

    /**
     * Bangun Form Perbaikan Sidang Akhir (.docx) dari template resmi.
     *
     * @param  array{
     *     studentName: string,
     *     nim: string,
     *     title: string,
     *     examiners: array<int, array{name?: string, notes?: string, approved?: bool}>
     * }  $data
     */
    public function buildFormRevisiSidangAkhir(array $data): string
    {
        return $this->generateFromTemplate('Form-Revisi-Sidang-Akhir.docx', function (DOMDocument $dom, DOMXPath $xpath) use ($data): void {
            $this->appendToParagraphByPrefix($dom, $xpath, 'Nama:', (string) ($data['studentName'] ?? '-'));
            $this->appendToParagraphByPrefix($dom, $xpath, 'NIM:', (string) ($data['nim'] ?? '-'));
            $this->appendToParagraphByPrefix($dom, $xpath, 'Judul Skripsi:', (string) ($data['title'] ?? '-'));

            $tables = $xpath->query('//w:body/w:tbl');
            if ($tables === false) {
                return;
            }

            $revisionsTable = $tables->item(0);
            $examiners = array_values($data['examiners'] ?? []);

            for ($i = 0; $i < 3; $i++) {
                $rowIndex = $i + 1;
                $name = trim((string) ($examiners[$i]['name'] ?? ''));
                $notes = trim((string) ($examiners[$i]['notes'] ?? ''));

                $nameCell = $this->findTableCell($xpath, $revisionsTable, $rowIndex, 1);
                if ($nameCell !== null) {
                    $this->setCellText($dom, $xpath, $nameCell, $name !== '' ? $name : 'Penguji '.($i + 1));
                }

                $notesCell = $this->findTableCell($xpath, $revisionsTable, $rowIndex, 2);
                if ($notesCell !== null) {
                    $this->setCellText($dom, $xpath, $notesCell, $notes !== '' ? $notes : '-');
                }

                $signatureCell = $this->findTableCell($xpath, $revisionsTable, $rowIndex, 3);
                if ($signatureCell !== null && ! empty($examiners[$i]['approved'])) {
                    $this->setCellText($dom, $xpath, $signatureCell, '✓');
                }
            }
        });
    }

    /**
     * Bangun draft SK Pembimbing Skripsi kolektif (.docx) sesuai format keputusan UPI Kampus Cibiru.
     *
     * @param  array{
     *     letterNumber: string,
     *     periodLabel: string,
     *     issueDateLabel?: string,
     *     rows: array<int, array{nim?: string, studentName?: string, title?: string, supervisor1?: string, supervisor2?: string}>
     * }  $data
     */
    public function buildSkPembimbingBatch(array $data): string
    {
        $letterNumber = trim((string) ($data['letterNumber'] ?? '138/UN40.C1/HK.00.03/'.date('Y'))) ?: '-';
        $periodLabel = trim((string) ($data['periodLabel'] ?? 'Periode Berjalan')) ?: 'Periode Berjalan';
        $periodUpper = mb_strtoupper($periodLabel);
        $issueDateLabel = trim((string) ($data['issueDateLabel'] ?? now()->format('d M Y'))) ?: now()->format('d M Y');
        $rows = array_values($data['rows'] ?? []);

        $body = '';
        $body .= $this->docxLogoParagraphXml('center', 640000, 635000, 120);
        $body .= $this->docxParagraphXml('KEPUTUSAN DIREKTUR KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU', false, 'center', 22, 20);
        $body .= $this->docxParagraphXml('NOMOR '.$letterNumber, false, 'center', 22, 20);
        $body .= $this->docxParagraphXml('TENTANG', false, 'center', 22, 80);
        $body .= $this->docxParagraphXml(
            'PENETAPAN DOSEN PEMBIMBING SKRIPSI PROGRAM STUDI REKAYASA PERANGKAT LUNAK KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU '.$periodUpper,
            false,
            'center',
            22,
            100
        );
        $body .= $this->docxParagraphXml('DIREKTUR KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU,', false, 'left', 22, 100);

        $consideransRows = [
            ['Menimbang', ':', 'a.', 'bahwa Universitas Pendidikan Indonesia Kampus Daerah Cibiru sebagai lembaga pendidikan tinggi mempunyai kewajiban menyelenggarakan pendidikan akademik yang bermutu, termasuk dalam pelaksanaan penulisan skripsi mahasiswa sebagai salah satu syarat penyelesaian studi pada program sarjana;'],
            ['', '', 'b.', 'bahwa untuk menjamin kelancaran, ketertiban, dan mutu pelaksanaan penulisan skripsi mahasiswa, diperlukan adanya dosen pembimbing yang memiliki kompetensi akademik dan keahlian sesuai dengan bidang ilmu serta topik skripsi mahasiswa;'],
            ['', '', 'c.', 'bahwa dosen yang ditugaskan sebagai pembimbing skripsi harus ditetapkan secara resmi agar pelaksanaan pembimbing skripsi dapat berjalan sesuai dengan ketentuan akademik yang berlaku di Universitas Pendidikan Indonesia Kampus Daerah Cibiru;'],
            ['', '', 'd.', 'bahwa berdasarkan pertimbangan sebagaimana dimaksud dalam huruf a, huruf b, dan huruf c, dipandang perlu menetapkan Dosen Pembimbing Skripsi dengan Surat Keputusan Direktur Universitas Pendidikan Indonesia Kampus Daerah Cibiru;'],
            ['Mengingat', ':', '1.', 'Undang-Undang Nomor 12 Tahun 2012 tentang Pendidikan Tinggi (Lembaran Negara Republik Indonesia Tahun 2012 Nomor 158, Tambahan Lembaran Negara Republik Indonesia Nomor 5336);'],
            ['', '', '2.', 'Peraturan Pemerintah Nomor 4 Tahun 2014 tentang Penyelenggaraan Pendidikan Tinggi dan Pengelolaan Perguruan Tinggi (Lembaran Negara Republik Indonesia Tahun 2014 Nomor 16, Tambahan Lembaran Negara Republik Indonesia Nomor 5500);'],
            ['', '', '3.', 'Peraturan Pemerintah Nomor 15 Tahun 2014 tentang Statuta Universitas Pendidikan Indonesia (Lembaran Negara Republik Indonesia Tahun 2014 Nomor 41, Tambahan Lembaran Negara Republik Indonesia Nomor 5509);'],
            ['', '', '4.', 'Peraturan Pemerintah Nomor 26 Tahun 2015 tentang Bentuk dan Mekanisme Pendanaan Perguruan Tinggi Negeri Badan Hukum sebagaimana telah diubah dengan Peraturan Pemerintah Nomor 8 Tahun 2020;'],
            ['', '', '5.', 'Peraturan Majelis Wali Amanat Nomor 03/PER/MWA UPI/2015 tentang Peraturan Pelaksanaan Peraturan Pemerintah Nomor 15 Tahun 2014 tentang Statuta Universitas Pendidikan Indonesia sebagaimana telah diubah terakhir dengan Peraturan Majelis Wali Amanat Nomor 04 Tahun 2023;'],
            ['', '', '6.', 'Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional;'],
            ['', '', '7.', 'Peraturan Rektor Universitas Pendidikan Indonesia Nomor 38 Tahun 2026 tentang Penyelenggaraan Pendidikan Universitas Pendidikan Indonesia;'],
            ['', '', '8.', "Keputusan Rektor UPI:\na. No. 1745/J33/KL.02.04/2022 tentang Pembentukan Kampus Daerah di Lingkungan UPI;\nb. No. 124/UN40/HK.02/2021 tentang Pembukaan Program Studi di Lingkungan UPI;\nc. No. 1947/UN40/KP.09.04/2025 tentang Pengangkatan Pejabat Struktural UPI Periode 2025-2030;"],
        ];
        $body .= $this->docxBorderlessFourColTableXml([1450, 220, 420, 8150], $consideransRows);

        $body .= $this->docxParagraphXml('MEMUTUSKAN:', false, 'center', 22, 80, 120);

        $decreeRows = [
            ['Menetapkan', ':', 'KEPUTUSAN DIREKTUR TENTANG SK PENETAPAN DOSEN PEMBIMBING SKRIPSI BAGI MAHASISWA PROGRAM STUDI REKAYASA PERANGKAT LUNAK UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS DI CIBIRU '.$periodUpper.' SEBAGAI TERCANTUM DALAM LAMPIRAN YANG MERUPAKAN BAGIAN TIDAK TERPISAHKAN DARI SURAT KEPUTUSAN INI.'],
            ['KESATU', ':', 'Dosen Pembimbing Skripsi sebagaimana dimaksud dalam Diktum Diatas bertugas membimbing, mengarahkan, dan mengevaluasi mahasiswa dalam penyusunan skripsi sesuai dengan ketentuan akademik yang berlaku di Universitas Pendidikan Indonesia di Cibiru.'],
            ['KEDUA', ':', 'Dalam melaksanakan tugasnya, Dosen Pembimbing Skripsi wajib berpedoman pada peraturan akademik, pedoman penulisan skripsi, serta ketentuan lain yang ditetapkan oleh Universitas Pendidikan Indonesia di Cibiru.'],
            ['KETIGA', ':', 'Keputusan ini mulai berlaku pada tanggal ditetapkan.'],
        ];
        $body .= $this->docxBorderlessThreeColTableXml([1450, 220, 8570], $decreeRows, 'both', 22, 60);

        $body .= $this->docxRightBlockXml([
            ['Ditetapkan di Bandung', false, 20],
            ['Pada tanggal '.$issueDateLabel, false, 40],
            ['DIREKTUR,', false, 560],
            ['KARIM SURYADI', false, 40],
        ], 5800, 4440);

        // Section 1 ends: F4 Portrait (8.5 x 13 in = 12240 x 18720 dxa)
        $body .= $this->docxSectionBreakXml(12240, 18720, false, 1000, 1000, 1000, 1100);

        // Section 2 (Landscape): Lampiran SK
        $body .= $this->docxLampiranHeaderBlockXml([
            'LAMPIRAN KEPUTUSAN DIREKTUR',
            'KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU',
            'NOMOR '.$letterNumber,
            'TENTANG',
            'PENETAPAN DOSEN PEMBIMBING SKRIPSI PROGRAM STUDI REKAYASA PERANGKAT LUNAK KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU '.$periodUpper.'.',
        ], 8200, 6600);

        $body .= $this->docxParagraphXml('SUSUNAN DOSEN PEMBIMBING SKRIPSI PROGRAM STUDI REKAYASA PERANGKAT LUNAK', false, 'center', 20, 20, 120);
        $body .= $this->docxParagraphXml('KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU', false, 'center', 20, 20);
        $body .= $this->docxParagraphXml($periodUpper, false, 'center', 20, 120);

        $studentGroups = [];
        foreach ($rows as $idx => $row) {
            $studentGroups[] = [
                'no' => (string) ($idx + 1),
                'nim' => trim((string) ($row['nim'] ?? '-')) ?: '-',
                'name' => trim((string) ($row['studentName'] ?? '-')) ?: '-',
                'title' => trim((string) ($row['title'] ?? '-')) ?: '-',
                'lecturers' => [
                    trim((string) ($row['supervisor1'] ?? '-')) ?: '-',
                    trim((string) ($row['supervisor2'] ?? '-')) ?: '-',
                ],
            ];
        }
        if ($studentGroups === []) {
            $studentGroups[] = ['no' => '1', 'nim' => '-', 'name' => '-', 'title' => '-', 'lecturers' => ['-', '-']];
        }

        $body .= $this->docxGroupedAssignmentTableXml(
            ['NO.', 'NIM', 'NAMA', 'Judul Skripsi', 'PEMBIMBING'],
            [620, 1300, 2600, 5600, 600, 4080],
            $studentGroups,
            'D9D9D9',
            true
        );

        $body .= $this->docxRightBlockXml([
            ['DIREKTUR,', false, 560],
            ['KARIM SURYADI', false, 40],
        ], 9800, 5000);

        // Final section: F4 Landscape (16838 x 11906 dxa)
        $finalSectPr = '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="900" w:right="1000" w:bottom="900" w:left="1000"/></w:sectPr>';

        return $this->wrapXmlDocx($body, $finalSectPr, true);
    }

    /**
     * Bangun draft Surat Tugas Penguji kolektif (.docx) sesuai template Sempro, Sidang Kelayakan, atau Sidang Akhir.
     *
     * @param  array{
     *     letterType?: string,
     *     letterNumber: string,
     *     stageLabel: string,
     *     periodLabel: string,
     *     eventDateLabel?: string,
     *     issueDateLabel?: string,
     *     rows: array<int, array{nim?: string, studentName?: string, title?: string, examiners?: array<int, string>, scheduleLabel?: string}>
     * }  $data
     */
    public function buildSuratTugasPengujiBatch(array $data): string
    {
        $stageLabel = trim((string) ($data['stageLabel'] ?? 'Sidang Tugas Akhir')) ?: 'Sidang Tugas Akhir';
        $letterType = trim((string) ($data['letterType'] ?? ''));
        if ($letterType === '') {
            $lowerStage = mb_strtolower($stageLabel);
            $letterType = match (true) {
                str_contains($lowerStage, 'kelayakan') => OfficialLetter::TYPE_ST_KELAYAKAN,
                str_contains($lowerStage, 'proposal') || str_contains($lowerStage, 'sempro') => OfficialLetter::TYPE_ST_SEMPRO,
                default => OfficialLetter::TYPE_ST_SIDANG_AKHIR,
            };
        }

        if ($letterType === OfficialLetter::TYPE_ST_KELAYAKAN) {
            return $this->buildSuratTugasKelayakan($data);
        }

        return $this->buildSuratTugasDirekturKampus($data, $letterType);
    }

    /**
     * Surat Tugas Penguji Sidang Kelayakan (Ketua Prodi RPL + Lampiran Landscape 6 kolom).
     *
     * @param  array<string, mixed>  $data
     */
    private function buildSuratTugasKelayakan(array $data): string
    {
        $letterNumber = trim((string) ($data['letterNumber'] ?? 'B-287/UN40.C1.4.4.1/PK.03.05/'.date('Y'))) ?: '-';
        $eventDateLabel = trim((string) ($data['eventDateLabel'] ?? '-')) ?: '-';
        $issueDateLabel = trim((string) ($data['issueDateLabel'] ?? now()->format('d M Y'))) ?: now()->format('d M Y');
        $rows = array_values($data['rows'] ?? []);

        $body = '';
        $body .= $this->docxKopSuratXml([
            ['KEMENTERIAN PENDIDIKAN TINGGI, SAINS,', true, 22],
            ['DAN TEKNOLOGI', true, 22],
            ['UNIVERSITAS PENDIDIKAN INDONESIA', true, 22],
            ['REKAYASA PERANGKAT LUNAK', true, 22],
            ['Jalan Raya Cibiru Km. 15 Bandung 40393 Telepon: (022) 7801840,', false, 18],
            ['Faksimile: Laman http://kd-cibiru.upi.edu; surel/e-mail: kampus_cibiru@upi.edu', false, 18],
        ]);

        $body .= $this->docxParagraphXml('SURAT TUGAS', true, 'center', 24, 20, 140, true);
        $body .= $this->docxParagraphXml('Nomor: '.$letterNumber, false, 'center', 22, 160);

        $body .= $this->docxBorderlessThreeColTableXml([1700, 240, 8100], [
            ['Nama', ':', 'M. Iqbal Ardimansyah, S.T., M.Kom.'],
            ['NIP', ':', '920190219910328101'],
            ['Pangkat/Gol', ':', 'Penata – III/c'],
            ['Jabatan', ':', 'Ketua Program Studi Rekayasa Perangkat Lunak'],
            ['Instansi', ':', 'Kampus Universitas Pendidikan Indonesia di Cibiru'],
        ], 'left', 22, 30);

        $body .= $this->docxParagraphXml(
            'memberikan tugas kepada mereka yang namanya tercantum pada lampiran untuk menjadi Penguji dan Peserta Ujian Sidang Kelayakan Program Studi Rekayasa Perangkat Lunak yang akan dilaksanakan pada :',
            false,
            'left',
            22,
            100,
            80
        );
        $body .= $this->docxBorderlessThreeColTableXml([1700, 240, 8100], [
            ['Hari, Tanggal', ':', $eventDateLabel],
        ], 'left', 22, 80);
        $body .= $this->docxParagraphXml(
            'Dengan ketentuan mengkondisikan semua hal yang berkaitan dengan tugasnya sebagai Dosen/Tendik atau sebagai ketua pada satu kegiatan dan memberikan laporan setelah selesai bertugas kepada pimpinan.',
            false,
            'left',
            22,
            80,
            60
        );
        $body .= $this->docxParagraphXml(
            'Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.',
            false,
            'left',
            22,
            200
        );

        $body .= $this->docxRightBlockXml([
            [$issueDateLabel, false, 20],
            ['Ketua Prodi RPL', false, 560],
            ['M. Iqbal Ardimansyah, ST, M.Kom.', true, 20],
            ['NIPT. 920190219910328101', false, 40],
        ], 5500, 4540);

        // Section 1 ends: Letter Portrait (12240 x 15840 dxa)
        $body .= $this->docxSectionBreakXml(12240, 15840, false, 900, 1100, 900, 1100);

        // Section 2 (Landscape): Lampiran
        $body .= $this->docxLampiranHeaderBlockXml([
            'LAMPIRAN SURAT',
            'NOMOR : '.$letterNumber,
            'TANGGAL : '.$issueDateLabel,
        ], 8600, 5200);

        $body .= $this->docxParagraphXml('DAFTAR PESERTA DAN PEGAWAI YANG DIBERI TUGAS', false, 'center', 22, 120, 80);

        $studentGroups = [];
        foreach ($rows as $idx => $row) {
            $examiners = array_values(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $row['examiners'] ?? []
            ), static fn (string $v): bool => $v !== ''));

            $studentGroups[] = [
                'no' => (string) ($idx + 1),
                'nim' => trim((string) ($row['nim'] ?? '-')) ?: '-',
                'name' => trim((string) ($row['studentName'] ?? '-')) ?: '-',
                'title' => mb_strtoupper(trim((string) ($row['title'] ?? '-')) ?: '-'),
                'lecturers' => $examiners !== [] ? $examiners : ['-'],
            ];
        }
        if ($studentGroups === []) {
            $studentGroups[] = ['no' => '1', 'nim' => '-', 'name' => '-', 'title' => '-', 'lecturers' => ['-']];
        }

        $body .= $this->docxGroupedAssignmentTableXml(
            ['NO.', 'NIM', 'NAMA', 'JUDUL SKRIPSI', 'PENGUJI'],
            [620, 1300, 2500, 4500, 620, 4300],
            $studentGroups,
            'D9D9D9',
            false
        );

        $body .= $this->docxRightBlockXml([
            ['Ketua Prodi RPL', false, 560],
            ['M. Iqbal Ardimansyah, ST, M.Kom.', true, 20],
            ['NIPT. 920190219910328101', false, 40],
        ], 9000, 4840);

        // Final section: Letter Landscape (15840 x 12240 dxa)
        $finalSectPr = '<w:sectPr><w:pgSz w:w="15840" w:h="12240" w:orient="landscape"/><w:pgMar w:top="900" w:right="1000" w:bottom="900" w:left="1000"/></w:sectPr>';

        return $this->wrapXmlDocx($body, $finalSectPr, true);
    }

    /**
     * Surat Tugas Penguji Seminar Proposal & Sidang Akhir (a.n Direktur / Wakil Direktur Bidang Sumber Daya Dan Kemitraan).
     *
     * @param  array<string, mixed>  $data
     */
    private function buildSuratTugasDirekturKampus(array $data, string $letterType): string
    {
        $isSempro = $letterType === OfficialLetter::TYPE_ST_SEMPRO;
        $letterNumber = trim((string) ($data['letterNumber'] ?? 'T-001/UN40.C1/PK.03.05/'.date('Y'))) ?: '-';
        $periodLabel = trim((string) ($data['periodLabel'] ?? 'Periode Berjalan')) ?: 'Periode Berjalan';
        $eventDateLabel = trim((string) ($data['eventDateLabel'] ?? '-')) ?: '-';
        $issueDateLabel = trim((string) ($data['issueDateLabel'] ?? now()->format('d M Y'))) ?: now()->format('d M Y');
        $rows = array_values($data['rows'] ?? []);

        $body = '';
        $body .= $this->docxKopSuratXml([
            ['KEMENTERIAN PENDIDIKAN, SAINS,', false, 20],
            ['DAN TEKNOLOGI', false, 20],
            ['UNIVERSITAS PENDIDIKAN INDONESIA', false, 20],
            ['KAMPUS UPI DI CIBIRU', true, 22],
            ['Jalan Raya Cibiru Km. 15 Bandung 40393', false, 18],
            ['Laman http://kd-cibiru.upi.edu; surel/e-mail: kampus_cibiru@upi.edu', false, 18],
        ]);

        $body .= $this->docxParagraphXml('SURAT TUGAS', false, 'center', 22, 20, 120);
        $body .= $this->docxParagraphXml('Nomor: '.$letterNumber, false, 'center', 22, 160);

        $body .= $this->docxParagraphXml(
            $isSempro ? 'Direktur Kampus Universitas Pendidikan Indonesia di Cibiru:' : 'Direktur Kampus UPI di Cibiru:',
            false,
            'left',
            22,
            60
        );
        $body .= $this->docxBorderlessThreeColTableXml([1700, 240, 7760], [
            ['Nama', ':', $isSempro ? 'Prof. Dr. H. Karim Suryadi, M.Si.' : 'Prof. Dr. H. Karim Suryadi, M.Si..'],
            ['NIP', ':', '197008141994021001'],
            ['Pangkat/Gol', ':', 'Pembina Utama – IV/e'],
            ['Jabatan', ':', 'Direktur'],
            ['Unit', ':', 'Kampus UPI di Cibiru'],
        ], 'left', 22, 20);

        $assignmentText = $isSempro
            ? 'memberikan tugas kepada mereka yang namanya tercantum pada lampiran untuk menjadi Penguji dan Peserta Ujian Seminar Proposal Program Studi Rekayasa Perangkat Lunak '.$periodLabel.' yang akan dilaksanakan pada:'
            : 'memberikan tugas kepada mereka yang namanya tercantum pada lampiran untuk menjadi Penguji dan Peserta Ujian Sidang Skripsi Program Studi Rekayasa Perangkat Lunak '.$periodLabel.' yang akan dilaksanakan pada:';
        $body .= $this->docxParagraphXml($assignmentText, false, 'both', 22, 100, 80);

        $body .= $this->docxBorderlessThreeColTableXml([1700, 240, 7760], [
            [$isSempro ? 'Hari. Tanggal' : 'Hari/Tanggal', ':', $eventDateLabel],
            ['Waktu', ':', '08.00 WIB s/d Selesai'],
            ['Tempat', ':', $isSempro ? 'Ruang Prodi RPL' : 'Lab. RPL, Lab. iMac, dan Lab. Pengujian Perangkat Lunak'],
            ['Jadwal', ':', 'Terlampir'],
        ], 'left', 22, 20);

        $ruleText = $isSempro
            ? 'Dengan ketentuan mengkondisikan semua hal yang berkaitan dengan tugasnya sebagai Dosen/Tendik atau sebagai ketua pada satu kegiatan dan memberikan laporan setelah selesai bertugas kepada pimpinan.'
            : 'Dengan ketentuan mengkondisikan semua hal yang berkaitan dengan tugasnya sebagai Dosen atau sebagai ketua pada satu kegiatan dan memberikan laporan setelah selesai bertugas kepada pimpinan.';
        $body .= $this->docxParagraphXml($ruleText, false, 'both', 22, 80, 60);
        $body .= $this->docxParagraphXml('Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.', false, 'both', 22, 180);

        $signLines = $isSempro
            ? [
                [$issueDateLabel, false, 20],
                ['a.n Direktur', false, 20],
                ['Wakil Direktur Bidang', false, 20],
                ['Sumber Daya Dan Kemitraan,', false, 560],
                ['Yeni Yuniarti', false, 20],
                ['NIP 197001172008122001', false, 40],
            ]
            : [
                [$issueDateLabel, false, 20],
                ['a.n Direktur', false, 20],
                ['Wakil Direktur Bidang Sumber Daya', false, 20],
                ['Dan Kemitraan,', false, 560],
                ['Yeni Yuniarti', false, 20],
                ['NIP 197001172008122001', false, 40],
            ];
        $body .= $this->docxRightBlockXml($signLines, 5300, 4400);

        $body .= $this->docxParagraphXml('Tembusan:', false, 'left', 20, 20, 80);
        $body .= $this->docxParagraphXml('1. Direktur;', false, 'left', 20, 10);
        $body .= $this->docxParagraphXml('2. Kepala Seksi;', false, 'left', 20, 10);
        $body .= $this->docxParagraphXml($isSempro ? '3. Ketua Prodi' : '3. Ketua Prodi.', false, 'left', 20, 40);

        // Section 1 ends: A4 Portrait (11906 x 16838 dxa)
        $body .= $this->docxSectionBreakXml(11906, 16838, false, 900, 1100, 900, 1100);

        // Section 2 (A4 Portrait): Lampiran 1 — Daftar Pejabat/Pegawai Yang Diberi Tugas (5 kolom flat)
        $body .= $this->docxLampiranHeaderBlockXml([
            'Lampiran Surat Tugas',
            'Nomor   : '.$letterNumber,
            'Tanggal : '.$issueDateLabel,
        ], 4900, 4800);

        $body .= $this->docxParagraphXml(
            $isSempro ? 'DAFTAR PEJABAT/PEGAWAI YANG DIBERI TUGAS' : 'DAFTAR PEJABAT/PEGAWAI YANG DITUGASKAN',
            false,
            'center',
            22,
            120,
            80
        );

        $uniqueExaminers = [];
        foreach ($rows as $row) {
            foreach (($row['examiners'] ?? []) as $examinerName) {
                $clean = trim((string) $examinerName);
                if ($clean !== '' && ! in_array($clean, $uniqueExaminers, true)) {
                    $uniqueExaminers[] = $clean;
                }
            }
        }
        if ($uniqueExaminers === []) {
            $uniqueExaminers[] = '-';
        }

        $flatRows = [];
        foreach ($uniqueExaminers as $idx => $examinerName) {
            $flatRows[] = [
                ($idx + 1).'.',
                $examinerName,
                '-',
                '-',
                'Penguji',
            ];
        }

        $body .= $this->docxTableXml(
            ['No', 'Nama', 'NIP', 'Pangkat/Gol', 'Jabatan'],
            [620, 3580, 2100, 1800, 1600],
            $flatRows,
            '',
            ['center', 'left', 'center', 'left', $isSempro ? 'left' : 'center'],
            ['center', 'center', 'center', 'center', 'center']
        );

        $signLinesNoDate = array_slice($signLines, 1);
        $body .= $this->docxRightBlockXml($signLinesNoDate, 5300, 4400, 160);

        // Section 2 ends: A4 Portrait
        $body .= $this->docxSectionBreakXml(11906, 16838, false, 900, 1100, 900, 1100);

        // Section 3 (A4 Landscape): Lampiran Daftar Peserta & Jadwal Pengujian
        $stageUpper = $isSempro ? 'SEMINAR PROPOSAL' : 'SIDANG SKRIPSI / AKHIR';
        $body .= $this->docxParagraphXml('LAMPIRAN JADWAL DAN PESERTA '.$stageUpper, true, 'center', 22, 20);
        $body .= $this->docxParagraphXml('NOMOR : '.$letterNumber.' · TANGGAL : '.$issueDateLabel, false, 'center', 20, 120);

        $studentGroups = [];
        foreach ($rows as $idx => $row) {
            $examiners = array_values(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $row['examiners'] ?? []
            ), static fn (string $v): bool => $v !== ''));
            $scheduleSuffix = trim((string) ($row['scheduleLabel'] ?? ''));
            $titleText = trim((string) ($row['title'] ?? '-')) ?: '-';
            if ($scheduleSuffix !== '' && $scheduleSuffix !== '-') {
                $titleText .= "\nJadwal: ".$scheduleSuffix;
            }

            $studentGroups[] = [
                'no' => (string) ($idx + 1),
                'nim' => trim((string) ($row['nim'] ?? '-')) ?: '-',
                'name' => trim((string) ($row['studentName'] ?? '-')) ?: '-',
                'title' => $titleText,
                'lecturers' => $examiners !== [] ? $examiners : ['-'],
            ];
        }
        if ($studentGroups === []) {
            $studentGroups[] = ['no' => '1', 'nim' => '-', 'name' => '-', 'title' => '-', 'lecturers' => ['-']];
        }

        $body .= $this->docxGroupedAssignmentTableXml(
            ['NO.', 'NIM', 'NAMA', 'JUDUL & JADWAL SIDANG', 'PENGUJI'],
            [620, 1300, 2500, 4900, 620, 4900],
            $studentGroups,
            '',
            false
        );

        $finalSectPr = '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="900" w:right="1000" w:bottom="900" w:left="1000"/></w:sectPr>';

        return $this->wrapXmlDocx($body, $finalSectPr, true);
    }

    /**
     * @param  array<int, array{date: string, topic: string, note: string, status: string}>  $sessions
     */
    private function populateGuidanceTable(DOMDocument $dom, DOMXPath $xpath, ?\DOMNode $table, array $sessions): void
    {
        if (! $table instanceof DOMElement) {
            return;
        }

        $maxSlots = min(8, count($sessions));
        for ($i = 0; $i < $maxSlots; $i++) {
            $row = $i + 1;
            $session = $sessions[$i];

            $columns = [
                0 => (string) ($i + 1),
                1 => (string) ($session['date'] ?? '-'),
                2 => (string) ($session['topic'] ?? '-'),
                3 => (string) ($session['note'] ?? '-'),
                4 => (string) ($session['status'] ?? 'Menunggu'),
            ];

            foreach ($columns as $colIndex => $value) {
                $cell = $this->findTableCell($xpath, $table, $row, $colIndex);
                if ($cell !== null) {
                    $this->setCellText($dom, $xpath, $cell, $value !== '' ? $value : '-');
                }
            }
        }
    }

    private function generateFromTemplate(string $templateFilename, callable $mutator): string
    {
        $templatePath = resource_path('templates/'.$templateFilename);
        if (! is_file($templatePath)) {
            throw new RuntimeException('Template dokumen resmi tidak ditemukan: '.$templateFilename);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'sinergo_docx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk dokumen Word.');
        }

        try {
            if (! copy($templatePath, $tempPath)) {
                throw new RuntimeException('Gagal menyalin template dokumen resmi.');
            }

            $zip = new ZipArchive;
            if ($zip->open($tempPath) !== true) {
                throw new RuntimeException('Gagal membuka arsip template DOCX.');
            }

            $documentXml = $zip->getFromName('word/document.xml');
            if ($documentXml === false) {
                $zip->close();
                throw new RuntimeException('Berkas word/document.xml tidak ditemukan di template.');
            }

            $dom = new DOMDocument;
            $dom->preserveWhiteSpace = true;
            $dom->formatOutput = false;

            if (! $dom->loadXML($documentXml)) {
                $zip->close();
                throw new RuntimeException('Gagal mem-parsing XML dokumen template.');
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', self::WORD_NS);

            $mutator($dom, $xpath);

            $updatedXml = $dom->saveXML();
            if ($updatedXml === false) {
                $zip->close();
                throw new RuntimeException('Gagal menyusun ulang XML dokumen hasil.');
            }

            $zip->addFromString('word/document.xml', $updatedXml);
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas DOCX.');
            }

            return $binary;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    private function findTableCell(DOMXPath $xpath, ?\DOMNode $table, int $rowIndex, int $cellIndex): ?DOMElement
    {
        if (! $table instanceof DOMElement) {
            return null;
        }

        $rows = $xpath->query('./w:tr', $table);
        if ($rows === false) {
            return null;
        }

        $row = $rows->item($rowIndex);
        if (! $row instanceof DOMElement) {
            return null;
        }

        $cells = $xpath->query('./w:tc', $row);
        if ($cells === false) {
            return null;
        }

        $cell = $cells->item($cellIndex);

        return $cell instanceof DOMElement ? $cell : null;
    }

    private function appendToParagraphByPrefix(DOMDocument $dom, DOMXPath $xpath, string $prefix, string $value): void
    {
        $paragraphs = $xpath->query('//w:body/w:p');
        if ($paragraphs === false) {
            return;
        }

        foreach ($paragraphs as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            $text = trim((string) preg_replace('/\s+/', ' ', $paragraph->textContent));
            if (! str_starts_with($text, $prefix)) {
                continue;
            }

            $run = $dom->createElementNS(self::WORD_NS, 'w:r');
            $runs = $xpath->query('./w:r', $paragraph);
            if ($runs !== false && $runs->length > 0) {
                $lastRun = $runs->item($runs->length - 1);
                if ($lastRun instanceof DOMElement) {
                    $rPr = $xpath->query('./w:rPr', $lastRun)?->item(0);
                    if ($rPr instanceof DOMElement) {
                        $run->appendChild($rPr->cloneNode(true));
                    }
                }
            }

            $this->appendMultilineTextToRun($dom, $run, ' '.trim($value));
            $paragraph->appendChild($run);

            return;
        }
    }

    private function replaceParagraphByPrefix(DOMDocument $dom, DOMXPath $xpath, string $prefix, string $value): void
    {
        $paragraphs = $xpath->query('//w:body/w:p');
        if ($paragraphs === false) {
            return;
        }

        foreach ($paragraphs as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            $text = trim((string) preg_replace('/\s+/', ' ', $paragraph->textContent));
            if (! str_starts_with($text, $prefix)) {
                continue;
            }

            $clonedRPr = null;
            $firstRun = $xpath->query('./w:r', $paragraph)?->item(0);
            if ($firstRun instanceof DOMElement) {
                $rPr = $xpath->query('./w:rPr', $firstRun)?->item(0);
                if ($rPr instanceof DOMElement) {
                    $clonedRPr = $rPr->cloneNode(true);
                }
            }

            $this->clearParagraphContent($paragraph);

            $run = $dom->createElementNS(self::WORD_NS, 'w:r');
            if ($clonedRPr !== null) {
                $run->appendChild($clonedRPr);
            }
            $this->appendMultilineTextToRun($dom, $run, trim($value));
            $paragraph->appendChild($run);

            return;
        }
    }

    private function setCellText(DOMDocument $dom, DOMXPath $xpath, DOMElement $cell, string $text): void
    {
        $paragraphs = $xpath->query('./w:p', $cell);
        $firstParagraph = $paragraphs !== false ? $paragraphs->item(0) : null;

        if (! $firstParagraph instanceof DOMElement) {
            $firstParagraph = $dom->createElementNS(self::WORD_NS, 'w:p');
            $cell->appendChild($firstParagraph);
        } elseif ($paragraphs !== false) {
            for ($i = $paragraphs->length - 1; $i >= 1; $i--) {
                $extra = $paragraphs->item($i);
                if ($extra !== null) {
                    $cell->removeChild($extra);
                }
            }
        }

        $clonedRPr = null;
        $firstRun = $xpath->query('./w:r', $firstParagraph)?->item(0);
        if ($firstRun instanceof DOMElement) {
            $rPr = $xpath->query('./w:rPr', $firstRun)?->item(0);
            if ($rPr instanceof DOMElement) {
                $clonedRPr = $rPr->cloneNode(true);
            }
        } else {
            $pPrRPr = $xpath->query('./w:pPr/w:rPr', $firstParagraph)?->item(0);
            if ($pPrRPr instanceof DOMElement) {
                $clonedRPr = $pPrRPr->cloneNode(true);
            }
        }

        $this->clearParagraphContent($firstParagraph);

        $run = $dom->createElementNS(self::WORD_NS, 'w:r');
        if ($clonedRPr !== null) {
            $run->appendChild($clonedRPr);
        }
        $this->appendMultilineTextToRun($dom, $run, trim($text) !== '' ? trim($text) : '-');
        $firstParagraph->appendChild($run);
    }

    private function clearParagraphContent(DOMElement $paragraph): void
    {
        for ($i = $paragraph->childNodes->length - 1; $i >= 0; $i--) {
            $child = $paragraph->childNodes->item($i);
            if ($child !== null && ! ($child instanceof DOMElement && $child->localName === 'pPr')) {
                $paragraph->removeChild($child);
            }
        }
    }

    private function appendMultilineTextToRun(DOMDocument $dom, DOMElement $run, string $text): void
    {
        $sanitized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $sanitized);

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $run->appendChild($dom->createElementNS(self::WORD_NS, 'w:br'));
            }
            $t = $dom->createElementNS(self::WORD_NS, 'w:t');
            $t->setAttributeNS(self::XML_NS, 'xml:space', 'preserve');
            $t->appendChild($dom->createTextNode($line));
            $run->appendChild($t);
        }
    }

    private function escapeXml(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function docxParagraphXml(
        string $text,
        bool $bold = false,
        string $align = 'left',
        int $halfPoints = 22,
        int $spaceAfter = 40,
        int $spaceBefore = 0,
        bool $underline = false
    ): string {
        $jc = in_array($align, ['left', 'center', 'right', 'both'], true) ? $align : 'left';
        $bXml = $bold ? '<w:b/>' : '';
        $uXml = $underline ? '<w:u w:val="single"/>' : '';
        $beforeAttr = $spaceBefore > 0 ? ' w:before="'.$spaceBefore.'"' : '';
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $runsXml = '';
        foreach ($lines as $idx => $line) {
            $br = $idx > 0 ? '<w:br/>' : '';
            $runsXml .= '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>'
                .$bXml.$uXml.'<w:sz w:val="'.$halfPoints.'"/><w:szCs w:val="'.$halfPoints.'"/></w:rPr>'
                .$br.'<w:t xml:space="preserve">'.$this->escapeXml($line).'</w:t></w:r>';
        }

        return '<w:p><w:pPr><w:jc w:val="'.$jc.'"/><w:spacing'.$beforeAttr.' w:after="'.$spaceAfter.'"/></w:pPr>'.$runsXml.'</w:p>';
    }

    private function docxLogoDrawingXml(int $cx = 680000, int $cy = 674500, string $relId = 'rIdLogo'): string
    {
        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:docPr id="1" name="Logo UPI"/>'
            .'<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            .'<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            .'<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:nvPicPr><pic:cNvPr id="1" name="logo-upi.jpeg"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$relId.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    private function docxLogoParagraphXml(string $align = 'center', int $cx = 640000, int $cy = 635000, int $spaceAfter = 100): string
    {
        return '<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:after="'.$spaceAfter.'"/></w:pPr>'
            .$this->docxLogoDrawingXml($cx, $cy).'</w:p>';
    }

    /**
     * Kop surat institusi dengan logo UPI di kiri, teks rata tengah, dan 1 garis horizontal hitam tebal.
     *
     * @param  array<int, array{0: string, 1: bool, 2: int}>  $lines
     */
    private function docxKopSuratXml(array $lines): string
    {
        $textParagraphs = '';
        foreach ($lines as [$text, $bold, $size]) {
            $textParagraphs .= $this->docxParagraphXml($text, $bold, 'center', $size, 15);
        }

        $logoCell = '<w:tc><w:tcPr><w:tcW w:w="1600" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr>'
            .$this->docxLogoParagraphXml('center', 760000, 754000, 0).'</w:tc>';
        $textCell = '<w:tc><w:tcPr><w:tcW w:w="8400" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr>'
            .$textParagraphs.'</w:tc>';

        $tbl = '<w:tbl><w:tblPr><w:tblW w:w="10000" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:right w:val="none"/>'
            .'<w:insideH w:val="none"/><w:insideV w:val="none"/>'
            .'<w:bottom w:val="single" w:sz="18" w:space="0" w:color="000000"/>'
            .'</w:tblBorders></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="1600"/><w:gridCol w:w="8400"/></w:tblGrid>'
            .'<w:tr>'.$logoCell.$textCell.'</w:tr></w:tbl>';

        return $tbl.$this->docxParagraphXml('', false, 'left', 16, 120);
    }

    private function docxSectionBreakXml(
        int $width,
        int $height,
        bool $landscape,
        int $top = 900,
        int $right = 1000,
        int $bottom = 900,
        int $left = 1000
    ): string {
        $orient = $landscape ? ' w:orient="landscape"' : '';

        return '<w:p><w:pPr><w:sectPr><w:pgSz w:w="'.$width.'" w:h="'.$height.'"'.$orient.'/>'
            .'<w:pgMar w:top="'.$top.'" w:right="'.$right.'" w:bottom="'.$bottom.'" w:left="'.$left.'"/></w:sectPr></w:pPr></w:p>';
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     */
    private function docxBorderlessThreeColTableXml(
        array $colWidths,
        array $rows,
        string $valueAlign = 'left',
        int $halfPoints = 22,
        int $spaceAfter = 20
    ): string {
        $grid = '';
        $totalW = 0;
        foreach ($colWidths as $w) {
            $grid .= '<w:gridCol w:w="'.(int) $w.'"/>';
            $totalW += (int) $w;
        }

        $rowsXml = '';
        foreach ($rows as [$c1, $c2, $c3]) {
            $rowsXml .= '<w:tr>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[0].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c1, false, 'left', $halfPoints, $spaceAfter).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[1].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c2, false, 'center', $halfPoints, $spaceAfter).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[2].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c3, false, $valueAlign, $halfPoints, $spaceAfter).'</w:tc>'
                .'</w:tr>';
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="'.$totalW.'" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>'
            .'<w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders></w:tblPr>'
            .'<w:tblGrid>'.$grid.'</w:tblGrid>'.$rowsXml.'</w:tbl>';
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string, 3: string}>  $rows
     */
    private function docxBorderlessFourColTableXml(array $colWidths, array $rows): string
    {
        $grid = '';
        $totalW = 0;
        foreach ($colWidths as $w) {
            $grid .= '<w:gridCol w:w="'.(int) $w.'"/>';
            $totalW += (int) $w;
        }

        $rowsXml = '';
        foreach ($rows as [$c1, $c2, $c3, $c4]) {
            $rowsXml .= '<w:tr>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[0].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c1, false, 'left', 22, 40).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[1].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c2, false, 'center', 22, 40).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[2].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c3, false, 'left', 22, 40).'</w:tc>'
                .'<w:tc><w:tcPr><w:tcW w:w="'.$colWidths[3].'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml($c4, false, 'both', 22, 40).'</w:tc>'
                .'</w:tr>';
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="'.$totalW.'" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>'
            .'<w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders></w:tblPr>'
            .'<w:tblGrid>'.$grid.'</w:tblGrid>'.$rowsXml.'</w:tbl>';
    }

    /**
     * @param  array<int, array{0: string, 1: bool, 2: int}>  $lines
     */
    private function docxRightBlockXml(array $lines, int $leftSpacerWidth, int $rightColWidth, int $spaceBefore = 80): string
    {
        $rightParagraphs = '';
        foreach ($lines as [$text, $bold, $spaceAfter]) {
            $rightParagraphs .= $this->docxParagraphXml($text, $bold, 'left', 22, $spaceAfter);
        }

        $totalW = $leftSpacerWidth + $rightColWidth;
        $tbl = '<w:tbl><w:tblPr><w:tblW w:w="'.$totalW.'" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>'
            .'<w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="'.$leftSpacerWidth.'"/><w:gridCol w:w="'.$rightColWidth.'"/></w:tblGrid>'
            .'<w:tr>'
            .'<w:tc><w:tcPr><w:tcW w:w="'.$leftSpacerWidth.'" w:type="dxa"/></w:tcPr>'.$this->docxParagraphXml('', false, 'left', 20, 0).'</w:tc>'
            .'<w:tc><w:tcPr><w:tcW w:w="'.$rightColWidth.'" w:type="dxa"/></w:tcPr>'.$rightParagraphs.'</w:tc>'
            .'</w:tr></w:tbl>';

        return ($spaceBefore > 0 ? $this->docxParagraphXml('', false, 'left', 12, 0, $spaceBefore) : '').$tbl;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function docxLampiranHeaderBlockXml(array $lines, int $leftSpacerWidth, int $rightColWidth): string
    {
        $formatted = array_map(static fn (string $line): array => [$line, false, 20], $lines);

        return $this->docxRightBlockXml($formatted, $leftSpacerWidth, $rightColWidth, 0)
            .$this->docxParagraphXml('', false, 'left', 16, 100);
    }

    /**
     * Tabel Lampiran 6 kolom dengan merged parent header (PEMBIMBING/PENGUJI -> KE- | NAMA) dan vMerge per mahasiswa.
     *
     * @param  array<int, string>  $headers5 [NO., NIM, NAMA, JUDUL, PEMBIMBING|PENGUJI]
     * @param  array<int, int>  $colWidths6
     * @param  array<int, array{no: string, nim: string, name: string, title: string, lecturers: array<int, string>}>  $groups
     */
    private function docxGroupedAssignmentTableXml(
        array $headers5,
        array $colWidths6,
        array $groups,
        string $headerFillHex = 'D9D9D9',
        bool $topAlignData = true
    ): string {
        $gridCols = '';
        $totalW = 0;
        foreach ($colWidths6 as $w) {
            $gridCols .= '<w:gridCol w:w="'.(int) $w.'"/>';
            $totalW += (int) $w;
        }

        $shd = $headerFillHex !== '' ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$headerFillHex.'"/>' : '';
        $vAlignData = $topAlignData ? '<w:vAlign w:val="top"/>' : '<w:vAlign w:val="center"/>';

        $headerCell = function (string $label, int $width, string $extraPr = '') use ($shd): string {
            return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$extraPr.$shd.'<w:vAlign w:val="center"/></w:tcPr>'
                .$this->docxParagraphXml($label, true, 'center', 18, 30).'</w:tc>';
        };

        // Header Row 1
        $headerRow1 = '<w:tr><w:trPr><w:tblHeader/></w:trPr>'
            .$headerCell($headers5[0], $colWidths6[0], '<w:vMerge w:val="restart"/>')
            .$headerCell($headers5[1], $colWidths6[1], '<w:vMerge w:val="restart"/>')
            .$headerCell($headers5[2], $colWidths6[2], '<w:vMerge w:val="restart"/>')
            .$headerCell($headers5[3], $colWidths6[3], '<w:vMerge w:val="restart"/>')
            .$headerCell($headers5[4], $colWidths6[4] + $colWidths6[5], '<w:gridSpan w:val="2"/>')
            .'</w:tr>';

        // Header Row 2 (KE- | NAMA)
        $emptyMergeContinue = function (int $width) use ($shd): string {
            return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/><w:vMerge/>'.$shd.'</w:tcPr>'
                .$this->docxParagraphXml('', false, 'center', 16, 0).'</w:tc>';
        };
        $headerRow2 = '<w:tr><w:trPr><w:tblHeader/></w:trPr>'
            .$emptyMergeContinue($colWidths6[0])
            .$emptyMergeContinue($colWidths6[1])
            .$emptyMergeContinue($colWidths6[2])
            .$emptyMergeContinue($colWidths6[3])
            .$headerCell('KE-', $colWidths6[4])
            .$headerCell('NAMA', $colWidths6[5])
            .'</w:tr>';

        $rowsXml = '';
        foreach ($groups as $g) {
            $lecturers = array_values($g['lecturers']);
            if ($lecturers === []) {
                $lecturers = ['-'];
            }

            foreach ($lecturers as $lIdx => $lecName) {
                $isFirst = $lIdx === 0;
                $vMerge = $isFirst ? '<w:vMerge w:val="restart"/>' : '<w:vMerge/>';
                $rowsXml .= '<w:tr>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[0].'" w:type="dxa"/>'.$vMerge.$vAlignData.'</w:tcPr>'
                    .$this->docxParagraphXml($isFirst ? $g['no'] : '', false, 'center', 18, 25).'</w:tc>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[1].'" w:type="dxa"/>'.$vMerge.$vAlignData.'</w:tcPr>'
                    .$this->docxParagraphXml($isFirst ? $g['nim'] : '', false, 'center', 18, 25).'</w:tc>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[2].'" w:type="dxa"/>'.$vMerge.$vAlignData.'</w:tcPr>'
                    .$this->docxParagraphXml($isFirst ? $g['name'] : '', false, 'left', 18, 25).'</w:tc>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[3].'" w:type="dxa"/>'.$vMerge.$vAlignData.'</w:tcPr>'
                    .$this->docxParagraphXml($isFirst ? $g['title'] : '', false, 'left', 18, 25).'</w:tc>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[4].'" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr>'
                    .$this->docxParagraphXml((string) ($lIdx + 1), false, 'center', 18, 25).'</w:tc>';
                $rowsXml .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidths6[5].'" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr>'
                    .$this->docxParagraphXml($lecName, false, 'left', 18, 25).'</w:tc>';
                $rowsXml .= '</w:tr>';
            }
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="'.$totalW.'" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'</w:tblBorders></w:tblPr><w:tblGrid>'.$gridCols.'</w:tblGrid>'.$headerRow1.$headerRow2.$rowsXml.'</w:tbl>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, int>  $colWidths
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>|null  $dataAligns
     * @param  array<int, string>|null  $headerAligns
     */
    private function docxTableXml(
        array $headers,
        array $colWidths,
        array $rows,
        string $headerFillHex = '',
        ?array $dataAligns = null,
        ?array $headerAligns = null
    ): string {
        $gridCols = '';
        $totalW = 0;
        foreach ($colWidths as $w) {
            $gridCols .= '<w:gridCol w:w="'.(int) $w.'"/>';
            $totalW += (int) $w;
        }

        $renderCell = function (string $text, int $width, bool $isHeader, string $align) use ($headerFillHex): string {
            $shd = ($isHeader && $headerFillHex !== '') ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$headerFillHex.'"/>' : '';
            $p = $this->docxParagraphXml($text, false, $align, 18, 35);

            return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$shd.'<w:vAlign w:val="center"/></w:tcPr>'.$p.'</w:tc>';
        };

        $headerXml = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($headers as $i => $h) {
            $headerXml .= $renderCell((string) $h, (int) ($colWidths[$i] ?? 1500), true, $headerAligns[$i] ?? 'center');
        }
        $headerXml .= '</w:tr>';

        $rowsXml = '';
        foreach ($rows as $row) {
            $rowsXml .= '<w:tr>';
            foreach ($row as $i => $val) {
                $rowsXml .= $renderCell((string) $val, (int) ($colWidths[$i] ?? 1500), false, $dataAligns[$i] ?? 'left');
            }
            $rowsXml .= '</w:tr>';
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="'.$totalW.'" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            .'</w:tblBorders></w:tblPr><w:tblGrid>'.$gridCols.'</w:tblGrid>'.$headerXml.$rowsXml.'</w:tbl>';
    }

    private function wrapXmlDocx(string $bodyXml, ?string $finalSectPr = null, bool $embedLogo = false): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'sinergo_batch_docx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara dokumen Word.');
        }

        $logoPath = resource_path('templates/logo-upi.jpeg');
        $hasLogo = $embedLogo && is_file($logoPath);

        $jpegContentType = $hasLogo ? '<Default Extension="jpeg" ContentType="image/jpeg"/>' : '';
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .$jpegContentType
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $sectXml = $finalSectPr ?? '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="1000" w:bottom="1000" w:left="1000"/></w:sectPr>';
        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            .' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
            .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            .' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'.$bodyXml.$sectXml.'</w:body>'
            .'</w:document>';

        try {
            $zip = new ZipArchive;
            if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Gagal membuat arsip DOCX kolektif.');
            }

            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('word/document.xml', $documentXml);

            if ($hasLogo) {
                $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo-upi.jpeg"/>'
                    .'</Relationships>';
                $zip->addFromString('word/_rels/document.xml.rels', $docRels);
                $zip->addFile($logoPath, 'word/media/logo-upi.jpeg');
            }

            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas DOCX kolektif.');
            }

            return $binary;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }
}
