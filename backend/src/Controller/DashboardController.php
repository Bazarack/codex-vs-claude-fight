<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\DocumentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/dashboard')]
class DashboardController extends AbstractController
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
    ) {
    }

    #[Route('/monthly-summary', name: 'dashboard_monthly_summary', methods: ['GET'])]
    public function monthlySummary(Request $request): JsonResponse
    {
        $year = (int) $request->query->get('year', date('Y'));

        if ($year < 2000 || $year > 2100) {
            return new JsonResponse(['error' => 'Rok musi być w zakresie 2000-2100.'], 400);
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $results = $this->documentRepository->getMonthlyExpenseSummary($user, $year);

        // Fill all 12 months
        $summary = [];
        for ($m = 1; $m <= 12; $m++) {
            $summary[$m] = [
                'month' => $m,
                'totalGross' => '0.00',
            ];
        }

        foreach ($results as $row) {
            $month = (int) $row['month'];
            $summary[$month]['totalGross'] = number_format((float) $row['total'], 2, '.', '');
        }

        return new JsonResponse([
            'data' => array_values($summary),
        ]);
    }

    #[Route('/category-summary', name: 'dashboard_category_summary', methods: ['GET'])]
    public function categorySummary(Request $request): JsonResponse
    {
        $year = (int) $request->query->get('year', date('Y'));
        $month = (int) $request->query->get('month', date('m'));

        if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
            return new JsonResponse(['error' => 'Nieprawidłowy rok lub miesiąc.'], 400);
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $results = $this->documentRepository->getCategoryExpenseSummary($user, $year, $month);

        $categories = array_map(fn(array $row) => [
            'category' => $row['category'],
            'totalGross' => number_format((float) $row['total'], 2, '.', ''),
        ], $results);

        return new JsonResponse([
            'data' => $categories,
        ]);
    }
}
