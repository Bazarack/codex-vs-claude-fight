<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\NipValidator;
use PHPUnit\Framework\TestCase;

class NipValidatorTest extends TestCase
{
    public function testValidNip(): void
    {
        // Known valid NIPs (test data)
        $this->assertTrue(NipValidator::validate('5261040828')); // Urząd Skarbowy
        $this->assertTrue(NipValidator::validate('7740001454')); // Test NIP
    }

    public function testInvalidNipChecksum(): void
    {
        $this->assertFalse(NipValidator::validate('1234567890'));
        $this->assertFalse(NipValidator::validate('5261040829'));
    }

    public function testInvalidNipLength(): void
    {
        $this->assertFalse(NipValidator::validate('123'));
        $this->assertFalse(NipValidator::validate('12345678901'));
        $this->assertFalse(NipValidator::validate(''));
    }

    public function testNipWithDashes(): void
    {
        // After stripping non-digits, should work
        $formatted = NipValidator::format('526-104-08-28');
        $this->assertSame('5261040828', $formatted);
        $this->assertTrue(NipValidator::validate($formatted));
    }

    public function testNipWithSpaces(): void
    {
        $formatted = NipValidator::format('526 104 08 28');
        $this->assertSame('5261040828', $formatted);
    }

    public function testFormatStripsNonDigits(): void
    {
        $this->assertSame('5261040828', NipValidator::format('NIP: 526-104-08-28'));
    }
}
