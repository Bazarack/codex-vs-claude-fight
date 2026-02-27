<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Document;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Psr\Log\LoggerInterface;

class DocumentExportService
{
    private const EXPORT_DIR = '/var/www/html/var/exports';

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Exports an array of Document entities to an XLSX file.
     *
     * @param Document[] $documents
     *
     * @return string The absolute file path of the generated XLSX file.
     *
     * @throws \RuntimeException If the export directory cannot be created or the file cannot be written.
     */
    public function exportDocumentsToXlsx(array $documents): string
    {
        $this->ensureExportDirectory();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dokumenty');

        // Header row.
        $headers = [
            'A1' => 'Numer dokumentu',
            'B1' => 'Data',
            'C1' => 'Kontrahent',
            'D1' => 'NIP kontrahenta',
            'E1' => 'Waluta',
            'F1' => 'Netto',
            'G1' => 'VAT',
            'H1' => 'Brutto',
            'I1' => 'Kurs wymiany',
            'J1' => 'Kwota PLN',
            'K1' => 'Kategoria',
            'L1' => 'Status',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $this->applyHeaderStyle($sheet, 'A1', 'L1');

        // Data rows.
        $row = 2;
        foreach ($documents as $document) {
            $sheet->setCellValue("A{$row}", $document->getDocumentNumber() ?? '');
            $sheet->setCellValue("B{$row}", $document->getDate()->format('Y-m-d'));
            $sheet->setCellValue("C{$row}", $document->getContractor()->getName());
            $sheet->setCellValue("D{$row}", $document->getContractor()->getNip());
            $sheet->setCellValue("E{$row}", $document->getCurrency());
            $sheet->setCellValue("F{$row}", (float) $document->getAmountNet());
            $sheet->setCellValue("G{$row}", (float) $document->getAmountVat());
            $sheet->setCellValue("H{$row}", (float) $document->getAmountGross());
            $sheet->setCellValue("I{$row}", $document->getExchangeRate() !== null ? (float) $document->getExchangeRate() : '');
            $sheet->setCellValue("J{$row}", $document->getAmountPln() !== null ? (float) $document->getAmountPln() : '');
            $sheet->setCellValue("K{$row}", $document->getCategory());
            $sheet->setCellValue("L{$row}", $document->getStatus());

            $row++;
        }

        // Format numeric columns.
        $lastRow = $row - 1;
        if ($lastRow >= 2) {
            $sheet->getStyle("F2:H{$lastRow}")->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2);
            $sheet->getStyle("I2:I{$lastRow}")->getNumberFormat()
                ->setFormatCode('#,##0.0000');
            $sheet->getStyle("J2:J{$lastRow}")->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2);
        }

        // Auto-size columns.
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Write file.
        $filename = sprintf('dokumenty_%s.xlsx', date('Y-m-d_His'));
        $filePath = self::EXPORT_DIR . '/' . $filename;

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($filePath);
        } catch (\Exception $e) {
            $this->logger->error('Document export: failed to write XLSX file.', [
                'filePath' => $filePath,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException(sprintf('Failed to write export file: %s', $e->getMessage()), 0, $e);
        }

        $this->logger->info('Document export: XLSX file created.', [
            'filePath' => $filePath,
            'documentCount' => count($documents),
        ]);

        return $filePath;
    }

    /**
     * Exports a monthly report with summary and category breakdown to an XLSX file.
     *
     * @param array<int, array{month: int, total: string}> $monthlySummary
     * @param array<int, array{category: string, total: string}> $categorySummary
     *
     * @return string The absolute file path of the generated XLSX file.
     *
     * @throws \RuntimeException If the file cannot be written.
     */
    public function exportMonthlyReportToXlsx(
        array $monthlySummary,
        array $categorySummary,
        int $year,
        int $month,
    ): string {
        $this->ensureExportDirectory();

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Monthly summary for the year.
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Podsumowanie miesieczne');

        $sheet1->setCellValue('A1', sprintf('Podsumowanie wydatkow za rok %d', $year));
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet1->mergeCells('A1:C1');

        $sheet1->setCellValue('A3', 'Miesiac');
        $sheet1->setCellValue('B3', 'Nazwa miesiaca');
        $sheet1->setCellValue('C3', 'Suma brutto (PLN)');
        $this->applyHeaderStyle($sheet1, 'A3', 'C3');

        $monthNames = [
            1 => 'Styczen', 2 => 'Luty', 3 => 'Marzec', 4 => 'Kwiecien',
            5 => 'Maj', 6 => 'Czerwiec', 7 => 'Lipiec', 8 => 'Sierpien',
            9 => 'Wrzesien', 10 => 'Pazdziernik', 11 => 'Listopad', 12 => 'Grudzien',
        ];

        $row = 4;
        $grandTotal = '0.00';
        foreach ($monthlySummary as $entry) {
            $monthNum = (int) $entry['month'];
            $total = $entry['total'];

            $sheet1->setCellValue("A{$row}", $monthNum);
            $sheet1->setCellValue("B{$row}", $monthNames[$monthNum] ?? '');
            $sheet1->setCellValue("C{$row}", (float) $total);

            $grandTotal = bcadd($grandTotal, $total, 2);

            // Highlight the selected month.
            if ($monthNum === $month) {
                $sheet1->getStyle("A{$row}:C{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E8F5E9');
            }

            $row++;
        }

        // Grand total row.
        $sheet1->setCellValue("A{$row}", '');
        $sheet1->setCellValue("B{$row}", 'RAZEM');
        $sheet1->setCellValue("C{$row}", (float) $grandTotal);
        $sheet1->getStyle("B{$row}:C{$row}")->getFont()->setBold(true);

        $lastDataRow = $row;
        $sheet1->getStyle("C4:C{$lastDataRow}")->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2);

        foreach (range('A', 'C') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Category breakdown for the selected month.
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(sprintf('Kategorie %02d/%d', $month, $year));

        $sheet2->setCellValue('A1', sprintf('Wydatki wg kategorii - %s %d', $monthNames[$month] ?? '', $year));
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->mergeCells('A1:C1');

        $sheet2->setCellValue('A3', 'Kategoria');
        $sheet2->setCellValue('B3', 'Suma brutto (PLN)');
        $sheet2->setCellValue('C3', 'Udzial (%)');
        $this->applyHeaderStyle($sheet2, 'A3', 'C3');

        // Calculate total for percentage.
        $categoryTotal = '0.00';
        foreach ($categorySummary as $entry) {
            $categoryTotal = bcadd($categoryTotal, $entry['total'], 2);
        }

        $row = 4;
        foreach ($categorySummary as $entry) {
            $sheet2->setCellValue("A{$row}", $entry['category']);
            $sheet2->setCellValue("B{$row}", (float) $entry['total']);

            $percentage = $categoryTotal !== '0.00'
                ? bcmul(bcdiv($entry['total'], $categoryTotal, 4), '100', 2)
                : '0.00';
            $sheet2->setCellValue("C{$row}", (float) $percentage);

            $row++;
        }

        // Total row.
        $sheet2->setCellValue("A{$row}", 'RAZEM');
        $sheet2->setCellValue("B{$row}", (float) $categoryTotal);
        $sheet2->setCellValue("C{$row}", 100.00);
        $sheet2->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);

        $lastCatRow = $row;
        $sheet2->getStyle("B4:B{$lastCatRow}")->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2);
        $sheet2->getStyle("C4:C{$lastCatRow}")->getNumberFormat()
            ->setFormatCode('0.00"%"');

        foreach (range('A', 'C') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // Write file.
        $filename = sprintf('raport_%d-%02d_%s.xlsx', $year, $month, date('Y-m-d_His'));
        $filePath = self::EXPORT_DIR . '/' . $filename;

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($filePath);
        } catch (\Exception $e) {
            $this->logger->error('Monthly report export: failed to write XLSX file.', [
                'filePath' => $filePath,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException(sprintf('Failed to write export file: %s', $e->getMessage()), 0, $e);
        }

        $this->logger->info('Monthly report export: XLSX file created.', [
            'filePath' => $filePath,
            'year' => $year,
            'month' => $month,
        ]);

        return $filePath;
    }

    /**
     * Ensures the export directory exists and is writable.
     *
     * @throws \RuntimeException If the directory cannot be created.
     */
    private function ensureExportDirectory(): void
    {
        if (!is_dir(self::EXPORT_DIR)) {
            if (!mkdir(self::EXPORT_DIR, 0775, true) && !is_dir(self::EXPORT_DIR)) {
                throw new \RuntimeException(sprintf('Cannot create export directory: %s', self::EXPORT_DIR));
            }
        }
    }

    /**
     * Applies a consistent header style (bold, background color, borders) to a range of cells.
     */
    private function applyHeaderStyle($sheet, string $startCell, string $endCell): void
    {
        $range = "{$startCell}:{$endCell}";

        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D9D9D9'],
                ],
            ],
        ]);
    }
}
