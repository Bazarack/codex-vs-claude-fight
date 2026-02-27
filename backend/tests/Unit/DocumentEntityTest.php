<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Document;
use App\Entity\DocumentItem;
use PHPUnit\Framework\TestCase;

class DocumentEntityTest extends TestCase
{
    public function testRecalculateFromItems(): void
    {
        $document = new Document();

        $item1 = new DocumentItem();
        $item1->setName('Produkt A');
        $item1->setQuantity('2.000');
        $item1->setUnitPrice('100.00');
        $item1->setVatRate('23.00');
        $document->addItem($item1);

        $item2 = new DocumentItem();
        $item2->setName('Usługa B');
        $item2->setQuantity('1.000');
        $item2->setUnitPrice('50.00');
        $item2->setVatRate('8.00');
        $document->addItem($item2);

        $document->recalculateFromItems();

        // Item1: net=200, vat=46, gross=246
        // Item2: net=50, vat=4, gross=54
        // Total: net=250, vat=50, gross=300
        $this->assertSame('250.00', $document->getAmountNet());
        $this->assertSame('50.00', $document->getAmountVat());
        $this->assertSame('300.00', $document->getAmountGross());
    }

    public function testDocumentItemCalculations(): void
    {
        $item = new DocumentItem();
        $item->setQuantity('3.000');
        $item->setUnitPrice('10.00');
        $item->setVatRate('23.00');

        $this->assertSame('30.00', $item->getNetAmount());
        $this->assertSame('6.90', $item->getVatAmount());
        $this->assertSame('36.90', $item->getGrossAmount());
    }

    public function testDefaultStatus(): void
    {
        $document = new Document();
        $this->assertSame(Document::STATUS_DRAFT, $document->getStatus());
    }

    public function testDefaultCurrency(): void
    {
        $document = new Document();
        $this->assertSame('PLN', $document->getCurrency());
    }

    public function testCurrencyUppercase(): void
    {
        $document = new Document();
        $document->setCurrency('eur');
        $this->assertSame('EUR', $document->getCurrency());
    }

    public function testAddAndRemoveItems(): void
    {
        $document = new Document();
        $item = new DocumentItem();
        $item->setName('Test');

        $document->addItem($item);
        $this->assertCount(1, $document->getItems());
        $this->assertSame($document, $item->getDocument());

        $document->removeItem($item);
        $this->assertCount(0, $document->getItems());
    }
}
