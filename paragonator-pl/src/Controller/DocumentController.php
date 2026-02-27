<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Document;
use App\Entity\DocumentItem;
use App\Repository\ContractorRepository;
use App\Repository\DocumentRepository;
use App\Service\ApiTransformer;
use App\Service\DocumentCalculationService;
use App\Service\NbpApiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/documents')]
class DocumentController extends ApiController
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly ContractorRepository $contractorRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly DocumentCalculationService $calculationService,
        private readonly NbpApiClient $nbpApiClient,
        private readonly ApiTransformer $transformer,
    ) {
    }

    #[Route('', name: 'api_document_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        $filters = [
            'status' => $request->query->get('status'),
            'category' => $request->query->get('category'),
            'dateFrom' => $request->query->get('dateFrom'),
            'dateTo' => $request->query->get('dateTo'),
            'sort' => strtoupper((string) $request->query->get('sort', 'DESC')) === 'ASC' ? 'ASC' : 'DESC',
        ];

        $result = $this->documentRepository->paginateVisible($user, $this->isAdmin(), $page, $limit, $filters);

        return $this->paginated(
            array_map(fn (Document $d) => $this->transformer->document($d), $result['items']),
            $page,
            $limit,
            $result['total']
        );
    }

    #[Route('/{id}', name: 'api_document_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $document = $this->documentRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$document) {
            return $this->json(['error' => 'Nie znaleziono dokumentu'], 404);
        }

        return $this->json(['data' => $this->transformer->document($document)]);
    }

    #[Route('', name: 'api_document_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $document = new Document();
        $document->setOwner($this->currentUser());

        try {
            $this->applyPayload($document, $this->getJsonPayload($request));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Nie udalo sie zapisac dokumentu', 'message' => $e->getMessage()], 502);
        }

        $this->entityManager->persist($document);
        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->document($document)], 201);
    }

    #[Route('/{id}', name: 'api_document_update', requirements: ['id' => '\\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $document = $this->documentRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$document) {
            return $this->json(['error' => 'Nie znaleziono dokumentu'], 404);
        }

        try {
            $this->applyPayload($document, $this->getJsonPayload($request));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Nie udalo sie zaktualizowac dokumentu', 'message' => $e->getMessage()], 502);
        }

        $document->touch();
        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->document($document)]);
    }

    #[Route('/{id}', name: 'api_document_delete', requirements: ['id' => '\\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $document = $this->documentRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$document) {
            return $this->json(['error' => 'Nie znaleziono dokumentu'], 404);
        }

        $this->entityManager->remove($document);
        $this->entityManager->flush();

        return $this->json(['message' => 'Usunieto']);
    }

    private function applyPayload(Document $document, array $payload): void
    {
        $owner = $document->getOwner();
        $isAdmin = $this->isAdmin();

        $contractorId = (int) ($payload['contractorId'] ?? 0);
        $contractor = $this->contractorRepository->findVisibleById($contractorId, $owner, $isAdmin);

        if (!$contractor) {
            throw new \InvalidArgumentException('Niepoprawny contractorId');
        }

        $documentDate = new \DateTimeImmutable((string) ($payload['documentDate'] ?? date('Y-m-d')));
        $category = trim((string) ($payload['category'] ?? 'inne'));
        $status = (string) ($payload['status'] ?? Document::STATUS_DRAFT);

        if (!in_array($status, [Document::STATUS_DRAFT, Document::STATUS_CONFIRMED], true)) {
            throw new \InvalidArgumentException('Niepoprawny status dokumentu');
        }

        $document
            ->setContractor($contractor)
            ->setDocumentDate($documentDate)
            ->setCurrency((string) ($payload['currency'] ?? 'PLN'))
            ->setCategory($category)
            ->setStatus($status);

        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        if ($items !== []) {
            $calculated = $this->calculationService->calculateFromItems($items);
            $document->clearItems();
            foreach ($calculated['items'] as $itemData) {
                $item = (new DocumentItem())
                    ->setName((string) ($itemData['name'] ?? 'Pozycja'))
                    ->setQuantity((string) $itemData['quantity'])
                    ->setUnitPriceNet((string) $itemData['unitPriceNet'])
                    ->setVatRate((string) $itemData['vatRate'])
                    ->setLineNet((string) $itemData['lineNet'])
                    ->setLineVat((string) $itemData['lineVat'])
                    ->setLineGross((string) $itemData['lineGross']);
                $document->addItem($item);
            }

            $document
                ->setNetAmount($calculated['net'])
                ->setVatAmount($calculated['vat'])
                ->setGrossAmount($calculated['gross']);
        } else {
            $document
                ->setNetAmount(number_format((float) ($payload['netAmount'] ?? 0), 2, '.', ''))
                ->setVatAmount(number_format((float) ($payload['vatAmount'] ?? 0), 2, '.', ''))
                ->setGrossAmount(number_format((float) ($payload['grossAmount'] ?? 0), 2, '.', ''));
        }

        if ($document->getCurrency() !== 'PLN') {
            $rate = $this->nbpApiClient->getRateForDate($document->getCurrency(), $document->getDocumentDate());
            $document
                ->setExchangeRate(number_format($rate, 6, '.', ''))
                ->setPlnNetAmount($this->calculationService->convertAmount($document->getNetAmount(), $rate))
                ->setPlnVatAmount($this->calculationService->convertAmount($document->getVatAmount(), $rate))
                ->setPlnGrossAmount($this->calculationService->convertAmount($document->getGrossAmount(), $rate));
        } else {
            $document
                ->setExchangeRate('1.000000')
                ->setPlnNetAmount($document->getNetAmount())
                ->setPlnVatAmount($document->getVatAmount())
                ->setPlnGrossAmount($document->getGrossAmount());
        }
    }
}
