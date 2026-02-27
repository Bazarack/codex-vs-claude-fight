<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MonthlyReport;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<MonthlyReport> */
class MonthlyReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MonthlyReport::class);
    }

    public function findOneByOwnerAndMonth(User $owner, \DateTimeImmutable $month): ?MonthlyReport
    {
        return $this->findOneBy([
            'owner' => $owner,
            'month' => $month->modify('first day of this month')->setTime(0, 0),
        ]);
    }
}
