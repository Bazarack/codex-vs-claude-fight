<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class NbpApiClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
    ) {
    }

    public function getRateForDate(string $currency, \DateTimeImmutable $date): float
    {
        $currency = strtoupper($currency);
        if ($currency === 'PLN') {
            return 1.0;
        }

        $url = sprintf('%s/exchangerates/rates/A/%s/%s?format=json', rtrim($this->baseUrl, '/'), strtolower($currency), $date->format('Y-m-d'));

        try {
            $response = $this->httpClient->request('GET', $url, ['timeout' => 10]);
            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException('NBP response status: ' . $response->getStatusCode());
            }
            $data = $response->toArray();
            $mid = $data['rates'][0]['mid'] ?? null;
            if ($mid === null) {
                throw new \RuntimeException('NBP rate not found');
            }

            return (float) $mid;
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('NBP API timeout/error: ' . $e->getMessage(), 0, $e);
        } catch (\Throwable $e) {
            throw new \RuntimeException('NBP API error: ' . $e->getMessage(), 0, $e);
        }
    }
}
