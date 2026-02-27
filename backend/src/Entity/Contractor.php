<?php

namespace App\Entity;

use App\Repository\ContractorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContractorRepository::class)]
#[ORM\Table(name: 'contractor')]
#[ORM\Index(columns: ['nip'], name: 'idx_contractor_nip')]
#[ORM\Index(columns: ['owner_id'], name: 'idx_contractor_owner')]
class Contractor
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank]
    #[Assert\Length(exactly: 10)]
    #[Assert\Regex(pattern: '/^\d{10}$/', message: 'NIP musi składać się z 10 cyfr.')]
    private string $nip;

    #[ORM\Column(length: 14, nullable: true)]
    private ?string $regon = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $name;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $vatStatus = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'contractors')]
    #[ORM\JoinColumn(nullable: false)]
    private User $owner;

    /** @var Collection<int, Document> */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'contractor')]
    private Collection $documents;

    /** @var Collection<int, VatVerificationLog> */
    #[ORM\OneToMany(targetEntity: VatVerificationLog::class, mappedBy: 'contractor', orphanRemoval: true)]
    private Collection $vatVerificationLogs;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->documents = new ArrayCollection();
        $this->vatVerificationLogs = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNip(): string
    {
        return $this->nip;
    }

    public function setNip(string $nip): static
    {
        $this->nip = preg_replace('/\D/', '', $nip);
        return $this;
    }

    public function getRegon(): ?string
    {
        return $this->regon;
    }

    public function setRegon(?string $regon): static
    {
        $this->regon = $regon;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;
        return $this;
    }

    public function getVatStatus(): ?string
    {
        return $this->vatStatus;
    }

    public function setVatStatus(?string $vatStatus): static
    {
        $this->vatStatus = $vatStatus;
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

    /** @return Collection<int, Document> */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    /** @return Collection<int, VatVerificationLog> */
    public function getVatVerificationLogs(): Collection
    {
        return $this->vatVerificationLogs;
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
}
