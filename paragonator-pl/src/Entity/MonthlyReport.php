<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MonthlyReportRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MonthlyReportRepository::class)]
#[ORM\Table(name: 'monthly_report')]
#[ORM\UniqueConstraint(name: 'uniq_owner_month', columns: ['owner_id', 'month'])]
class MonthlyReport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'monthlyReports')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $month;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $totalGross = '0.00';

    #[ORM\Column(type: 'json')]
    private array $categoryBreakdown = [];

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $generatedAt;

    public function __construct()
    {
        $this->generatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    public function getMonth(): \DateTimeImmutable
    {
        return $this->month;
    }

    public function setMonth(\DateTimeImmutable $month): self
    {
        $this->month = $month;

        return $this;
    }

    public function getTotalGross(): string
    {
        return $this->totalGross;
    }

    public function setTotalGross(string $totalGross): self
    {
        $this->totalGross = $totalGross;

        return $this;
    }

    public function getCategoryBreakdown(): array
    {
        return $this->categoryBreakdown;
    }

    public function setCategoryBreakdown(array $categoryBreakdown): self
    {
        $this->categoryBreakdown = $categoryBreakdown;

        return $this;
    }

    public function getGeneratedAt(): \DateTimeImmutable
    {
        return $this->generatedAt;
    }

    public function setGeneratedAt(\DateTimeImmutable $generatedAt): self
    {
        $this->generatedAt = $generatedAt;

        return $this;
    }
}
