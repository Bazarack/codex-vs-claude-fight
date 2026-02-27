<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\NipValidatorService;
use PHPUnit\Framework\TestCase;

class NipValidatorServiceTest extends TestCase
{
    public function testValidNip(): void
    {
        $validator = new NipValidatorService();

        self::assertTrue($validator->isValid('5250001009'));
        self::assertTrue($validator->isValid('525-000-10-09'));
    }

    public function testInvalidNip(): void
    {
        $validator = new NipValidatorService();

        self::assertFalse($validator->isValid('1234567890'));
        self::assertFalse($validator->isValid('5250001001'));
    }
}
