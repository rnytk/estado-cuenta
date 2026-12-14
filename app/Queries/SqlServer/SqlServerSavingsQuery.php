<?php

namespace App\Queries\SqlServer;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SqlServerSavingsQuery
{
    /**
     * @return Collection<int, array{codigo_ahorro: string, estado_ahorro: string, tipo_cuenta: string}>
     */
    public function forAssociate(string $codigo): Collection
    {
        try {
            return collect(DB::connection('sqlsrv')->select(<<<'SQL'
                SELECT codAho AS CODIGO_AHORRO,
                estAho AS ESTADO_AHORRO,
                CASE RIGHT(RTRIM(codAho), 2)
                    WHEN '01' THEN 'APORTACION ORDINARIA'
                    WHEN '03' THEN 'APORTACION EXTRAORDINARIA'
                    WHEN '02' THEN 'APORTACION ORDINARIA INFANTIL'
                    WHEN '04' THEN 'AHORRO CORRIENTE'
                    WHEN '05' THEN 'CUENTA KATO-KIDS'
                    WHEN '07' THEN 'FONDO DE RETIRO'
                    WHEN '08' THEN 'CUENTA MUJER'
                    WHEN '10' THEN 'CUENTA JUVENIL'
                    WHEN '11' THEN 'AHORRO PROGRAMADO'
                    WHEN '99' THEN 'CUENTA RECEPTORA'
                    ELSE 'OTRO'
                END AS TIPO_CUENTA
                FROM ahoRegAho
                WHERE codCli = ?
                ORDER BY codAho ASC
            SQL, [$codigo]))
                ->map(fn (object $savings): array => [
                    'codigo_ahorro' => trim((string) $savings->CODIGO_AHORRO),
                    'estado_ahorro' => trim((string) $savings->ESTADO_AHORRO),
                    'tipo_cuenta' => trim((string) $savings->TIPO_CUENTA),
                ])
                ->values();
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los ahorros del asociado.');
        }
    }

    /**
     * @param  array{desde: ?string, hasta: ?string}  $range
     * @return array{cuenta: string, asociado: string, dpi: string, direccion: string, estado_ahorro: string, fecha_apertura: string, fecha_emision: string, fecha_desde: ?string, fecha_hasta: ?string, movimientos: Collection<int, array{fecha_movimiento: string, pago: string, comprobante: string, boleta_banco: string, referencia: string, monto: float, saldo: float}>, resumen: array{cantidad_movimientos: int, saldo_actual: float|int}}
     */
    public function statement(string $codigo, array $range): array
    {
        $account = $this->accountFor($codigo);
        $movements = $this->movementsFor($codigo, $range['desde'], $range['hasta']);

        return [
            'cuenta' => $account['cuenta'],
            'asociado' => $account['asociado'],
            'dpi' => $account['dpi'],
            'direccion' => $account['direccion'],
            'estado_ahorro' => $account['estado_ahorro'],
            'fecha_apertura' => $account['fecha_apertura'],
            'fecha_emision' => now()->format('d/m/Y H:i'),
            'fecha_desde' => $range['desde'],
            'fecha_hasta' => $range['hasta'],
            'movimientos' => $movements,
            'resumen' => [
                'cantidad_movimientos' => $movements->count(),
                'saldo_actual' => $movements->last()['saldo'] ?? 0,
            ],
        ];
    }

    /**
     * @return array{cuenta: string, codigo_asociado: string, asociado: string, dpi: string, direccion: string, estado_ahorro: string, fecha_apertura: string}
     */
    private function accountFor(string $codigo): array
    {
        try {
            $account = DB::connection('sqlsrv')->selectOne(<<<'SQL'
                SELECT TOP 1
                    T0.codAho AS CODIGO_AHORRO,
                    T0.codCli AS CODIGO_ASOCIADO,
                    T0.estAho AS ESTADO_AHORRO,
                    T0.fecApe AS FECHA_APERTURA,
                    LTRIM(RTRIM(CONCAT(T1.priNom, ' ', T1.segNom, ' ', T1.priApe, ' ', T1.segApe))) AS NOMBRE_ASOCIADO,
                    T1.numIde AS DPI,
                    T1.dirDom AS DIRECCION_DOMICILIO
                FROM ahoRegAho AS T0
                INNER JOIN cliRegCli AS T1 ON T0.codCli = T1.codCli
                WHERE T0.codAho = ?
            SQL, [$codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los datos de la cuenta de ahorro.');
        }

        if (! $account) {
            abort(404, 'No se encontró una cuenta de ahorro con el código indicado.');
        }

        return [
            'cuenta' => trim((string) $account->CODIGO_AHORRO),
            'codigo_asociado' => trim((string) $account->CODIGO_ASOCIADO),
            'asociado' => (string) $account->NOMBRE_ASOCIADO,
            'dpi' => (string) $account->DPI,
            'direccion' => (string) $account->DIRECCION_DOMICILIO,
            'estado_ahorro' => trim((string) $account->ESTADO_AHORRO),
            'fecha_apertura' => ! empty($account->FECHA_APERTURA)
                ? Carbon::parse($account->FECHA_APERTURA)->format('Y-m-d')
                : '',
        ];
    }

    /**
     * @return Collection<int, array{fecha_movimiento: string, pago: string, comprobante: string, boleta_banco: string, referencia: string, monto: float, saldo: float}>
     */
    private function movementsFor(string $codigo, ?string $desde, ?string $hasta): Collection
    {
        try {
            $query = <<<'SQL'
                WITH Movimientos AS (
                    SELECT
                        FECMOV AS FECHA_MOVIMIENTO,
                        FECMOD AS FECHA_ORDEN,
                        CASE
                            WHEN TIPPAG = 'T' THEN 'TR'
                            WHEN TIPPAG = 'E' THEN 'EFE'
                            WHEN TIPPAG = 'C' THEN 'CHQ'
                            WHEN TIPPAG = 'D' THEN 'BOL'
                            WHEN TIPPAG = 'NC' THEN 'NC'
                            ELSE ''
                        END AS PAGO,
                        NUMDOC AS COMPROBANTE,
                        CASE
                            WHEN T0.TIPPAG = 'D' THEN T0.NUMDOC
                            ELSE ''
                        END AS BOLETA_BANCO,
                        REFMOV AS REFERENCIA,
                        MONMOV AS MONTO,
                        SUM(CASE
                            WHEN TIPMOV = 'D' THEN MONMOV
                            WHEN TIPMOV = 'R' THEN -MONMOV
                            ELSE 0
                        END) OVER (
                            PARTITION BY CODAHO
                            ORDER BY FECMOD
                            ROWS UNBOUNDED PRECEDING
                        ) AS SALDO
                    FROM ahoKarAho AS T0
                    WHERE CODAHO = ?
                )
                SELECT
                    FECHA_MOVIMIENTO,
                    PAGO,
                    COMPROBANTE,
                    BOLETA_BANCO,
                    REFERENCIA,
                    MONTO,
                    SALDO
                FROM Movimientos
            SQL;
            $bindings = [$codigo];

            if ($desde && $hasta) {
                $query .= <<<'SQL'
                    WHERE FECHA_MOVIMIENTO >= CAST(? AS date)
                      AND FECHA_MOVIMIENTO < DATEADD(day, 1, CAST(? AS date))
                SQL;
                $bindings[] = $desde;
                $bindings[] = $hasta;
            }

            $query .= ' ORDER BY FECHA_ORDEN';
            $movements = DB::connection('sqlsrv')->select($query, $bindings);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los movimientos de ahorro.');
        }

        return collect($movements)
            ->map(function (object $movement): array {
                return [
                    'fecha_movimiento' => $movement->FECHA_MOVIMIENTO instanceof DateTimeInterface
                        ? $movement->FECHA_MOVIMIENTO->format('Y-m-d')
                        : (string) $movement->FECHA_MOVIMIENTO,
                    'pago' => (string) $movement->PAGO,
                    'comprobante' => (string) $movement->COMPROBANTE,
                    'boleta_banco' => (string) $movement->BOLETA_BANCO,
                    'referencia' => (string) $movement->REFERENCIA,
                    'monto' => (float) $movement->MONTO,
                    'saldo' => (float) $movement->SALDO,
                ];
            })
            ->values();
    }
}
