<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Document;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Document> */
class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    public function paginateVisible(User $user, bool $isAdmin, int $page, int $limit, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.contractor', 'c')
            ->addSelect('c')
            ->orderBy('d.documentDate', $filters['sort'] ?? 'DESC')
            ->addOrderBy('d.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if (!$isAdmin) {
            $qb->andWhere('d.owner = :owner')->setParameter('owner', $user);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('d.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['category'])) {
            $qb->andWhere('LOWER(d.category) = :category')->setParameter('category', strtolower($filters['category']));
        }
        if (!empty($filters['dateFrom'])) {
            $qb->andWhere('d.documentDate >= :dateFrom')->setParameter('dateFrom', new \DateTimeImmutable($filters['dateFrom']));
        }
        if (!empty($filters['dateTo'])) {
            $qb->andWhere('d.documentDate <= :dateTo')->setParameter('dateTo', new \DateTimeImmutable($filters['dateTo']));
        }

        $items = $qb->getQuery()->getResult();

        $countQb = $this->createQueryBuilder('d')->select('COUNT(d.id)');
        if (!$isAdmin) {
            $countQb->andWhere('d.owner = :owner')->setParameter('owner', $user);
        }
        if (!empty($filters['status'])) {
            $countQb->andWhere('d.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['category'])) {
            $countQb->andWhere('LOWER(d.category) = :category')->setParameter('category', strtolower($filters['category']));
        }
        if (!empty($filters['dateFrom'])) {
            $countQb->andWhere('d.documentDate >= :dateFrom')->setParameter('dateFrom', new \DateTimeImmutable($filters['dateFrom']));
        }
        if (!empty($filters['dateTo'])) {
            $countQb->andWhere('d.documentDate <= :dateTo')->setParameter('dateTo', new \DateTimeImmutable($filters['dateTo']));
        }

        return ['items' => $items, 'total' => (int) $countQb->getQuery()->getSingleScalarResult()];
    }

    public function findVisibleById(int $id, User $user, bool $isAdmin): ?Document
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.contractor', 'c')
            ->addSelect('c')
            ->leftJoin('d.items', 'i')
            ->addSelect('i')
            ->andWhere('d.id = :id')
            ->setParameter('id', $id)
            ->setMaxResults(1);

        if (!$isAdmin) {
            $qb->andWhere('d.owner = :owner')->setParameter('owner', $user);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findForMonth(User $user, bool $isAdmin, \DateTimeImmutable $month): array
    {
        $from = $month->modify('first day of this month')->setTime(0, 0);
        $to = $month->modify('last day of this month')->setTime(23, 59, 59);

        $qb = $this->createQueryBuilder('d')
            ->andWhere('d.documentDate BETWEEN :from AND :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->andWhere('d.status = :status')
            ->setParameter('status', Document::STATUS_CONFIRMED);

        if (!$isAdmin) {
            $qb->andWhere('d.owner = :owner')->setParameter('owner', $user);
        }

        return $qb->getQuery()->getResult();
    }

    public function findBySourceHash(User $user, string $sourceHash): ?Document
    {
        return $this->findOneBy(['owner' => $user, 'sourceHash' => $sourceHash]);
    }
}
