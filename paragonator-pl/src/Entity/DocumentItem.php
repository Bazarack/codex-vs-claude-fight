<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DocumentItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DocumentItemRepository::class)]
#[ORM\Table(name: 'document_item')]
class DocumentItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Document::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Document $document;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $quantity = '1.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $unitPriceNet = '0.00';

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $vatRate = '23.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $lineNet = '0.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $lineVat = '0.00';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $lineGross = '0.00';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDocument(): Document
    {
        return $this->document;
    }

    public function setDocument(Document $document): self
    {
        $this->document = $document;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): self
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnitPriceNet(): string
    {
        return $this->unitPriceNet;
    }

    public function setUnitPriceNet(string $unitPriceNet): self
    {
        $this->unitPriceNet = $unitPriceNet;

        return $this;
    }

    public function getVatRate(): string
    {
        return $this->vatRate;
    }

    public function setVatRate(string $vatRate): self
    {
        $this->vatRate = $vatRate;

        return $this;
    }

    public function getLineNet(): string
    {
        return $this->lineNet;
    }

    public function setLineNet(string $lineNet): self
    {
        $this->lineNet = $lineNet;

        return $this;
    }

    public function getLineVat(): string
    {
        return $this->lineVat;
    }

    public function setLineVat(string $lineVat): self
    {
        $this->lineVat = $lineVat;

        return $this;
    }

    public function getLineGross(): string
    {
        return $this->lineGross;
    }

    public function setLineGross(string $lineGross): self
    {
        $this->lineGross = $lineGross;

        return $this;
    }
}
