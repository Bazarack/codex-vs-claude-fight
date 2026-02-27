<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Contractor;
use App\Entity\Document;
use App\Entity\DocumentItem;
use App\Repository\ContractorRepository;
use App\Repository\DocumentRepository;
use App\Service\DocumentExportService;
use App\Service\DocumentImportService;
use App\Service\NbpApiService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/documents')]
class DocumentController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DocumentRepository $documentRepository,
        private readonly ContractorRepository $contractorRepository,
        private readonly NbpApiService $nbpApiService,
        private readonly DocumentImportService $documentImportService,
        private readonly DocumentExportService $documentExportService,
    ) {
    }

    #[Route('', name: 'document_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        $status = $request->query->get('status') ?: null;
        $category = $request->query->get('category') ?: null;
        $sortBy = $request->query->get('sortBy', 'date');
        $sortDir = $request->query->get('sortDir', 'DESC');

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $paginator = $this->documentRepository->findByOwnerPaginated(
            $user, $page, $limit, $status, $category, $sortBy, $sortDir
        );

        $documents = [];
        foreach ($paginator as $doc) {
            $documents[] = $this->documentToArray($doc);
        }

        return new JsonResponse([
            'data' => $documents,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => count($paginator),
            ],
        ]);
    }

    #[Route('/import-csv', name: 'document_import_csv', methods: ['POST'])]
    public function importCsv(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (!$file) {
            return new JsonResponse(['error' => 'Nie przesłano pliku.'], 400);
        }

        try {
            $result = $this->documentImportService->importCsv(
                $file->getPathname(),
                $this->getUser()
            );
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Błąd importu: ' . $e->getMessage()], 400);
        }

        return new JsonResponse($result, 201);
    }

    #[Route('/export/xlsx', name: 'document_export_xlsx', methods: ['GET'])]
    public function exportXlsx(): BinaryFileResponse|JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $documents = $this->documentRepository->findBy(['owner' => $user], ['date' => 'DESC']);

        try {
            $filePath = $this->documentExportService->exportDocumentsToXlsx($documents);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Błąd eksportu: ' . $e->getMessage()], 500);
        }

        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'dokumenty.xlsx');
        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route('/export/monthly-report', name: 'document_export_monthly', methods: ['GET'])]
    public function exportMonthlyReport(Request $request): BinaryFileResponse|JsonResponse
    {
        $year = (int) $request->query->get('year', date('Y'));
        $month = (int) $request->query->get('month', date('m'));

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return new JsonResponse(['error' => 'Nieprawidłowy rok lub miesiąc.'], 400);
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        try {
            $monthlySummary = $this->documentRepository->getMonthlyExpenseSummary($user, $year);
            $categorySummary = $this->documentRepository->getCategoryExpenseSummary($user, $year, $month);
            $filePath = $this->documentExportService->exportMonthlyReportToXlsx(
                $monthlySummary, $categorySummary, $year, $month
            );
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Błąd generowania raportu: ' . $e->getMessage()], 500);
        }

        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            sprintf('raport_%d_%02d.xlsx', $year, $month)
        );
        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route('/{id}', name: 'document_show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $document = $this->documentRepository->find($id);

        if (!$document) {
            return new JsonResponse(['error' => 'Dokument nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $document->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        return new JsonResponse(['data' => $this->documentToArrayWithItems($document)]);
    }

    #[Route('', name: 'document_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return new JsonResponse(['error' => 'Nieprawidłowe dane JSON.'], 400);
        }

        if (empty($data['date']) || empty($data['contractorId']) || empty($data['category'])) {
            return new JsonResponse(['error' => 'Wymagane pola: date, contractorId, category.'], 400);
        }

        $contractor = $this->contractorRepository->find($data['contractorId']);
        if (!$contractor) {
            return new JsonResponse(['error' => 'Kontrahent nie znaleziony.'], 404);
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $document = new Document();
        $document->setOwner($user);
        $document->setContractor($contractor);
        $document->setDate(new \DateTimeImmutable($data['date']));
        $document->setCategory($data['category']);
        $document->setCurrency($data['currency'] ?? 'PLN');
        $document->setDocumentNumber($data['documentNumber'] ?? null);

        // Add items
        foreach (($data['items'] ?? []) as $itemData) {
            $item = new DocumentItem();
            $item->setName($itemData['name'] ?? '');
            $item->setQuantity($itemData['quantity'] ?? '1');
            $item->setUnitPrice($itemData['unitPrice'] ?? '0');
            $item->setVatRate($itemData['vatRate'] ?? '23');
            $document->addItem($item);
        }

        // Recalculate totals from items
        $document->recalculateFromItems();

        // Fetch exchange rate for foreign currencies
        if ($document->getCurrency() !== 'PLN') {
            try {
                $result = $this->nbpApiService->convertToPln(
                    $document->getAmountGross(),
                    $document->getCurrency(),
                    $document->getDate()
                );
                $document->setExchangeRate($result['exchangeRate']);
                $document->setAmountPln($result['amountPln']);
            } catch (\Exception $e) {
                return new JsonResponse([
                    'error' => 'Nie udało się pobrać kursu walut: ' . $e->getMessage(),
                ], 400);
            }
        }

        // Use provided totals if no items
        if ($document->getItems()->isEmpty()) {
            $document->setAmountNet($data['amountNet'] ?? '0');
            $document->setAmountVat($data['amountVat'] ?? '0');
            $document->setAmountGross($data['amountGross'] ?? '0');
        }

        $this->entityManager->persist($document);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Dokument utworzony.',
            'data' => $this->documentToArrayWithItems($document),
        ], 201);
    }

    #[Route('/{id}', name: 'document_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $document = $this->documentRepository->find($id);
        if (!$document) {
            return new JsonResponse(['error' => 'Dokument nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $document->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        if ($document->getStatus() !== Document::STATUS_DRAFT) {
            return new JsonResponse(['error' => 'Tylko szkice można edytować.'], 400);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return new JsonResponse(['error' => 'Nieprawidłowe dane JSON.'], 400);
        }

        if (isset($data['date'])) {
            $document->setDate(new \DateTimeImmutable($data['date']));
        }
        if (isset($data['category'])) {
            $document->setCategory($data['category']);
        }
        if (isset($data['currency'])) {
            $document->setCurrency($data['currency']);
        }
        if (isset($data['documentNumber'])) {
            $document->setDocumentNumber($data['documentNumber']);
        }
        if (isset($data['contractorId'])) {
            $contractor = $this->contractorRepository->find($data['contractorId']);
            if ($contractor) {
                $document->setContractor($contractor);
            }
        }

        // Replace items if provided
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($document->getItems()->toArray() as $existingItem) {
                $document->removeItem($existingItem);
                $this->entityManager->remove($existingItem);
            }
            foreach ($data['items'] as $itemData) {
                $item = new DocumentItem();
                $item->setName($itemData['name'] ?? '');
                $item->setQuantity($itemData['quantity'] ?? '1');
                $item->setUnitPrice($itemData['unitPrice'] ?? '0');
                $item->setVatRate($itemData['vatRate'] ?? '23');
                $document->addItem($item);
            }
            $document->recalculateFromItems();
        }

        $document->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Dokument zaktualizowany.',
            'data' => $this->documentToArrayWithItems($document),
        ]);
    }

    #[Route('/{id}', name: 'document_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $document = $this->documentRepository->find($id);
        if (!$document) {
            return new JsonResponse(['error' => 'Dokument nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $document->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        if ($document->getStatus() !== Document::STATUS_DRAFT) {
            return new JsonResponse(['error' => 'Tylko szkice można usunąć.'], 400);
        }

        $this->entityManager->remove($document);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Dokument usunięty.']);
    }

    #[Route('/{id}/confirm', name: 'document_confirm', methods: ['PATCH'])]
    public function confirm(string $id): JsonResponse
    {
        $document = $this->documentRepository->find($id);
        if (!$document) {
            return new JsonResponse(['error' => 'Dokument nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $document->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        if ($document->getStatus() !== Document::STATUS_DRAFT) {
            return new JsonResponse(['error' => 'Tylko szkice można zatwierdzić.'], 400);
        }

        $document->setStatus(Document::STATUS_CONFIRMED);
        $document->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Dokument zatwierdzony.',
            'data' => $this->documentToArray($document),
        ]);
    }

    private function documentToArray(Document $document): array
    {
        return [
            'id' => $document->getId()->toRfc4122(),
            'documentNumber' => $document->getDocumentNumber(),
            'date' => $document->getDate()->format('Y-m-d'),
            'contractorId' => $document->getContractor()->getId()->toRfc4122(),
            'contractorName' => $document->getContractor()->getName(),
            'currency' => $document->getCurrency(),
            'amountNet' => $document->getAmountNet(),
            'amountVat' => $document->getAmountVat(),
            'amountGross' => $document->getAmountGross(),
            'exchangeRate' => $document->getExchangeRate(),
            'amountPln' => $document->getAmountPln(),
            'category' => $document->getCategory(),
            'status' => $document->getStatus(),
            'createdAt' => $document->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }

    private function documentToArrayWithItems(Document $document): array
    {
        $data = $this->documentToArray($document);
        $data['items'] = [];
        foreach ($document->getItems() as $item) {
            $data['items'][] = [
                'id' => $item->getId()->toRfc4122(),
                'name' => $item->getName(),
                'quantity' => $item->getQuantity(),
                'unitPrice' => $item->getUnitPrice(),
                'vatRate' => $item->getVatRate(),
                'netAmount' => $item->getNetAmount(),
                'vatAmount' => $item->getVatAmount(),
                'grossAmount' => $item->getGrossAmount(),
            ];
        }
        return $data;
    }
}
