<?php

declare(strict_types=1);

namespace App\Service;

class CompanyLookupService
{
    public function __construct(private readonly VatWhiteListClient $whiteListClient)
    {
    }

    public function lookupByNip(string $nip): array
    {
        $data = $this->whiteListClient->checkNip($nip, new \DateTimeImmutable());

        return [
            'nip' => $nip,
            'name' => $data['name'] ?? null,
            'regon' => $data['regon'] ?? null,
            'address' => $data['raw']['result']['subject']['workingAddress'] ?? null,
            'vatStatus' => $data['status'] ?? null,
            'source' => 'MF White List (fallback for CEIDG/GUS in MVP)',
        ];
    }
}
