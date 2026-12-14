<?php

namespace App\Services;

use Illuminate\Support\Collection;

class ProductMergeService
{
    /**
     * @param  Collection<int, array{codigo_credito: string, estado_credito: string, fecha_credito: string, monto_solicitado: float}>  $oracleCredits
     * @param  Collection<int, array{codigo_credito: string, estado_credito: string}>  $sqlServerCredits
     * @return Collection<int, array{codigo_credito: string, estado_credito: string, origen: string, fecha_credito: string, monto_solicitado: ?float}>
     */
    public function mergeCredits(Collection $oracleCredits, Collection $sqlServerCredits): Collection
    {
        $oracleKeys = $oracleCredits
            ->map(fn (array $credit): string => $this->normalizeCode($credit['codigo_credito']))
            ->flip();

        $mergedOracle = $oracleCredits->map(fn (array $credit): array => [
            'codigo_credito' => $credit['codigo_credito'],
            'estado_credito' => $credit['estado_credito'],
            'origen' => 'oracle',
            'fecha_credito' => $credit['fecha_credito'],
            'monto_solicitado' => $credit['monto_solicitado'],
        ]);

        $sqlServerOnly = $sqlServerCredits
            ->reject(fn (array $credit): bool => $oracleKeys->has($this->normalizeCode($credit['codigo_credito'])))
            ->map(fn (array $credit): array => [
                'codigo_credito' => $credit['codigo_credito'],
                'estado_credito' => $credit['estado_credito'],
                'origen' => 'sqlsrv',
                'fecha_credito' => '',
                'monto_solicitado' => null,
            ]);

        return $mergedOracle->concat($sqlServerOnly)->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $oracleAccounts
     * @param  Collection<int, array{codigo_ahorro: string, estado_ahorro: string, tipo_cuenta: string}>  $sqlServerAccounts
     * @return Collection<int, array{codigo_ahorro: string, estado_ahorro: string, tipo_cuenta: string, origen: string, fecha_apertura: string}>
     */
    public function mergeSavingsAccounts(Collection $oracleAccounts, Collection $sqlServerAccounts): Collection
    {
        $oracleKeys = $oracleAccounts
            ->map(fn (array $account): string => $this->normalizeCode((string) $account['numero_cuenta']))
            ->flip();

        $mergedOracle = $oracleAccounts->map(fn (array $account): array => [
            'codigo_ahorro' => (string) $account['numero_cuenta'],
            'estado_ahorro' => (string) ($account['estado_ahorro'] ?? 'A'),
            'tipo_cuenta' => (string) $account['descripcion'],
            'origen' => 'oracle',
            'fecha_apertura' => (string) ($account['fecha_apertura'] ?? ''),
        ]);

        $sqlServerOnly = $sqlServerAccounts
            ->reject(fn (array $account): bool => $oracleKeys->has($this->normalizeCode($account['codigo_ahorro'])))
            ->map(fn (array $account): array => [
                'codigo_ahorro' => $account['codigo_ahorro'],
                'estado_ahorro' => $account['estado_ahorro'],
                'tipo_cuenta' => $account['tipo_cuenta'],
                'origen' => 'sqlsrv',
                'fecha_apertura' => '',
            ]);

        return $mergedOracle->concat($sqlServerOnly)->values();
    }

    private function normalizeCode(string $code): string
    {
        return ltrim(trim($code), '0') ?: '0';
    }
}
