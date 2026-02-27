<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Document;
use App\Entity\DocumentItem;
use App\Repository\DocumentItemRepository;
use App\Repository\DocumentRepository;
use App\Service\ApiTransformer;
use App\Service\DocumentCalculationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class DocumentItemController extends ApiController
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly DocumentItemRepository $documentItemRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly DocumentCalculationService $calculationService,
        private readonly ApiTransformer $transformer,
    ) {
    }

    #[Route('/api/documents/{id}/items', name: 'api_document_item_add', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function add(int $id, Request $request): JsonResponse
    {
        $document = $this->documentRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$document) {
            return $this->json(['error' => 'Nie znaleziono dokumentu'], 404);
        }

        $payload = $this->getJsonPayload($request);
        $calculated = $this->calculationService->calculateFromItems([$payload]);
        $itemData = $calculated['items'][0] ?? null;

        if (!$itemData || trim((string) $itemData['name']) === '') {
            return $this->json(['error' => 'Nazwa pozycji jest wymagana'], 422);
        }

        $item = (new DocumentItem())
            ->setName((string) $itemData['name'])
            ->setQuantity((string) $itemData['quantity'])
            ->setUnitPriceNet((string) $itemData['unitPriceNet'])
            ->setVatRate((string) $itemData['vatRate'])
            ->setLineNet((string) $itemData['lineNet'])
            ->setLineVat((string) $itemData['lineVat'])
            ->setLineGross((string) $itemData['lineGross']);

        $document->addItem($item);
        $this->recalculateDocumentTotals($document);
        $document->touch();
        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->document($document)], 201);
    }

    #[Route('/api/document-items/{id}', name: 'api_document_item_update', requirements: ['id' => '\\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $item = $this->documentItemRepository->find($id);
        if (!$item) {
            return $this->json(['error' => 'Nie znaleziono pozycji'], 404);
        }

        $document = $item->getDocument();
        if (!$this->isAdmin() && $document->getOwner()->getId() !== $this->currentUser()->getId()) {
            return $this->json(['error' => 'Brak dostepu'], 403);
        }

        $payload = $this->getJsonPayload($request);
        $calculated = $this->calculationService->calculateFromItems([$payload]);
        $itemData = $calculated['items'][0] ?? null;
        if (!$itemData) {
            return $this->json(['error' => 'Bledne dane pozycji'], 422);
        }

        $item
            ->setName((string) $itemData['name'])
            ->setQuantity((string) $itemData['quantity'])
            ->setUnitPriceNet((string) $itemData['unitPriceNet'])
            ->setVatRate((string) $itemData['vatRate'])
            ->setLineNet((string) $itemData['lineNet'])
            ->setLineVat((string) $itemData['lineVat'])
            ->setLineGross((string) $itemData['lineGross']);

        $this->recalculateDocumentTotals($document);
        $document->touch();
        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->document($document)]);
    }

    #[Route('/api/document-items/{id}', name: 'api_document_item_delete', requirements: ['id' => '\\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $item = $this->documentItemRepository->find($id);
        if (!$item) {
            return $this->json(['error' => 'Nie znaleziono pozycji'], 404);
        }

        $document = $item->getDocument();
        if (!$this->isAdmin() && $document->getOwner()->getId() !== $this->currentUser()->getId()) {
            return $this->json(['error' => 'Brak dostepu'], 403);
        }

        $document->removeItem($item);
        $this->entityManager->remove($item);
        $this->recalculateDocumentTotals($document);
        $document->touch();
        $this->entityManager->flush();

        return $this->json(['message' => 'Usunieto pozycje']);
    }

    private function recalculateDocumentTotals(Document $document): void
    {
        $itemsPayload = [];
        foreach ($document->getItems() as $item) {
            $itemsPayload[] = [
                'name' => $item->getName(),
                'quantity' => $item->getQuantity(),
                'unitPriceNet' => $item->getUnitPriceNet(),
                'vatRate' => $item->getVatRate(),
            ];
        }

        $calculated = $this->calculationService->calculateFromItems($itemsPayload);
        $document
            ->setNetAmount($calculated['net'])
            ->setVatAmount($calculated['vat'])
            ->setGrossAmount($calculated['gross']);

        if ($document->getExchangeRate()) {
            $rate = (float) $document->getExchangeRate();
            $document
                ->setPlnNetAmount($this->calculationService->convertAmount($document->getNetAmount(), $rate))
                ->setPlnVatAmount($this->calculationService->convertAmount($document->getVatAmount(), $rate))
                ->setPlnGrossAmount($this->calculationService->convertAmount($document->getGrossAmount(), $rate));
        }
    }
}
