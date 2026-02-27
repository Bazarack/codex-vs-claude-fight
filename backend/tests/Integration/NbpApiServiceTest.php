<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Service\NbpApiService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class NbpApiServiceTest extends TestCase
{
    public function testGetExchangeRateSuccess(): void
    {
        $responseBody = json_encode([
            'table' => 'A',
            'currency' => 'euro',
            'code' => 'EUR',
            'rates' => [
                ['no' => '001/A/NBP/2024', 'effectiveDate' => '2024-01-02', 'mid' => 4.3456],
            ],
        ]);

        $mockClient = new MockHttpClient([
            new MockResponse($responseBody, ['http_code' => 200]),
        ]);

        $service = new NbpApiService($mockClient);
        $rate = $service->getExchangeRate('EUR', new \DateTimeImmutable('2024-01-02'));

        $this->assertSame('4.3456', $rate);
    }

    public function testGetExchangeRateNotFound(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse('404 NotFound', ['http_code' => 404]),
            new MockResponse('404 NotFound', ['http_code' => 404]),
            new MockResponse('404 NotFound', ['http_code' => 404]),
            new MockResponse('404 NotFound', ['http_code' => 404]),
            new MockResponse('404 NotFound', ['http_code' => 404]),
        ]);

        $service = new NbpApiService($mockClient);
        $rate = $service->getExchangeRate('EUR', new \DateTimeImmutable('2024-01-01'));

        $this->assertNull($rate);
    }

    public function testConvertToPlnWithPln(): void
    {
        $mockClient = new MockHttpClient();
        $service = new NbpApiService($mockClient);

        $result = $service->convertToPln('100.00', 'PLN', new \DateTimeImmutable('2024-01-02'));

        $this->assertSame('100.00', $result['amountPln']);
        $this->assertSame('1.0000', $result['exchangeRate']);
    }

    public function testConvertToPlnWithForeignCurrency(): void
    {
        $responseBody = json_encode([
            'table' => 'A',
            'currency' => 'euro',
            'code' => 'EUR',
            'rates' => [
                ['no' => '001/A/NBP/2024', 'effectiveDate' => '2024-01-02', 'mid' => 4.3456],
            ],
        ]);

        $mockClient = new MockHttpClient([
            new MockResponse($responseBody, ['http_code' => 200]),
        ]);

        $service = new NbpApiService($mockClient);
        $result = $service->convertToPln('100.00', 'EUR', new \DateTimeImmutable('2024-01-02'));

        $this->assertSame('434.56', $result['amountPln']);
        $this->assertSame('4.3456', $result['exchangeRate']);
    }
}
