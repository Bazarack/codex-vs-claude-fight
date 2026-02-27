<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Service\VatWhiteListService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class VatWhiteListServiceTest extends TestCase
{
    public function testVerifyNipActive(): void
    {
        $responseBody = json_encode([
            'result' => [
                'subject' => [
                    'name' => 'Test Sp. z o.o.',
                    'nip' => '5261040828',
                    'statusVat' => 'Czynny',
                    'regon' => '012345678',
                    'residenceAddress' => 'ul. Testowa 1, 00-001 Warszawa',
                    'accountNumbers' => ['PL12345678901234567890123456'],
                ],
                'requestId' => 'abc-123',
            ],
        ]);

        $mockClient = new MockHttpClient([
            new MockResponse($responseBody, ['http_code' => 200]),
        ]);

        $service = new VatWhiteListService($mockClient);
        $result = $service->verifyNip('5261040828', new \DateTimeImmutable('2024-01-15'));

        $this->assertSame('active', $result['status']);
        $this->assertArrayHasKey('response', $result);
        $this->assertSame('5261040828', $result['response']['result']['subject']['nip']);
    }

    public function testVerifyNipNotFound(): void
    {
        $responseBody = json_encode([
            'result' => [
                'subject' => null,
                'requestId' => 'abc-456',
            ],
        ]);

        $mockClient = new MockHttpClient([
            new MockResponse($responseBody, ['http_code' => 200]),
        ]);

        $service = new VatWhiteListService($mockClient);
        $result = $service->verifyNip('0000000000', new \DateTimeImmutable('2024-01-15'));

        $this->assertSame('not_found', $result['status']);
    }

    public function testVerifyNipApiError(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse('Internal Server Error', ['http_code' => 500]),
        ]);

        $service = new VatWhiteListService($mockClient);
        $result = $service->verifyNip('5261040828', new \DateTimeImmutable('2024-01-15'));

        $this->assertSame('error', $result['status']);
    }
}
