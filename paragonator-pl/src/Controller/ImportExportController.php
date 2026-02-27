<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\DocumentRepository;
use App\Service\DashboardService;
use App\Service\ExportXlsxService;
use App\Service\ImportCsvService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class ImportExportController extends ApiController
{
    public function __construct(
        private readonly ImportCsvService $importCsvService,
        private readonly ExportXlsxService $exportXlsxService,
        private readonly DashboardService $dashboardService,
        private readonly DocumentRepository $documentRepository,
    ) {
    }

    #[Route('/api/import/csv', name: 'api_import_csv', methods: ['POST'])]
    public function importCsv(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (!$file) {
            return $this->json(['error' => 'Brak pliku CSV'], 422);
        }

        try {
            $result = $this->importCsvService->import($this->currentUser(), $file);
            return $this->json(['data' => $result]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Import nieudany', 'message' => $e->getMessage()], 502);
        }
    }

    #[Route('/api/export/documents.xlsx', name: 'api_export_documents', methods: ['GET'])]
    public function exportDocuments(Request $request): BinaryFileResponse|JsonResponse
    {
        try {
            $monthInput = $request->query->get('month');
            $filters = [];
            if (is_string($monthInput) && $monthInput !== '') {
                $from = new \DateTimeImmutable($monthInput);
                $filters['dateFrom'] = $from->modify('first day of this month')->format('Y-m-d');
                $filters['dateTo'] = $from->modify('last day of this month')->format('Y-m-d');
            }

            $result = $this->documentRepository->paginateVisible($this->currentUser(), $this->isAdmin(), 1, 5000, $filters);
            $filePath = $this->exportXlsxService->exportDocuments($result['items']);

            $response = new BinaryFileResponse($filePath);
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'documents.xlsx');
            $response->deleteFileAfterSend(true);

            return $response;
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Eksport nieudany', 'message' => $e->getMessage()], 502);
        }
    }

    #[Route('/api/export/monthly-report.xlsx', name: 'api_export_monthly_report', methods: ['GET'])]
    public function exportMonthlyReport(Request $request): BinaryFileResponse|JsonResponse
    {
        try {
            $monthInput = (string) $request->query->get('month', date('Y-m-01'));
            $month = new \DateTimeImmutable($monthInput);

            $summary = $this->dashboardService->monthlySummary($this->currentUser(), $this->isAdmin(), $month);
            $filePath = $this->exportXlsxService->exportMonthlyReport($summary);

            $response = new BinaryFileResponse($filePath);
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'monthly-report.xlsx');
            $response->deleteFileAfterSend(true);

            return $response;
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Eksport raportu nieudany', 'message' => $e->getMessage()], 502);
        }
    }
}
