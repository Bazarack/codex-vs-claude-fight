<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class VatWhiteListClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
    ) {
    }

    public function checkNip(string $nip, \DateTimeImmutable $date): array
    {
        $url = sprintf('%s/search/nip/%s?date=%s', rtrim($this->baseUrl, '/'), $nip, $date->format('Y-m-d'));

        try {
            $response = $this->httpClient->request('GET', $url, ['timeout' => 10]);
            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException('VAT API response status: ' . $response->getStatusCode());
            }

            $data = $response->toArray();
            $subject = $data['result']['subject'] ?? null;
            if (!$subject) {
                return [
                    'status' => 'not_found',
                    'isActive' => false,
                    'raw' => $data,
                ];
            }

            $statusVat = (string) ($subject['statusVat'] ?? 'unknown');
            $isActive = str_contains(strtolower($statusVat), 'czynny');

            return [
                'status' => $statusVat,
                'isActive' => $isActive,
                'name' => $subject['name'] ?? null,
                'regon' => $subject['regon'] ?? null,
                'raw' => $data,
            ];
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('VAT API timeout/error: ' . $e->getMessage(), 0, $e);
        } catch (\Throwable $e) {
            throw new \RuntimeException('VAT API error: ' . $e->getMessage(), 0, $e);
        }
    }
}
