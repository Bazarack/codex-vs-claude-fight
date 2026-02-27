<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Document;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportXlsxService
{
    /** @param array<int, Document> $documents */
    public function exportDocuments(array $documents): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray([
            'ID', 'Data', 'NIP', 'Kontrahent', 'Kategoria', 'Waluta', 'Netto', 'VAT', 'Brutto', 'Brutto PLN', 'Status',
        ], null, 'A1');

        $row = 2;
        foreach ($documents as $document) {
            $sheet->fromArray([
                $document->getId(),
                $document->getDocumentDate()->format('Y-m-d'),
                $document->getContractor()->getNip(),
                $document->getContractor()->getName(),
                $document->getCategory(),
                $document->getCurrency(),
                $document->getNetAmount(),
                $document->getVatAmount(),
                $document->getGrossAmount(),
                $document->getPlnGrossAmount(),
                $document->getStatus(),
            ], null, 'A' . $row);
            $row++;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'paragonator_docs_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpFile);

        return $tmpFile;
    }

    public function exportMonthlyReport(array $report): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Miesiac');
        $sheet->setCellValue('B1', $report['month'] ?? '');
        $sheet->setCellValue('A2', 'Suma wydatkow (PLN)');
        $sheet->setCellValue('B2', $report['totalGross'] ?? '0.00');

        $sheet->setCellValue('A4', 'Kategoria');
        $sheet->setCellValue('B4', 'Kwota');

        $row = 5;
        foreach (($report['categories'] ?? []) as $category) {
            $sheet->setCellValue('A' . $row, $category['category']);
            $sheet->setCellValue('B' . $row, $category['value']);
            $row++;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'paragonator_report_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpFile);

        return $tmpFile;
    }
}
