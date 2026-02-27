<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ContractorRepository;
use App\Repository\DocumentRepository;
use App\Service\ApiTransformer;
use App\Service\CompanyLookupService;
use App\Service\NbpApiClient;
use App\Service\NipValidatorService;
use App\Service\VatVerificationService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/integrations')]
class IntegrationController extends ApiController
{
    public function __construct(
        private readonly NbpApiClient $nbpApiClient,
        private readonly VatVerificationService $vatVerificationService,
        private readonly ContractorRepository $contractorRepository,
        private readonly DocumentRepository $documentRepository,
        private readonly CompanyLookupService $companyLookupService,
        private readonly NipValidatorService $nipValidator,
        private readonly ApiTransformer $transformer,
    ) {
    }

    #[Route('/nbp/rate', name: 'api_nbp_rate', methods: ['GET'])]
    public function nbpRate(Request $request): JsonResponse
    {
        $currency = strtoupper((string) $request->query->get('currency', 'EUR'));
        $dateString = (string) $request->query->get('date', date('Y-m-d'));

        try {
            $date = new \DateTimeImmutable($dateString);
            $rate = $this->nbpApiClient->getRateForDate($currency, $date);

            return $this->json(['currency' => $currency, 'date' => $date->format('Y-m-d'), 'rate' => $rate]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Nie udalo sie pobrac kursu NBP', 'message' => $e->getMessage()], 502);
        }
    }

    #[Route('/vat/check', name: 'api_vat_check', methods: ['POST'])]
    public function checkVat(Request $request): JsonResponse
    {
        $payload = $this->getJsonPayload($request);
        $user = $this->currentUser();

        $document = null;
        if (!empty($payload['documentId'])) {
            $document = $this->documentRepository->findVisibleById((int) $payload['documentId'], $user, $this->isAdmin());
            if (!$document) {
                return $this->json(['error' => 'Nie znaleziono dokumentu'], 404);
            }
            $contractor = $document->getContractor();
            $date = $document->getDocumentDate();
        } else {
            $contractor = $this->contractorRepository->findVisibleById((int) ($payload['contractorId'] ?? 0), $user, $this->isAdmin());
            if (!$contractor) {
                return $this->json(['error' => 'Nie znaleziono kontrahenta'], 404);
            }
            $date = new \DateTimeImmutable((string) ($payload['date'] ?? date('Y-m-d')));
        }

        try {
            $log = $this->vatVerificationService->verifyAndLog($contractor, $date, $document);
            return $this->json(['data' => $this->transformer->vatLog($log)]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Blad weryfikacji VAT', 'message' => $e->getMessage()], 502);
        }
    }

    #[Route('/company/{nip}', name: 'api_company_lookup', methods: ['GET'])]
    public function companyLookup(string $nip): JsonResponse
    {
        $nip = $this->nipValidator->normalize($nip);
        if (!$this->nipValidator->isValid($nip)) {
            return $this->json(['error' => 'Niepoprawny NIP'], 422);
        }

        try {
            return $this->json(['data' => $this->companyLookupService->lookupByNip($nip)]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Nie udalo sie pobrac danych firmy', 'message' => $e->getMessage()], 502);
        }
    }
}
