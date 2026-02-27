<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Service\VatWhiteListClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class VatWhiteListClientTest extends TestCase
{
    public function testParsesStatusFromApi(): void
    {
        $payload = [
            'result' => [
                'subject' => [
                    'name' => 'Firma Test',
                    'regon' => '123456789',
                    'statusVat' => 'Czynny',
                ],
            ],
        ];

        $client = new MockHttpClient([
            new MockResponse(json_encode($payload, JSON_THROW_ON_ERROR), ['http_code' => 200]),
        ]);

        $service = new VatWhiteListClient($client, 'https://wl-api.mf.gov.pl/api');
        $result = $service->checkNip('5250001009', new \DateTimeImmutable('2026-02-25'));

        self::assertSame('Czynny', $result['status']);
        self::assertTrue($result['isActive']);
    }
}
