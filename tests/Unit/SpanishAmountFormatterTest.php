<?php

namespace Tests\Unit;

use App\Services\SpanishAmountFormatter;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class SpanishAmountFormatterTest extends TestCase
{
    #[TestWith([0.0, 'CERO 00/100'])]
    #[TestWith([1.0, 'UN 00/100'])]
    #[TestWith([100.0, 'CIEN 00/100'])]
    #[TestWith([300.0, 'TRESCIENTOS 00/100'])]
    #[TestWith([1250.75, 'MIL DOSCIENTOS CINCUENTA 75/100'])]
    #[TestWith([25400.05, 'VEINTICINCO MIL CUATROCIENTOS 05/100'])]
    public function test_it_formats_amounts_in_spanish_words(float $amount, string $expected): void
    {
        $formatter = new SpanishAmountFormatter;

        $this->assertSame($expected, $formatter->toWords($amount));
    }
}
