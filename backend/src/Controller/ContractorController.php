<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Contractor;
use App\Entity\VatVerificationLog;
use App\Repository\ContractorRepository;
use App\Service\GusApiService;
use App\Service\NipValidator;
use App\Service\VatWhiteListService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/contractors')]
class ContractorController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ContractorRepository $contractorRepository,
        private readonly GusApiService $gusApiService,
        private readonly VatWhiteListService $vatWhiteListService,
    ) {
    }

    #[Route('', name: 'contractor_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        $offset = ($page - 1) * $limit;

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if ($this->isGranted('ROLE_ADMIN')) {
            $contractors = $this->contractorRepository->findBy([], ['createdAt' => 'DESC'], $limit, $offset);
            $total = $this->contractorRepository->count([]);
        } else {
            $contractors = $this->contractorRepository->findBy(
                ['owner' => $user], ['createdAt' => 'DESC'], $limit, $offset
            );
            $total = $this->contractorRepository->count(['owner' => $user]);
        }

        return new JsonResponse([
            'data' => array_map([$this, 'contractorToArray'], $contractors),
            'meta' => ['page' => $page, 'limit' => $limit, 'total' => $total],
        ]);
    }

    #[Route('/fetch-gus', name: 'contractor_fetch_gus', methods: ['POST'])]
    public function fetchGus(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $nip = NipValidator::format($data['nip'] ?? '');

        if (!NipValidator::validate($nip)) {
            return new JsonResponse(['error' => 'Nieprawidłowy NIP.'], 400);
        }

        $companyData = $this->gusApiService->fetchByNip($nip);
        if (!$companyData) {
            return new JsonResponse(['error' => 'Nie znaleziono danych dla podanego NIP.'], 404);
        }

        return new JsonResponse(['data' => $companyData]);
    }

    #[Route('/{id}', name: 'contractor_show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $contractor = $this->contractorRepository->find($id);
        if (!$contractor) {
            return new JsonResponse(['error' => 'Kontrahent nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $contractor->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        return new JsonResponse(['data' => $this->contractorToArray($contractor)]);
    }

    #[Route('', name: 'contractor_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return new JsonResponse(['error' => 'Nieprawidłowe dane JSON.'], 400);
        }

        $nip = NipValidator::format($data['nip'] ?? '');
        if (!NipValidator::validate($nip)) {
            return new JsonResponse(['error' => 'Nieprawidłowy NIP.'], 400);
        }

        if (empty($data['name'])) {
            return new JsonResponse(['error' => 'Nazwa jest wymagana.'], 400);
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $contractor = new Contractor();
        $contractor->setNip($nip);
        $contractor->setName($data['name']);
        $contractor->setRegon($data['regon'] ?? null);
        $contractor->setAddress($data['address'] ?? null);
        $contractor->setOwner($user);

        $this->entityManager->persist($contractor);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Kontrahent utworzony.',
            'data' => $this->contractorToArray($contractor),
        ], 201);
    }

    #[Route('/{id}', name: 'contractor_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $contractor = $this->contractorRepository->find($id);
        if (!$contractor) {
            return new JsonResponse(['error' => 'Kontrahent nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $contractor->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return new JsonResponse(['error' => 'Nieprawidłowe dane JSON.'], 400);
        }

        if (isset($data['nip'])) {
            $nip = NipValidator::format($data['nip']);
            if (!NipValidator::validate($nip)) {
                return new JsonResponse(['error' => 'Nieprawidłowy NIP.'], 400);
            }
            $contractor->setNip($nip);
        }
        if (isset($data['name'])) {
            $contractor->setName($data['name']);
        }
        if (array_key_exists('regon', $data)) {
            $contractor->setRegon($data['regon']);
        }
        if (array_key_exists('address', $data)) {
            $contractor->setAddress($data['address']);
        }

        $contractor->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Kontrahent zaktualizowany.',
            'data' => $this->contractorToArray($contractor),
        ]);
    }

    #[Route('/{id}', name: 'contractor_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $contractor = $this->contractorRepository->find($id);
        if (!$contractor) {
            return new JsonResponse(['error' => 'Kontrahent nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $contractor->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        $this->entityManager->remove($contractor);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Kontrahent usunięty.']);
    }

    #[Route('/{id}/verify-vat', name: 'contractor_verify_vat', methods: ['POST'])]
    public function verifyVat(string $id): JsonResponse
    {
        $contractor = $this->contractorRepository->find($id);
        if (!$contractor) {
            return new JsonResponse(['error' => 'Kontrahent nie znaleziony.'], 404);
        }

        if (!$this->isGranted('ROLE_ADMIN') && $contractor->getOwner() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Brak dostępu.'], 403);
        }

        $today = new \DateTimeImmutable();
        $result = $this->vatWhiteListService->verifyNip($contractor->getNip(), $today);

        // Log verification
        $log = new VatVerificationLog();
        $log->setContractor($contractor);
        $log->setNip($contractor->getNip());
        $log->setVerificationDate($today);
        $log->setStatus($result['status']);
        $log->setResponse($result['response'] ?? null);

        $contractor->setVatStatus($result['status']);
        $contractor->setUpdatedAt($today);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Weryfikacja VAT zakończona.',
            'status' => $result['status'],
            'vatStatus' => $result['status'],
        ]);
    }

    private function contractorToArray(Contractor $contractor): array
    {
        return [
            'id' => $contractor->getId()->toRfc4122(),
            'nip' => $contractor->getNip(),
            'regon' => $contractor->getRegon(),
            'name' => $contractor->getName(),
            'address' => $contractor->getAddress(),
            'vatStatus' => $contractor->getVatStatus(),
            'createdAt' => $contractor->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}
