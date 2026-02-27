<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Document;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Document>
 */
class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    public function findByOwnerPaginated(
        User $owner,
        int $page,
        int $limit,
        ?string $status = null,
        ?string $category = null,
        ?string $sortBy = null,
        ?string $sortDir = null,
    ): Paginator {
        $qb = $this->createQueryBuilder('d')
            ->where('d.owner = :owner')
            ->setParameter('owner', $owner);

        if ($status !== null) {
            $qb->andWhere('d.status = :status')
                ->setParameter('status', $status);
        }

        if ($category !== null) {
            $qb->andWhere('d.category = :category')
                ->setParameter('category', $category);
        }

        $allowedSortFields = ['date', 'amountGross', 'amountNet', 'createdAt', 'category', 'status'];
        $sortField = in_array($sortBy, $allowedSortFields, true) ? 'd.' . $sortBy : 'd.date';
        $sortDir = strtoupper($sortDir ?? 'DESC');
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }

        $qb->orderBy($sortField, $sortDir)
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    public function findAllPaginated(int $page, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('d')
            ->orderBy('d.date', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    /**
     * @return Document[]
     */
    public function findByOwnerAndMonth(User $owner, int $year, int $month): array
    {
        $startDate = new \DateTimeImmutable(sprintf('%d-%02d-01', $year, $month));
        $endDate = $startDate->modify('last day of this month');

        return $this->createQueryBuilder('d')
            ->where('d.owner = :owner')
            ->andWhere('d.date >= :startDate')
            ->andWhere('d.date <= :endDate')
            ->setParameter('owner', $owner)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('d.date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{month: int, total: string}>
     */
    public function getMonthlyExpenseSummary(User $owner, int $year): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT EXTRACT(MONTH FROM d.date)::int AS month, SUM(d.amount_gross) AS total
            FROM document d
            WHERE d.owner_id = :ownerId
              AND EXTRACT(YEAR FROM d.date) = :year
            GROUP BY month
            ORDER BY month ASC
        ';

        return $conn->fetchAllAssociative($sql, [
            'ownerId' => $owner->getId()->toRfc4122(),
            'year' => $year,
        ]);
    }

    /**
     * @return array<int, array{category: string, total: string}>
     */
    public function getCategoryExpenseSummary(User $owner, int $year, int $month): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT d.category, SUM(d.amount_gross) AS total
            FROM document d
            WHERE d.owner_id = :ownerId
              AND EXTRACT(YEAR FROM d.date) = :year
              AND EXTRACT(MONTH FROM d.date) = :month
            GROUP BY d.category
            ORDER BY total DESC
        ';

        return $conn->fetchAllAssociative($sql, [
            'ownerId' => $owner->getId()->toRfc4122(),
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function findByDocumentNumberAndOwner(string $number, User $owner): ?Document
    {
        return $this->createQueryBuilder('d')
            ->where('d.documentNumber = :number')
            ->andWhere('d.owner = :owner')
            ->setParameter('number', $number)
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
