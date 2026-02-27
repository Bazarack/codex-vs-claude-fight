<?php

declare(strict_types=1);

namespace App\Service;

class DocumentCalculationService
{
    /** @param array<int, array<string, mixed>> $items */
    public function calculateFromItems(array $items): array
    {
        $net = 0.0;
        $vat = 0.0;
        $gross = 0.0;
        $calculatedItems = [];

        foreach ($items as $item) {
            $quantity = (float) ($item['quantity'] ?? 1);
            $unitPriceNet = (float) ($item['unitPriceNet'] ?? 0);
            $vatRate = (float) ($item['vatRate'] ?? 23);

            $lineNet = round($quantity * $unitPriceNet, 2);
            $lineVat = round($lineNet * ($vatRate / 100), 2);
            $lineGross = round($lineNet + $lineVat, 2);

            $net += $lineNet;
            $vat += $lineVat;
            $gross += $lineGross;

            $calculatedItems[] = [
                'name' => (string) ($item['name'] ?? ''),
                'quantity' => number_format($quantity, 2, '.', ''),
                'unitPriceNet' => number_format($unitPriceNet, 2, '.', ''),
                'vatRate' => number_format($vatRate, 2, '.', ''),
                'lineNet' => number_format($lineNet, 2, '.', ''),
                'lineVat' => number_format($lineVat, 2, '.', ''),
                'lineGross' => number_format($lineGross, 2, '.', ''),
            ];
        }

        return [
            'net' => number_format($net, 2, '.', ''),
            'vat' => number_format($vat, 2, '.', ''),
            'gross' => number_format($gross, 2, '.', ''),
            'items' => $calculatedItems,
        ];
    }

    public function convertAmount(string $amount, float $rate): string
    {
        return number_format(((float) $amount) * $rate, 2, '.', '');
    }
}
