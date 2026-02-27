<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DocumentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
#[ORM\Table(name: 'document')]
#[ORM\Index(name: 'idx_document_date', columns: ['document_date'])]
#[ORM\Index(name: 'idx_document_category', columns: ['category'])]
#[ORM\UniqueConstraint(name: 'uniq_owner_source_hash', columns: ['owner_id', 'source_hash'])]
class Document
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\ManyToOne(targetEntity: Contractor::class, inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Contractor $contractor;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $documentDate;

    #[ORM\Column(length: 3)]
    private string $currency = 'PLN';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $netAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $vatAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $grossAmount = '0.00';

    #[ORM\Column(length: 120)]
    private string $category;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 6, nullable: true)]
    private ?string $exchangeRate = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    private ?string $plnNetAmount = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    private ?string $plnVatAmount = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    private ?string $plnGrossAmount = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, DocumentItem> */
    #[ORM\OneToMany(mappedBy: 'document', targetEntity: DocumentItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    /** @var Collection<int, VatVerificationLog> */
    #[ORM\OneToMany(mappedBy: 'document', targetEntity: VatVerificationLog::class)]
    private Collection $verificationLogs;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
        $this->verificationLogs = new ArrayCollection();
        $this->documentDate = new \DateTimeImmutable();
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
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

    public function getContractor(): Contractor
    {
        return $this->contractor;
    }

    public function setContractor(Contractor $contractor): self
    {
        $this->contractor = $contractor;

        return $this;
    }

    public function getDocumentDate(): \DateTimeImmutable
    {
        return $this->documentDate;
    }

    public function setDocumentDate(\DateTimeImmutable $documentDate): self
    {
        $this->documentDate = $documentDate;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getNetAmount(): string
    {
        return $this->netAmount;
    }

    public function setNetAmount(string $netAmount): self
    {
        $this->netAmount = $netAmount;

        return $this;
    }

    public function getVatAmount(): string
    {
        return $this->vatAmount;
    }

    public function setVatAmount(string $vatAmount): self
    {
        $this->vatAmount = $vatAmount;

        return $this;
    }

    public function getGrossAmount(): string
    {
        return $this->grossAmount;
    }

    public function setGrossAmount(string $grossAmount): self
    {
        $this->grossAmount = $grossAmount;

        return $this;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getExchangeRate(): ?string
    {
        return $this->exchangeRate;
    }

    public function setExchangeRate(?string $exchangeRate): self
    {
        $this->exchangeRate = $exchangeRate;

        return $this;
    }

    public function getPlnNetAmount(): ?string
    {
        return $this->plnNetAmount;
    }

    public function setPlnNetAmount(?string $plnNetAmount): self
    {
        $this->plnNetAmount = $plnNetAmount;

        return $this;
    }

    public function getPlnVatAmount(): ?string
    {
        return $this->plnVatAmount;
    }

    public function setPlnVatAmount(?string $plnVatAmount): self
    {
        $this->plnVatAmount = $plnVatAmount;

        return $this;
    }

    public function getPlnGrossAmount(): ?string
    {
        return $this->plnGrossAmount;
    }

    public function setPlnGrossAmount(?string $plnGrossAmount): self
    {
        $this->plnGrossAmount = $plnGrossAmount;

        return $this;
    }

    public function getSourceHash(): ?string
    {
        return $this->sourceHash;
    }

    public function setSourceHash(?string $sourceHash): self
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return Collection<int, DocumentItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(DocumentItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setDocument($this);
        }

        return $this;
    }

    public function removeItem(DocumentItem $item): self
    {
        $this->items->removeElement($item);

        return $this;
    }

    public function clearItems(): void
    {
        foreach ($this->items as $item) {
            $this->items->removeElement($item);
        }
    }
}
