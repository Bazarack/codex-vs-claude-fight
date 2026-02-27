<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Service\NbpApiClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class NbpApiClientTest extends TestCase
{
    public function testReturnsRateFromApiResponse(): void
    {
        $client = new MockHttpClient([
            new MockResponse(json_encode([
                'rates' => [
                    ['mid' => 4.0123],
                ],
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]),
        ]);

        $service = new NbpApiClient($client, 'https://api.nbp.pl/api');
        $rate = $service->getRateForDate('EUR', new \DateTimeImmutable('2026-02-25'));

        self::assertSame(4.0123, $rate);
    }

    public function testPlnAlwaysReturnsOne(): void
    {
        $service = new NbpApiClient(new MockHttpClient(), 'https://api.nbp.pl/api');

        self::assertSame(1.0, $service->getRateForDate('PLN', new \DateTimeImmutable('2026-02-25')));
    }
}
