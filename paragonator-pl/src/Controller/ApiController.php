<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class ApiController extends AbstractController
{
    protected function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentication required');
        }

        return $user;
    }

    protected function isAdmin(): bool
    {
        return $this->isGranted('ROLE_ADMIN');
    }

    protected function getJsonPayload(Request $request): array
    {
        if ($request->getContent() === '') {
            return [];
        }

        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : [];
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Invalid JSON payload');
        }
    }

    protected function paginated(array $items, int $page, int $limit, int $total): JsonResponse
    {
        return $this->json([
            'data' => $items,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => max(1, (int) ceil($total / max(1, $limit))),
            ],
        ]);
    }
}
