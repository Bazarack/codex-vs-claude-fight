<?php

declare(strict_types=1);

namespace App\Service;

class NipValidatorService
{
    public function normalize(string $nip): string
    {
        return preg_replace('/\D+/', '', $nip) ?? '';
    }

    public function isValid(string $nip): bool
    {
        $normalized = $this->normalize($nip);

        if (strlen($normalized) !== 10) {
            return false;
        }

        $weights = [6, 5, 7, 2, 3, 4, 5, 6, 7];
        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $normalized[$i]) * $weights[$i];
        }

        $control = $sum % 11;

        return $control !== 10 && $control === (int) $normalized[9];
    }
}
