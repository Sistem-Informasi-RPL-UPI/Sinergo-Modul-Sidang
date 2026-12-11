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
}
