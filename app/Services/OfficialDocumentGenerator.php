<?php

namespace App\Services;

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
        $letterNumber = trim((string) ($data['letterNumber'] ?? '001/UN40.C1/HK.00.03/'.date('Y'))) ?: '-';
        $periodLabel = trim((string) ($data['periodLabel'] ?? 'Periode Berjalan')) ?: 'Periode Berjalan';
        $issueDateLabel = trim((string) ($data['issueDateLabel'] ?? now()->format('d M Y'))) ?: now()->format('d M Y');
        $rows = array_values($data['rows'] ?? []);

        $body = '';
        $body .= $this->docxParagraphXml('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', true, 'center', 22, 0);
        $body .= $this->docxParagraphXml('UNIVERSITAS PENDIDIKAN INDONESIA KAMPUS DI CIBIRU', true, 'center', 24, 40);
        $body .= $this->docxParagraphXml('Jalan Raya Cibiru Km. 15 Bandung 40393 · Program Studi Rekayasa Perangkat Lunak', false, 'center', 18, 180);
        $body .= $this->docxParagraphXml('KEPUTUSAN DIREKTUR KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU', true, 'center', 22, 40);
        $body .= $this->docxParagraphXml('NOMOR '.$letterNumber, true, 'center', 22, 60);
        $body .= $this->docxParagraphXml('TENTANG', true, 'center', 20, 40);
        $body .= $this->docxParagraphXml(
            'PENETAPAN DOSEN PEMBIMBING SKRIPSI PROGRAM STUDI REKAYASA PERANGKAT LUNAK KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU '.mb_strtoupper($periodLabel),
            true,
            'center',
            20,
            140
        );
        $body .= $this->docxParagraphXml('DIREKTUR KAMPUS UNIVERSITAS PENDIDIKAN INDONESIA DI CIBIRU,', true, 'left', 20, 100);
        $body .= $this->docxParagraphXml(
            'Menimbang : a. bahwa untuk menjamin kelancaran, ketertiban, dan mutu pelaksanaan penulisan skripsi mahasiswa Program Studi Rekayasa Perangkat Lunak Kampus UPI di Cibiru, perlu ditetapkan Dosen Pembimbing Skripsi;',
            false,
            'both',
            20,
            60
        );
        $body .= $this->docxParagraphXml(
            'b. bahwa dosen yang tercantum dalam lampiran keputusan ini dipandang cakap dan memenuhi syarat untuk bertugas sebagai Pembimbing Skripsi.',
            false,
            'both',
            20,
            100
        );
        $body .= $this->docxParagraphXml(
            'Mengingat : Peraturan Rektor Universitas Pendidikan Indonesia Nomor 38 Tahun 2026 tentang Penyelenggaraan Pendidikan serta ketentuan penyusunan Tugas Akhir/Skripsi di lingkungan UPI.',
            false,
            'both',
            20,
            120
        );
        $body .= $this->docxParagraphXml('MEMUTUSKAN :', true, 'center', 20, 100);
        $body .= $this->docxParagraphXml(
            'Menetapkan : KEPUTUSAN DIREKTUR KAMPUS UPI DI CIBIRU TENTANG PENETAPAN DOSEN PEMBIMBING SKRIPSI PROGRAM STUDI REKAYASA PERANGKAT LUNAK '.$periodLabel.'.',
            false,
            'both',
            20,
            80
        );
        $body .= $this->docxParagraphXml(
            'KESATU : Menunjuk dan mengangkat para dosen sebagaimana tercantum dalam Lampiran Keputusan ini sebagai Pembimbing I dan Pembimbing II bagi mahasiswa Program Studi Rekayasa Perangkat Lunak Kampus UPI di Cibiru.',
            false,
            'both',
            20,
            80
        );
        $body .= $this->docxParagraphXml(
            'KEDUA : Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.',
            false,
            'both',
            20,
            180
        );
        $body .= $this->docxParagraphXml('Ditetapkan di Bandung pada tanggal '.$issueDateLabel, false, 'right', 20, 40);
        $body .= $this->docxParagraphXml('a.n. Direktur Kampus UPI di Cibiru', false, 'right', 20, 20);
        $body .= $this->docxParagraphXml('Wakil Direktur Bidang Akademik & Kemahasiswaan,', true, 'right', 20, 500);
        $body .= $this->docxParagraphXml('( ........................................................ )', true, 'right', 20, 20);
        $body .= $this->docxParagraphXml('NIP. ....................................................', false, 'right', 18, 120);

        $body .= $this->docxPageBreakXml();

        $body .= $this->docxParagraphXml('LAMPIRAN KEPUTUSAN DIREKTUR KAMPUS UPI DI CIBIRU', true, 'center', 22, 20);
        $body .= $this->docxParagraphXml('NOMOR : '.$letterNumber, true, 'center', 20, 20);
        $body .= $this->docxParagraphXml('SUSUNAN DOSEN PEMBIMBING SKRIPSI PRODI REKAYASA PERANGKAT LUNAK · '.$periodLabel, true, 'center', 20, 140);

        $tableRows = [];
        foreach ($rows as $idx => $row) {
            $tableRows[] = [
                (string) ($idx + 1),
                trim((string) ($row['nim'] ?? '-')) ?: '-',
                trim((string) ($row['studentName'] ?? '-')) ?: '-',
                trim((string) ($row['title'] ?? '-')) ?: '-',
                trim((string) ($row['supervisor1'] ?? '-')) ?: '-',
                trim((string) ($row['supervisor2'] ?? '-')) ?: '-',
            ];
        }
        if ($tableRows === []) {
            $tableRows[] = ['1', '-', '-', '-', '-', '-'];
        }

        $body .= $this->docxTableXml(
            ['NO', 'NIM', 'NAMA MAHASISWA', 'JUDUL SKRIPSI', 'PEMBIMBING I', 'PEMBIMBING II'],
            [500, 1100, 1900, 2900, 1750, 1750],
            $tableRows
        );

        return $this->wrapXmlDocx($body);
    }

    /**
     * Bangun draft Surat Tugas Penguji kolektif (.docx) untuk Sempro, Sidang Kelayakan, maupun Sidang Akhir.
     *
     * @param  array{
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
        $letterNumber = trim((string) ($data['letterNumber'] ?? 'B-001/UN40.C1.4.4.1/PK.03.05/'.date('Y'))) ?: '-';
        $stageLabel = trim((string) ($data['stageLabel'] ?? 'Sidang Tugas Akhir')) ?: 'Sidang Tugas Akhir';
        $periodLabel = trim((string) ($data['periodLabel'] ?? 'Periode Berjalan')) ?: 'Periode Berjalan';
        $eventDateLabel = trim((string) ($data['eventDateLabel'] ?? '-')) ?: '-';
        $issueDateLabel = trim((string) ($data['issueDateLabel'] ?? now()->format('d M Y'))) ?: now()->format('d M Y');
        $rows = array_values($data['rows'] ?? []);

        $body = '';
        $body .= $this->docxParagraphXml('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', true, 'center', 22, 0);
        $body .= $this->docxParagraphXml('UNIVERSITAS PENDIDIKAN INDONESIA · KAMPUS DI CIBIRU', true, 'center', 24, 20);
        $body .= $this->docxParagraphXml('PROGRAM STUDI REKAYASA PERANGKAT LUNAK', true, 'center', 22, 20);
        $body .= $this->docxParagraphXml('Jalan Raya Cibiru Km. 15 Bandung 40393 · http://kd-cibiru.upi.edu · kampus_cibiru@upi.edu', false, 'center', 18, 180);

        $body .= $this->docxParagraphXml('SURAT TUGAS', true, 'center', 24, 20);
        $body .= $this->docxParagraphXml('Nomor: '.$letterNumber, true, 'center', 20, 140);

        $body .= $this->docxParagraphXml('Yang bertanda tangan di bawah ini memberikan tugas kepada dosen yang namanya tercantum pada lampiran untuk bertugas sebagai Dewan Penguji '.$stageLabel.' Program Studi Rekayasa Perangkat Lunak '.$periodLabel.' yang dilaksanakan pada:', false, 'both', 20, 80);
        $body .= $this->docxParagraphXml('Hari / Tanggal Pelaksanaan : '.$eventDateLabel, true, 'left', 20, 40);
        $body .= $this->docxParagraphXml('Tempat / Penyelenggara : Kampus UPI di Cibiru · Prodi Rekayasa Perangkat Lunak', false, 'left', 20, 100);
        $body .= $this->docxParagraphXml(
            'Dengan ketentuan mengkondisikan seluruh rangkaian evaluasi ujian serta menyerahkan hasil penilaian dan catatan perbaikan sesuai prosedur akademik yang berlaku.',
            false,
            'both',
            20,
            100
        );
        $body .= $this->docxParagraphXml(
            'Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.',
            false,
            'both',
            20,
            180
        );

        $body .= $this->docxParagraphXml('Bandung, '.$issueDateLabel, false, 'right', 20, 20);
        $body .= $this->docxParagraphXml('Mengetahui Wakil Direktur Bidang Akademik / Ketua Prodi RPL,', true, 'right', 20, 500);
        $body .= $this->docxParagraphXml('M. Iqbal Ardimansyah, S.T., M.Kom.', true, 'right', 20, 20);
        $body .= $this->docxParagraphXml('NIPT. 920190219910328101', false, 'right', 18, 120);

        $body .= $this->docxPageBreakXml();

        $body .= $this->docxParagraphXml('LAMPIRAN SURAT TUGAS', true, 'center', 22, 20);
        $body .= $this->docxParagraphXml('NOMOR : '.$letterNumber.' · TANGGAL : '.$issueDateLabel, true, 'center', 20, 20);
        $body .= $this->docxParagraphXml('DAFTAR PESERTA & DEWAN PENGUJI '.mb_strtoupper($stageLabel).' ('.$periodLabel.')', true, 'center', 20, 140);

        $tableRows = [];
        foreach ($rows as $idx => $row) {
            $examinerList = [];
            foreach (array_values($row['examiners'] ?? []) as $eIdx => $exName) {
                $clean = trim((string) $exName);
                if ($clean !== '') {
                    $examinerList[] = ($eIdx + 1).'. '.$clean;
                }
            }
            $scheduleSuffix = trim((string) ($row['scheduleLabel'] ?? ''));
            $titleText = trim((string) ($row['title'] ?? '-')) ?: '-';
            if ($scheduleSuffix !== '' && $scheduleSuffix !== '-') {
                $titleText .= "\nJadwal: ".$scheduleSuffix;
            }

            $tableRows[] = [
                (string) ($idx + 1),
                trim((string) ($row['nim'] ?? '-')) ?: '-',
                trim((string) ($row['studentName'] ?? '-')) ?: '-',
                $titleText,
                $examinerList !== [] ? implode("\n", $examinerList) : '-',
            ];
        }
        if ($tableRows === []) {
            $tableRows[] = ['1', '-', '-', '-', '-'];
        }

        $body .= $this->docxTableXml(
            ['NO', 'NIM', 'NAMA MAHASISWA', 'JUDUL & JADWAL SIDANG', 'DEWAN PENGUJI'],
            [500, 1100, 1800, 3200, 3300],
            $tableRows
        );

        return $this->wrapXmlDocx($body);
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
        int $halfPoints = 20,
        int $spaceAfter = 60
    ): string {
        $jc = in_array($align, ['left', 'center', 'right', 'both'], true) ? $align : 'left';
        $bXml = $bold ? '<w:b/>' : '';
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $runsXml = '';
        foreach ($lines as $idx => $line) {
            $br = $idx > 0 ? '<w:br/>' : '';
            $runsXml .= "<w:r><w:rPr>{$bXml}<w:sz w:val=\"{$halfPoints}\"/><w:szCs w:val=\"{$halfPoints}\"/></w:rPr>{$br}<w:t xml:space=\"preserve\">".$this->escapeXml($line).'</w:t></w:r>';
        }

        return "<w:p><w:pPr><w:jc w:val=\"{$jc}\"/><w:spacing w:after=\"{$spaceAfter}\"/></w:pPr>{$runsXml}</w:p>";
    }

    private function docxPageBreakXml(): string
    {
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, int>  $colWidths
     * @param  array<int, array<int, string>>  $rows
     */
    private function docxTableXml(array $headers, array $colWidths, array $rows): string
    {
        $gridCols = '';
        foreach ($colWidths as $w) {
            $gridCols .= '<w:gridCol w:w="'.(int) $w.'"/>';
        }

        $renderCell = function (string $text, int $width, bool $isHeader): string {
            $shd = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="E8EEF9"/>' : '';
            $p = $this->docxParagraphXml($text, $isHeader, 'left', 18, 40);

            return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$shd.'</w:tcPr>'.$p.'</w:tc>';
        };

        $headerXml = '<w:tr>';
        foreach ($headers as $i => $h) {
            $headerXml .= $renderCell((string) $h, (int) ($colWidths[$i] ?? 1500), true);
        }
        $headerXml .= '</w:tr>';

        $rowsXml = '';
        foreach ($rows as $row) {
            $rowsXml .= '<w:tr>';
            foreach ($row as $i => $val) {
                $rowsXml .= $renderCell((string) $val, (int) ($colWidths[$i] ?? 1500), false);
            }
            $rowsXml .= '</w:tr>';
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="9900" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="334155"/>'
            .'<w:left w:val="single" w:sz="4" w:space="0" w:color="334155"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="334155"/>'
            .'<w:right w:val="single" w:sz="4" w:space="0" w:color="334155"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            .'</w:tblBorders></w:tblPr><w:tblGrid>'.$gridCols.'</w:tblGrid>'.$headerXml.$rowsXml.'</w:tbl>';
    }

    private function wrapXmlDocx(string $bodyXml): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'sinergo_batch_docx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara dokumen Word.');
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$bodyXml.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr></w:body>'
            .'</w:document>';

        try {
            $zip = new ZipArchive;
            if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Gagal membuat arsip DOCX kolektif.');
            }

            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('word/document.xml', $documentXml);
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
