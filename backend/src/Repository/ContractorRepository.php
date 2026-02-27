<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Contractor;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contractor>
 */
class ContractorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contractor::class);
    }

    public function findByOwner(User $owner, int $page = 1, int $limit = 20): Paginator
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('c.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    public function findByNipAndOwner(string $nip, User $owner): ?Contractor
    {
        return $this->createQueryBuilder('c')
            ->where('c.nip = :nip')
            ->andWhere('c.owner = :owner')
            ->setParameter('nip', $nip)
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Contractor[]
     */
    public function findAllForVatVerification(): array
    {
        return $this->createQueryBuilder('c')
            ->getQuery()
            ->getResult();
    }
}
