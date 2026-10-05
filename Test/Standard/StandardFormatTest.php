<?php

namespace Test\Standard;

use Test\TestCase;
use Standard\Standard_Format;

class StandardFormatTest extends TestCase
{
    public function testFormatPhoneNumber(): void
    {
        $formatted = Standard_Format::formatPhoneNumber('0612345678');
        $this->assertEquals('06 12 34 56 78', $formatted);
    }

    public function testFormatPostalCode(): void
    {
        $formatted = Standard_Format::formatPostalCode('75001');
        $this->assertEquals('75001', $formatted);

        $padded = Standard_Format::formatPostalCode('123');
        $this->assertEquals('00123', $padded);
    }

    public function testFormatDateFr(): void
    {
        $formatted = Standard_Format::formatDateFr('2026-10-05 14:30:00');
        $this->assertEquals('05/10/2026 14:30', $formatted);
    }
}
