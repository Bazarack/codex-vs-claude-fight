<?php

namespace App\Entity;

use App\Repository\VatVerificationLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: VatVerificationLogRepository::class)]
#[ORM\Table(name: 'vat_verification_log')]
#[ORM\Index(columns: ['contractor_id'], name: 'idx_vat_log_contractor')]
#[ORM\Index(columns: ['verified_at'], name: 'idx_vat_log_date')]
class VatVerificationLog
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Contractor::class, inversedBy: 'vatVerificationLogs')]
    #[ORM\JoinColumn(nullable: false)]
    private Contractor $contractor;

    #[ORM\Column(length: 10)]
    private string $nip;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $verificationDate;

    #[ORM\Column(length: 30)]
    private string $status;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $response = null;

    #[ORM\Column]
    private \DateTimeImmutable $verifiedAt;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->verifiedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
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

    public function getNip(): string
    {
        return $this->nip;
    }

    public function setNip(string $nip): static
    {
        $this->nip = $nip;
        return $this;
    }

    public function getVerificationDate(): \DateTimeImmutable
    {
        return $this->verificationDate;
    }

    public function setVerificationDate(\DateTimeImmutable $verificationDate): static
    {
        $this->verificationDate = $verificationDate;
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

    public function getResponse(): ?array
    {
        return $this->response;
    }

    public function setResponse(?array $response): static
    {
        $this->response = $response;
        return $this;
    }

    public function getVerifiedAt(): \DateTimeImmutable
    {
        return $this->verifiedAt;
    }
}
