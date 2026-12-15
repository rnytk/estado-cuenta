<?php

namespace App\Services;

class SpanishAmountFormatter
{
    private const array UNITS = [
        0 => '',
        1 => 'UN',
        2 => 'DOS',
        3 => 'TRES',
        4 => 'CUATRO',
        5 => 'CINCO',
        6 => 'SEIS',
        7 => 'SIETE',
        8 => 'OCHO',
        9 => 'NUEVE',
        10 => 'DIEZ',
        11 => 'ONCE',
        12 => 'DOCE',
        13 => 'TRECE',
        14 => 'CATORCE',
        15 => 'QUINCE',
        16 => 'DIECISEIS',
        17 => 'DIECISIETE',
        18 => 'DIECIOCHO',
        19 => 'DIECINUEVE',
        20 => 'VEINTE',
        21 => 'VEINTIUN',
        22 => 'VEINTIDOS',
        23 => 'VEINTITRES',
        24 => 'VEINTICUATRO',
        25 => 'VEINTICINCO',
        26 => 'VEINTISEIS',
        27 => 'VEINTISIETE',
        28 => 'VEINTIOCHO',
        29 => 'VEINTINUEVE',
    ];

    private const array TENS = [
        3 => 'TREINTA',
        4 => 'CUARENTA',
        5 => 'CINCUENTA',
        6 => 'SESENTA',
        7 => 'SETENTA',
        8 => 'OCHENTA',
        9 => 'NOVENTA',
    ];

    private const array HUNDREDS = [
        1 => 'CIENTO',
        2 => 'DOSCIENTOS',
        3 => 'TRESCIENTOS',
        4 => 'CUATROCIENTOS',
        5 => 'QUINIENTOS',
        6 => 'SEISCIENTOS',
        7 => 'SETECIENTOS',
        8 => 'OCHOCIENTOS',
        9 => 'NOVECIENTOS',
    ];

    public function toWords(float $amount): string
    {
        $totalCents = (int) round(abs($amount) * 100);
        $integerPart = intdiv($totalCents, 100);
        $cents = str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);

        $words = $integerPart === 0 ? 'CERO' : $this->convertInteger($integerPart);

        return "{$words} {$cents}/100";
    }

    private function convertInteger(int $number): string
    {
        if ($number < 30) {
            return self::UNITS[$number];
        }

        if ($number < 100) {
            $ten = intdiv($number, 10);
            $unit = $number % 10;

            return $unit === 0 ? self::TENS[$ten] : self::TENS[$ten].' Y '.self::UNITS[$unit];
        }

        if ($number === 100) {
            return 'CIEN';
        }

        if ($number < 1000) {
            $hundred = intdiv($number, 100);
            $remainder = $number % 100;

            return $remainder === 0
                ? self::HUNDREDS[$hundred]
                : self::HUNDREDS[$hundred].' '.$this->convertInteger($remainder);
        }

        if ($number < 1000000) {
            $thousands = intdiv($number, 1000);
            $remainder = $number % 1000;
            $prefix = $thousands === 1 ? 'MIL' : $this->convertInteger($thousands).' MIL';

            return $remainder === 0 ? $prefix : $prefix.' '.$this->convertInteger($remainder);
        }

        $millions = intdiv($number, 1000000);
        $remainder = $number % 1000000;
        $prefix = $millions === 1 ? 'UN MILLON' : $this->convertInteger($millions).' MILLONES';

        return $remainder === 0 ? $prefix : $prefix.' '.$this->convertInteger($remainder);
    }
}
