<?php

declare(strict_types=1);

namespace App\Message;

final class GenerateMonthlyReportMessage
{
    public function __construct(
        private readonly string $userId,
        private readonly int $year,
        private readonly int $month,
    ) {
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function getMonth(): int
    {
        return $this->month;
    }
}
