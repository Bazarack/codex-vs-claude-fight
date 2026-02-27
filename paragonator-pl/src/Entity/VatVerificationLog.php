<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VatVerificationLogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VatVerificationLogRepository::class)]
#[ORM\Table(name: 'vat_verification_log')]
#[ORM\Index(name: 'idx_vat_checked_at', columns: ['checked_at'])]
class VatVerificationLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Contractor::class, inversedBy: 'verificationLogs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Contractor $contractor;

    #[ORM\ManyToOne(targetEntity: Document::class, inversedBy: 'verificationLogs')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Document $document = null;

    #[ORM\Column(length: 10)]
    private string $nip;

    #[ORM\Column(length: 80)]
    private string $status;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $checkedAt;

    #[ORM\Column(type: 'json')]
    private array $requestPayload = [];

    #[ORM\Column(type: 'json')]
    private array $responsePayload = [];

    #[ORM\Column(length: 60)]
    private string $source = 'white_list';

    public function __construct()
    {
        $this->checkedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDocument(): ?Document
    {
        return $this->document;
    }

    public function setDocument(?Document $document): self
    {
        $this->document = $document;

        return $this;
    }

    public function getNip(): string
    {
        return $this->nip;
    }

    public function setNip(string $nip): self
    {
        $this->nip = $nip;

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

    public function getCheckedAt(): \DateTimeImmutable
    {
        return $this->checkedAt;
    }

    public function setCheckedAt(\DateTimeImmutable $checkedAt): self
    {
        $this->checkedAt = $checkedAt;

        return $this;
    }

    public function getRequestPayload(): array
    {
        return $this->requestPayload;
    }

    public function setRequestPayload(array $requestPayload): self
    {
        $this->requestPayload = $requestPayload;

        return $this;
    }

    public function getResponsePayload(): array
    {
        return $this->responsePayload;
    }

    public function setResponsePayload(array $responsePayload): self
    {
        $this->responsePayload = $responsePayload;

        return $this;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): self
    {
        $this->source = $source;

        return $this;
    }
}
