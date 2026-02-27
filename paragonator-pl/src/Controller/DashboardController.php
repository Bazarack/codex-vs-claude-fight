<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/dashboard')]
class DashboardController extends ApiController
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    #[Route('/summary', name: 'api_dashboard_summary', methods: ['GET'])]
    public function summary(Request $request): JsonResponse
    {
        $monthInput = (string) $request->query->get('month', date('Y-m-01'));
        $month = new \DateTimeImmutable($monthInput);

        $summary = $this->dashboardService->monthlySummary($this->currentUser(), $this->isAdmin(), $month);

        return $this->json(['data' => $summary]);
    }
}
