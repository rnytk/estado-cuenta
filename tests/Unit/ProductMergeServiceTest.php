<?php

namespace Tests\Unit;

use App\Services\ProductMergeService;
use PHPUnit\Framework\TestCase;

class ProductMergeServiceTest extends TestCase
{
    public function test_it_merges_credits_prioritizing_oracle_and_deduplicating_leading_zeros(): void
    {
        $service = new ProductMergeService;

        $oracleCredits = collect([
            [
                'codigo_credito' => '10003694',
                'estado_credito' => 'V',
                'fecha_credito' => '2026-06-11',
                'monto_solicitado' => 71000.0,
            ],
        ]);

        $sqlServerCredits = collect([
            [
                'codigo_credito' => '010003694',
                'estado_credito' => 'V',
            ],
            [
                'codigo_credito' => '010003093',
                'estado_credito' => 'C',
            ],
        ]);

        $merged = $service->mergeCredits($oracleCredits, $sqlServerCredits);

        $this->assertCount(2, $merged);
        $this->assertSame('10003694', $merged[0]['codigo_credito']);
        $this->assertSame('oracle', $merged[0]['origen']);
        $this->assertSame(71000.0, $merged[0]['monto_solicitado']);
        $this->assertSame('010003093', $merged[1]['codigo_credito']);
        $this->assertSame('C', $merged[1]['estado_credito']);
        $this->assertSame('sqlsrv', $merged[1]['origen']);
    }

    public function test_it_merges_savings_prioritizing_oracle_and_keeping_cancelled_sql_server_accounts(): void
    {
        $service = new ProductMergeService;

        $oracleAccounts = collect([
            [
                'numero_cuenta' => '100125704',
                'estado_ahorro' => 'A',
                'descripcion' => 'AHORRO CORRIENTE',
                'fecha_apertura' => '2026-02-26',
            ],
        ]);

        $sqlServerAccounts = collect([
            [
                'codigo_ahorro' => '0100125704',
                'estado_ahorro' => 'A',
                'tipo_cuenta' => 'AHORRO CORRIENTE',
            ],
            [
                'codigo_ahorro' => '0100038099',
                'estado_ahorro' => 'C',
                'tipo_cuenta' => 'CUENTA RECEPTORA',
            ],
        ]);

        $merged = $service->mergeSavingsAccounts($oracleAccounts, $sqlServerAccounts);

        $this->assertCount(2, $merged);
        $this->assertSame('100125704', $merged[0]['codigo_ahorro']);
        $this->assertSame('oracle', $merged[0]['origen']);
        $this->assertSame('0100038099', $merged[1]['codigo_ahorro']);
        $this->assertSame('C', $merged[1]['estado_ahorro']);
        $this->assertSame('sqlsrv', $merged[1]['origen']);
    }
}
