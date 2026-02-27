<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Document;
use App\Entity\User;
use App\Repository\DocumentRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly DocumentRepository $documentRepository,
    ) {
    }

    #[Route('/users', name: 'admin_users_list', methods: ['GET'])]
    public function listUsers(): JsonResponse
    {
        $users = $this->userRepository->findAll();

        return new JsonResponse([
            'data' => array_map(fn(User $u) => [
                'id' => $u->getId()->toRfc4122(),
                'email' => $u->getEmail(),
                'name' => $u->getName(),
                'roles' => $u->getRoles(),
                'createdAt' => $u->getCreatedAt()->format('Y-m-d H:i:s'),
            ], $users),
        ]);
    }

    #[Route('/documents', name: 'admin_documents_list', methods: ['GET'])]
    public function listDocuments(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));

        $paginator = $this->documentRepository->findAllPaginated($page, $limit);

        $documents = [];
        foreach ($paginator as $doc) {
            $documents[] = [
                'id' => $doc->getId()->toRfc4122(),
                'documentNumber' => $doc->getDocumentNumber(),
                'date' => $doc->getDate()->format('Y-m-d'),
                'category' => $doc->getCategory(),
                'amountGross' => $doc->getAmountGross(),
                'currency' => $doc->getCurrency(),
                'status' => $doc->getStatus(),
                'ownerEmail' => $doc->getOwner()->getEmail(),
                'contractorName' => $doc->getContractor()->getName(),
            ];
        }

        return new JsonResponse([
            'data' => $documents,
            'meta' => ['page' => $page, 'limit' => $limit, 'total' => count($paginator)],
        ]);
    }
}
