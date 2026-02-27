<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

class VatWhiteListService
{
    private const BASE_URL = 'https://wl-api.mf.gov.pl/api/search/nip';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Verifies a NIP against the Ministry of Finance VAT White List API.
     *
     * @return array{status: string, response: array}
     *   - status: 'active', 'inactive', 'not_found', or 'error'
     *   - response: the raw API response data (or error details)
     */
    public function verifyNip(string $nip, \DateTimeImmutable $date): array
    {
        $nip = NipValidator::format($nip);
        $dateString = $date->format('Y-m-d');
        $url = sprintf('%s/%s?date=%s', self::BASE_URL, $nip, $dateString);

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 15,
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                $this->logger?->error('VAT White List API returned unexpected status code.', [
                    'nip' => $nip,
                    'date' => $dateString,
                    'statusCode' => $statusCode,
                ]);

                return [
                    'status' => 'error',
                    'response' => [
                        'message' => sprintf('HTTP %d returned by the API.', $statusCode),
                    ],
                ];
            }

            $data = $response->toArray();
            $subject = $data['result']['subject'] ?? null;

            if ($subject === null) {
                return [
                    'status' => 'not_found',
                    'response' => $data,
                ];
            }

            $vatStatus = $subject['statusVat'] ?? null;

            if ($vatStatus === 'Czynny') {
                return [
                    'status' => 'active',
                    'response' => $data,
                ];
            }

            return [
                'status' => 'inactive',
                'response' => $data,
            ];
        } catch (ExceptionInterface $e) {
            $this->logger?->error('VAT White List API request failed.', [
                'nip' => $nip,
                'date' => $dateString,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'response' => [
                    'message' => $e->getMessage(),
                ],
            ];
        }
    }
}
