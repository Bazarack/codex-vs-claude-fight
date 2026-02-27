<?php

declare(strict_types=1);

namespace App\Service;

class NipValidator
{
    private const WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    /**
     * Strips all non-digit characters from a NIP string.
     */
    public static function format(string $nip): string
    {
        return preg_replace('/\D/', '', $nip);
    }

    /**
     * Validates a Polish NIP number using the official checksum algorithm.
     *
     * The NIP must consist of exactly 10 digits. The checksum is computed
     * by multiplying the first 9 digits by the weights [6,5,7,2,3,4,5,6,7],
     * summing the results, and verifying that the remainder modulo 11
     * equals the 10th digit. A remainder of 10 is treated as invalid.
     */
    public static function validate(string $nip): bool
    {
        $nip = self::format($nip);

        if (strlen($nip) !== 10) {
            return false;
        }

        if (!ctype_digit($nip)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $nip[$i] * self::WEIGHTS[$i];
        }

        $checkDigit = $sum % 11;

        // A remainder of 10 means the NIP is invalid.
        if ($checkDigit === 10) {
            return false;
        }

        return $checkDigit === (int) $nip[9];
    }
}
