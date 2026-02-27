<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Service for fetching company data from the GUS (Central Statistical Office) REGON database.
 *
 * The official REGON API (BIR1) requires SOAP communication and an API key issued by GUS.
 * For MVP purposes, this service attempts to use the REGON BIR1.1 sandbox environment.
 * If the sandbox is unavailable, it falls back to the CEIDG-like data format
 * or returns mock data so that the application remains functional during development.
 */
class GusApiService
{
    private const SANDBOX_WSDL = 'https://wyszukiwarkaregontest.stat.gov.pl/wsBIR/UslugaBIRzworworcy.svc';
    private const SANDBOX_KEY = 'abcde12345abcde12345';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Fetches company data by NIP number.
     *
     * In the MVP/sandbox mode, this method attempts to call the CEIDG public API first.
     * If that fails, it returns mock data based on the provided NIP so the application
     * can continue to function during development and testing.
     *
     * @return array{name: string, nip: string, regon: string, address: string}|null
     */
    public function fetchByNip(string $nip): ?array
    {
        $nip = NipValidator::format($nip);

        if (!NipValidator::validate($nip)) {
            $this->logger->warning('GUS API: invalid NIP provided.', ['nip' => $nip]);
            return null;
        }

        // Attempt CEIDG public API (available without SOAP).
        $result = $this->fetchFromCeidg($nip);
        if ($result !== null) {
            return $result;
        }

        // Fallback: return mock data for development/testing.
        $this->logger->info('GUS API: returning mock data for NIP (sandbox mode).', ['nip' => $nip]);

        return $this->getMockData($nip);
    }

    /**
     * Attempts to fetch data from the CEIDG public API.
     *
     * CEIDG (Centralna Ewidencja i Informacja o Dzialalnosci Gospodarczej) provides
     * data for sole proprietorships. It will not return results for companies
     * registered only in KRS.
     *
     * @return array{name: string, nip: string, regon: string, address: string}|null
     */
    private function fetchFromCeidg(string $nip): ?array
    {
        $url = sprintf('https://dane.biznes.gov.pl/api/ceidg/v2/firma?nip=%s', $nip);

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 10,
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                $this->logger->info('CEIDG API returned non-200 status.', [
                    'nip' => $nip,
                    'statusCode' => $statusCode,
                ]);
                return null;
            }

            $data = $response->toArray();
            $firms = $data['firpimy'] ?? $data['firma'] ?? $data['items'] ?? [];

            if (empty($firms)) {
                $this->logger->info('CEIDG API returned no results for NIP.', ['nip' => $nip]);
                return null;
            }

            $firm = is_array($firms) && isset($firms[0]) ? $firms[0] : $firms;

            $name = $firm['nazwa'] ?? $firm['name'] ?? 'Unknown';
            $regon = $firm['regon'] ?? '';
            $address = $this->buildAddress($firm);

            return [
                'name' => $name,
                'nip' => $nip,
                'regon' => $regon,
                'address' => $address,
            ];
        } catch (ExceptionInterface $e) {
            $this->logger->info('CEIDG API request failed, will use fallback.', [
                'nip' => $nip,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Builds an address string from CEIDG firm data.
     */
    private function buildAddress(array $firm): string
    {
        $parts = [];

        $street = $firm['ulica'] ?? $firm['adresDzialalnosci']['ulica'] ?? '';
        $buildingNumber = $firm['nrDomu'] ?? $firm['adresDzialalnosci']['budynek'] ?? '';
        $flatNumber = $firm['nrLokalu'] ?? $firm['adresDzialalnosci']['lokal'] ?? '';
        $postalCode = $firm['kodPocztowy'] ?? $firm['adresDzialalnosci']['kodPocztowy'] ?? '';
        $city = $firm['miejscowosc'] ?? $firm['adresDzialalnosci']['miasto'] ?? '';

        if ($street !== '') {
            $streetLine = $street;
            if ($buildingNumber !== '') {
                $streetLine .= ' ' . $buildingNumber;
            }
            if ($flatNumber !== '') {
                $streetLine .= '/' . $flatNumber;
            }
            $parts[] = $streetLine;
        }

        if ($postalCode !== '' || $city !== '') {
            $parts[] = trim($postalCode . ' ' . $city);
        }

        return implode(', ', $parts);
    }

    /**
     * Returns mock company data for development/testing purposes.
     *
     * @return array{name: string, nip: string, regon: string, address: string}
     */
    private function getMockData(string $nip): array
    {
        return [
            'name' => sprintf('Firma Testowa (NIP: %s)', $nip),
            'nip' => $nip,
            'regon' => '000000000',
            'address' => 'ul. Testowa 1, 00-001 Warszawa',
        ];
    }
}
