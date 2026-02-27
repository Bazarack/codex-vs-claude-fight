<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\MonthlyReport;
use App\Entity\User;
use App\Repository\MonthlyReportRepository;
use Doctrine\ORM\EntityManagerInterface;

class MonthlyReportService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly MonthlyReportRepository $monthlyReportRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function generateForUser(User $user, \DateTimeImmutable $month): MonthlyReport
    {
        $normalizedMonth = $month->modify('first day of this month')->setTime(0, 0);
        $summary = $this->dashboardService->monthlySummary($user, false, $normalizedMonth);

        $report = $this->monthlyReportRepository->findOneByOwnerAndMonth($user, $normalizedMonth) ?? (new MonthlyReport())
            ->setOwner($user)
            ->setMonth($normalizedMonth);

        $report
            ->setTotalGross((string) $summary['totalGross'])
            ->setCategoryBreakdown($summary['categories'])
            ->setGeneratedAt(new \DateTimeImmutable());

        $this->entityManager->persist($report);
        $this->entityManager->flush();

        return $report;
    }
}
