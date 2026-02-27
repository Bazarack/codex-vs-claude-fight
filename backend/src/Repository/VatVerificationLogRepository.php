<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VatVerificationLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VatVerificationLog>
 */
class VatVerificationLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VatVerificationLog::class);
    }
}
