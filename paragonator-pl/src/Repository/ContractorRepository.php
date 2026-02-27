<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Contractor;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Contractor> */
class ContractorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contractor::class);
    }

    public function paginateVisible(User $user, bool $isAdmin, int $page, int $limit, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.updatedAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if (!$isAdmin) {
            $qb->andWhere('c.owner = :owner')->setParameter('owner', $user);
        }

        if ($search !== null && $search !== '') {
            $qb->andWhere('LOWER(c.name) LIKE :search OR c.nip LIKE :search')
                ->setParameter('search', '%' . strtolower($search) . '%');
        }

        $items = $qb->getQuery()->getResult();

        $countQb = $this->createQueryBuilder('c')->select('COUNT(c.id)');
        if (!$isAdmin) {
            $countQb->andWhere('c.owner = :owner')->setParameter('owner', $user);
        }
        if ($search !== null && $search !== '') {
            $countQb->andWhere('LOWER(c.name) LIKE :search OR c.nip LIKE :search')
                ->setParameter('search', '%' . strtolower($search) . '%');
        }

        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        return ['items' => $items, 'total' => $total];
    }

    public function findVisibleById(int $id, User $user, bool $isAdmin): ?Contractor
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.id = :id')
            ->setParameter('id', $id)
            ->setMaxResults(1);

        if (!$isAdmin) {
            $qb->andWhere('c.owner = :owner')->setParameter('owner', $user);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }
}
