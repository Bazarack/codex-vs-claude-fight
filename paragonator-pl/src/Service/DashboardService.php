<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\DocumentRepository;

class DashboardService
{
    public function __construct(private readonly DocumentRepository $documentRepository)
    {
    }

    public function monthlySummary(User $user, bool $isAdmin, ?\DateTimeImmutable $month = null): array
    {
        $month = $month ?? new \DateTimeImmutable('first day of this month');
        $documents = $this->documentRepository->findForMonth($user, $isAdmin, $month);

        $total = 0.0;
        $categories = [];

        foreach ($documents as $document) {
            $amount = (float) ($document->getPlnGrossAmount() ?? $document->getGrossAmount());
            $total += $amount;
            $category = $document->getCategory();
            $categories[$category] = ($categories[$category] ?? 0.0) + $amount;
        }

        $categoryRows = [];
        foreach ($categories as $name => $value) {
            $categoryRows[] = ['category' => $name, 'value' => number_format($value, 2, '.', '')];
        }

        return [
            'month' => $month->format('Y-m-01'),
            'totalGross' => number_format($total, 2, '.', ''),
            'categories' => $categoryRows,
        ];
    }
}
