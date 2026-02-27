<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Contractor;
use App\Repository\ContractorRepository;
use App\Service\ApiTransformer;
use App\Service\CompanyLookupService;
use App\Service\NipValidatorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/contractors')]
class ContractorController extends ApiController
{
    public function __construct(
        private readonly ContractorRepository $contractorRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly NipValidatorService $nipValidator,
        private readonly CompanyLookupService $companyLookupService,
        private readonly ApiTransformer $transformer,
    ) {
    }

    #[Route('', name: 'api_contractor_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        $search = $request->query->get('search');

        $result = $this->contractorRepository->paginateVisible($user, $this->isAdmin(), $page, $limit, is_string($search) ? $search : null);

        return $this->paginated(
            array_map(fn (Contractor $c) => $this->transformer->contractor($c), $result['items']),
            $page,
            $limit,
            $result['total']
        );
    }

    #[Route('', name: 'api_contractor_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $payload = $this->getJsonPayload($request);

        $nip = $this->nipValidator->normalize((string) ($payload['nip'] ?? ''));
        if (!$this->nipValidator->isValid($nip)) {
            return $this->json(['error' => 'Niepoprawny NIP'], 422);
        }

        if ($this->contractorRepository->findOneBy(['owner' => $user, 'nip' => $nip])) {
            return $this->json(['error' => 'Kontrahent z tym NIP juz istnieje'], 409);
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return $this->json(['error' => 'Nazwa jest wymagana'], 422);
        }

        $contractor = (new Contractor())
            ->setOwner($user)
            ->setNip($nip)
            ->setRegon(($payload['regon'] ?? null) ?: null)
            ->setName($name)
            ->setAddress(($payload['address'] ?? null) ?: null)
            ->setVatStatus(($payload['vatStatus'] ?? null) ?: null);

        $this->entityManager->persist($contractor);
        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->contractor($contractor)], 201);
    }

    #[Route('/lookup/{nip}', name: 'api_contractor_lookup', methods: ['GET'])]
    public function lookup(string $nip): JsonResponse
    {
        $normalized = $this->nipValidator->normalize($nip);
        if (!$this->nipValidator->isValid($normalized)) {
            return $this->json(['error' => 'Niepoprawny NIP'], 422);
        }

        try {
            $data = $this->companyLookupService->lookupByNip($normalized);
            return $this->json(['data' => $data]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Nie udalo sie pobrac danych firmy', 'message' => $e->getMessage()], 502);
        }
    }

    #[Route('/{id}', name: 'api_contractor_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $contractor = $this->contractorRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$contractor) {
            return $this->json(['error' => 'Nie znaleziono kontrahenta'], 404);
        }

        return $this->json(['data' => $this->transformer->contractor($contractor)]);
    }

    #[Route('/{id}', name: 'api_contractor_update', requirements: ['id' => '\\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $contractor = $this->contractorRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$contractor) {
            return $this->json(['error' => 'Nie znaleziono kontrahenta'], 404);
        }

        $payload = $this->getJsonPayload($request);

        if (isset($payload['nip'])) {
            $nip = $this->nipValidator->normalize((string) $payload['nip']);
            if (!$this->nipValidator->isValid($nip)) {
                return $this->json(['error' => 'Niepoprawny NIP'], 422);
            }
            $contractor->setNip($nip);
        }

        if (isset($payload['name']) && trim((string) $payload['name']) === '') {
            return $this->json(['error' => 'Nazwa jest wymagana'], 422);
        }

        $contractor
            ->setName((string) ($payload['name'] ?? $contractor->getName()))
            ->setRegon(($payload['regon'] ?? $contractor->getRegon()) ?: null)
            ->setAddress(($payload['address'] ?? $contractor->getAddress()) ?: null)
            ->setVatStatus(($payload['vatStatus'] ?? $contractor->getVatStatus()) ?: null);

        $contractor->touch();

        $this->entityManager->flush();

        return $this->json(['data' => $this->transformer->contractor($contractor)]);
    }

    #[Route('/{id}', name: 'api_contractor_delete', requirements: ['id' => '\\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $contractor = $this->contractorRepository->findVisibleById($id, $this->currentUser(), $this->isAdmin());
        if (!$contractor) {
            return $this->json(['error' => 'Nie znaleziono kontrahenta'], 404);
        }

        $this->entityManager->remove($contractor);
        $this->entityManager->flush();

        return $this->json(['message' => 'Usunieto']);
    }
}
