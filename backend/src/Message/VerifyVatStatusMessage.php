<?php

declare(strict_types=1);

namespace App\Message;

final class VerifyVatStatusMessage
{
    public function __construct(
        private readonly string $contractorId,
    ) {
    }

    public function getContractorId(): string
    {
        return $this->contractorId;
    }
}
