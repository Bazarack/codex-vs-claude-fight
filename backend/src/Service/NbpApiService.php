<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

class NbpApiService
{
    private const BASE_URL = 'https://api.nbp.pl/api/exchangerates/rates/a';
    private const MAX_RETRY_DAYS = 5;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Fetches the mid exchange rate for a given currency and date from the NBP API.
     *
     * If the requested date falls on a weekend or holiday (HTTP 404),
     * the method retries with previous days, up to MAX_RETRY_DAYS attempts.
     *
     * @return string|null The mid exchange rate as a string, or null on failure.
     */
    public function getExchangeRate(string $currency, \DateTimeImmutable $date): ?string
    {
        $currency = strtolower($currency);

        for ($attempt = 0; $attempt < self::MAX_RETRY_DAYS; $attempt++) {
            $currentDate = $date->modify(sprintf('-%d days', $attempt));
            $dateString = $currentDate->format('Y-m-d');
            $url = sprintf('%s/%s/%s/?format=json', self::BASE_URL, $currency, $dateString);

            try {
                $response = $this->httpClient->request('GET', $url, [
                    'timeout' => 10,
                ]);

                $statusCode = $response->getStatusCode();

                if ($statusCode === 200) {
                    $data = $response->toArray();

                    if (isset($data['rates'][0]['mid'])) {
                        return (string) $data['rates'][0]['mid'];
                    }

                    $this->logger?->warning('NBP API returned 200 but no mid rate found.', [
                        'currency' => $currency,
                        'date' => $dateString,
                        'response' => $data,
                    ]);

                    return null;
                }

                if ($statusCode === 404) {
                    $this->logger?->info('NBP API returned 404 for date, trying previous day.', [
                        'currency' => $currency,
                        'date' => $dateString,
                        'attempt' => $attempt + 1,
                    ]);
                    continue;
                }

                $this->logger?->error('NBP API returned unexpected status code.', [
                    'currency' => $currency,
                    'date' => $dateString,
                    'statusCode' => $statusCode,
                ]);

                return null;
            } catch (ExceptionInterface $e) {
                $this->logger?->error('NBP API request failed.', [
                    'currency' => $currency,
                    'date' => $dateString,
                    'error' => $e->getMessage(),
                ]);

                return null;
            }
        }

        $this->logger?->warning('NBP API: exhausted all retry attempts for exchange rate.', [
            'currency' => $currency,
            'originalDate' => $date->format('Y-m-d'),
            'maxRetries' => self::MAX_RETRY_DAYS,
        ]);

        return null;
    }

    /**
     * Converts a given amount in a foreign currency to PLN.
     *
     * If the currency is already PLN, returns the amount as-is with rate "1.0000".
     *
     * @return array{amountPln: string, exchangeRate: string}
     *
     * @throws \RuntimeException If the exchange rate cannot be fetched.
     */
    public function convertToPln(string $amount, string $currency, \DateTimeImmutable $date): array
    {
        $currency = strtoupper($currency);

        if ($currency === 'PLN') {
            return [
                'amountPln' => $amount,
                'exchangeRate' => '1.0000',
            ];
        }

        $rate = $this->getExchangeRate($currency, $date);

        if ($rate === null) {
            throw new \RuntimeException(sprintf(
                'Could not fetch exchange rate for %s on %s.',
                $currency,
                $date->format('Y-m-d'),
            ));
        }

        $amountPln = bcmul($amount, $rate, 2);

        return [
            'amountPln' => $amountPln,
            'exchangeRate' => $rate,
        ];
    }
}
