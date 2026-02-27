<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contractor;
use App\Entity\Document;
use App\Entity\DocumentItem;
use App\Entity\MonthlyReport;
use App\Entity\User;
use App\Entity\VatVerificationLog;

class ApiTransformer
{
    public function user(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'createdAt' => $user->getCreatedAt()->format(DATE_ATOM),
        ];
    }

    public function contractor(Contractor $contractor): array
    {
        return [
            'id' => $contractor->getId(),
            'nip' => $contractor->getNip(),
            'regon' => $contractor->getRegon(),
            'name' => $contractor->getName(),
            'address' => $contractor->getAddress(),
            'vatStatus' => $contractor->getVatStatus(),
            'createdAt' => $contractor->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $contractor->getUpdatedAt()->format(DATE_ATOM),
        ];
    }

    public function document(Document $document): array
    {
        return [
            'id' => $document->getId(),
            'documentDate' => $document->getDocumentDate()->format('Y-m-d'),
            'contractor' => $this->contractor($document->getContractor()),
            'currency' => $document->getCurrency(),
            'netAmount' => $document->getNetAmount(),
            'vatAmount' => $document->getVatAmount(),
            'grossAmount' => $document->getGrossAmount(),
            'category' => $document->getCategory(),
            'status' => $document->getStatus(),
            'exchangeRate' => $document->getExchangeRate(),
            'plnNetAmount' => $document->getPlnNetAmount(),
            'plnVatAmount' => $document->getPlnVatAmount(),
            'plnGrossAmount' => $document->getPlnGrossAmount(),
            'items' => array_map(fn (DocumentItem $item) => $this->documentItem($item), $document->getItems()->toArray()),
            'createdAt' => $document->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $document->getUpdatedAt()->format(DATE_ATOM),
        ];
    }

    public function documentItem(DocumentItem $item): array
    {
        return [
            'id' => $item->getId(),
            'name' => $item->getName(),
            'quantity' => $item->getQuantity(),
            'unitPriceNet' => $item->getUnitPriceNet(),
            'vatRate' => $item->getVatRate(),
            'lineNet' => $item->getLineNet(),
            'lineVat' => $item->getLineVat(),
            'lineGross' => $item->getLineGross(),
        ];
    }

    public function vatLog(VatVerificationLog $log): array
    {
        return [
            'id' => $log->getId(),
            'contractorId' => $log->getContractor()->getId(),
            'documentId' => $log->getDocument()?->getId(),
            'nip' => $log->getNip(),
            'status' => $log->getStatus(),
            'checkedAt' => $log->getCheckedAt()->format(DATE_ATOM),
            'source' => $log->getSource(),
            'request' => $log->getRequestPayload(),
            'response' => $log->getResponsePayload(),
        ];
    }

    public function monthlyReport(MonthlyReport $report): array
    {
        return [
            'id' => $report->getId(),
            'month' => $report->getMonth()->format('Y-m-01'),
            'totalGross' => $report->getTotalGross(),
            'categoryBreakdown' => $report->getCategoryBreakdown(),
            'generatedAt' => $report->getGeneratedAt()->format(DATE_ATOM),
        ];
    }
}
