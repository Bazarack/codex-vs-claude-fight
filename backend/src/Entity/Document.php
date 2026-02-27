<?php

namespace App\Entity;

use App\Repository\DocumentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
#[ORM\Table(name: 'document')]
#[ORM\Index(columns: ['owner_id'], name: 'idx_document_owner')]
#[ORM\Index(columns: ['contractor_id'], name: 'idx_document_contractor')]
#[ORM\Index(columns: ['date'], name: 'idx_document_date')]
#[ORM\Index(columns: ['status'], name: 'idx_document_status')]
#[ORM\Index(columns: ['category'], name: 'idx_document_category')]
#[ORM\UniqueConstraint(name: 'uq_document_number_owner', columns: ['document_number', 'owner_id'])]
class Document
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $documentNumber = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotBlank]
    private \DateTimeImmutable $date;

    #[ORM\ManyToOne(targetEntity: Contractor::class, inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: false)]
    private Contractor $contractor;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: false)]
    private User $owner;

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank]
    #[Assert\Length(exactly: 3)]
    private string $currency = 'PLN';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    private string $amountNet;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    private string $amountVat;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    private string $amountGross;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 4, nullable: true)]
    private ?string $exchangeRate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    private ?string $amountPln = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $category;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_DRAFT, self::STATUS_CONFIRMED])]
    private string $status = self::STATUS_DRAFT;

    /** @var Collection<int, DocumentItem> */
    #[ORM\OneToMany(targetEntity: DocumentItem::class, mappedBy: 'document', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getDocumentNumber(): ?string
    {
        return $this->documentNumber;
    }

    public function setDocumentNumber(?string $documentNumber): static
    {
        $this->documentNumber = $documentNumber;
        return $this;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getContractor(): Contractor
    {
        return $this->contractor;
    }

    public function setContractor(Contractor $contractor): static
    {
        $this->contractor = $contractor;
        return $this;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): static
    {
        $this->owner = $owner;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper($currency);
        return $this;
    }

    public function getAmountNet(): string
    {
        return $this->amountNet;
    }

    public function setAmountNet(string $amountNet): static
    {
        $this->amountNet = $amountNet;
        return $this;
    }

    public function getAmountVat(): string
    {
        return $this->amountVat;
    }

    public function setAmountVat(string $amountVat): static
    {
        $this->amountVat = $amountVat;
        return $this;
    }

    public function getAmountGross(): string
    {
        return $this->amountGross;
    }

    public function setAmountGross(string $amountGross): static
    {
        $this->amountGross = $amountGross;
        return $this;
    }

    public function getExchangeRate(): ?string
    {
        return $this->exchangeRate;
    }

    public function setExchangeRate(?string $exchangeRate): static
    {
        $this->exchangeRate = $exchangeRate;
        return $this;
    }

    public function getAmountPln(): ?string
    {
        return $this->amountPln;
    }

    public function setAmountPln(?string $amountPln): static
    {
        $this->amountPln = $amountPln;
        return $this;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    /** @return Collection<int, DocumentItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(DocumentItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setDocument($this);
        }
        return $this;
    }

    public function removeItem(DocumentItem $item): static
    {
        $this->items->removeElement($item);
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

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function recalculateFromItems(): void
    {
        $net = '0';
        $vat = '0';
        $gross = '0';

        foreach ($this->items as $item) {
            $itemNet = bcmul($item->getQuantity(), $item->getUnitPrice(), 2);
            $itemVat = bcmul($itemNet, bcdiv($item->getVatRate(), '100', 4), 2);
            $itemGross = bcadd($itemNet, $itemVat, 2);

            $net = bcadd($net, $itemNet, 2);
            $vat = bcadd($vat, $itemVat, 2);
            $gross = bcadd($gross, $itemGross, 2);
        }

        $this->amountNet = $net;
        $this->amountVat = $vat;
        $this->amountGross = $gross;
    }
}
