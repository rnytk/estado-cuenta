<?php

namespace App\Queries\Oracle;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OracleSavingsQuery
{
    /**
     * @return array{cuentas: Collection<int, array{numero: int, codigo_asociado: string, nombre_socio: string, descripcion: string, estado_ahorro: string, fecha_apertura: string, numero_cuenta: string}>, error: ?string}
     */
    public function forAssociate(string $codigo): array
    {
        try {
            $rows = DB::connection('oracle')->select(<<<'SQL'
                SELECT
                    ROW_NUMBER() OVER (ORDER BY T5.DESCRIPCION) AS N0,
                    T0.CODIGO_SOCIO AS CODIGO_ASOCIADO,
                    (CASE
                        WHEN T2.CODIGO_TIPO_PERSONA = 2 THEN T4.RAZON_SOCIAL
                        ELSE T3.NOMBRES || ' ' || T3.APELLIDO_PATERNO || ' ' || T3.APELLIDO_MATERNO
                    END) AS NOMBRE_SOCIO,
                    T5.DESCRIPCION,
                    T0.CODIGO_ESTADO AS ESTADO_CUENTA,
                    T0.CUEN_FECHA_APERTURA AS FECHA_APERTURA,
                    T0.CUEN_NUMERO_CUENTA
                FROM CAPTA_CUENTAS_SOCIOS T0
                LEFT JOIN SIFV_SUCURSALES T1 ON T0.CODIGO_SUCURSAL = T1.CODIGO_SUCURSAL
                LEFT JOIN PERS_PERSONAS T2 ON T2.CODIGO_PERSONA = T0.CODIGO_SOCIO
                LEFT JOIN PERS_PERSONAS_NATURALES T3 ON T3.CODIGO_PERSONA = T2.CODIGO_PERSONA
                LEFT JOIN PERS_PERSONAS_NO_NATURALES T4 ON T4.CODIGO_PERSONA = T2.CODIGO_PERSONA
                LEFT JOIN CONF_PRODUCTOS T5 ON T0.CODIGO_PRODUCTO = T5.CODIGO_PRODUCTO
                WHERE T0.CODIGO_ACT_FINANCIERA = T5.CODIGO_ACT_FINANCIERA
                  AND T0.CODIGO_SOCIO = ?
                ORDER BY T5.DESCRIPCION ASC
            SQL, [(int) $codigo]);

            $cuentas = collect($rows)
                ->map(fn (object $row): array => [
                    'numero' => (int) $row->n0,
                    'codigo_asociado' => trim((string) $row->codigo_asociado),
                    'nombre_socio' => trim((string) $row->nombre_socio),
                    'descripcion' => trim((string) $row->descripcion),
                    'estado_ahorro' => $this->mapStatus((string) $row->estado_cuenta),
                    'fecha_apertura' => ! empty($row->fecha_apertura)
                        ? Carbon::parse($row->fecha_apertura)->format('Y-m-d')
                        : '',
                    'numero_cuenta' => trim((string) $row->cuen_numero_cuenta),
                ])
                ->values();

            return [
                'cuentas' => $cuentas,
                'error' => null,
            ];
        } catch (QueryException $exception) {
            report($exception);

            return [
                'cuentas' => collect(),
                'error' => 'No fue posible consultar las cuentas Vimacoop en Oracle.',
            ];
        }
    }

    /**
     * @param  array{desde: ?string, hasta: ?string}  $range
     * @return array{cuenta: string, asociado: string, dpi: string, direccion: string, descripcion: string, estado_ahorro: string, fecha_apertura: string, fecha_emision: string, fecha_desde: ?string, fecha_hasta: ?string, movimientos: Collection<int, array{fecha_movimiento: string, tipo: string, comprobante: string, observaciones: string, monto: float, saldo: float}>, resumen: array{cantidad_movimientos: int, saldo_actual: float|int}}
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
            'descripcion' => $account['descripcion'],
            'estado_ahorro' => $account['estado_ahorro'],
            'fecha_apertura' => $account['fecha_apertura'],
            'fecha_emision' => now()->format('d/m/Y H:i'),
            'fecha_desde' => $range['desde'],
            'fecha_hasta' => $range['hasta'],
            'movimientos' => $movements,
            'resumen' => [
                'cantidad_movimientos' => $movements->count(),
                'saldo_actual' => $movements->first()['saldo'] ?? 0,
            ],
        ];
    }

    /**
     * @return array{cuenta: string, codigo_asociado: string, asociado: string, dpi: string, direccion: string, descripcion: string, estado_ahorro: string, fecha_apertura: string}
     */
    private function accountFor(string $codigo): array
    {
        try {
            $account = DB::connection('oracle')->selectOne(<<<'SQL'
                SELECT
                    T0.CUEN_NUMERO_CUENTA AS CODIGO_AHORRO,
                    T0.CODIGO_SOCIO AS CODIGO_ASOCIADO,
                    T0.CODIGO_ESTADO AS ESTADO_CUENTA,
                    T0.CUEN_FECHA_APERTURA AS FECHA_APERTURA,
                    T5.DESCRIPCION AS DESCRIPCION,
                    T2.NUMERO_IDENTIFICACION AS DPI,
                    TRIM(
                        CASE
                            WHEN T2.CODIGO_TIPO_PERSONA = 2 THEN T4.RAZON_SOCIAL
                            ELSE REGEXP_REPLACE(NVL(T3.NOMBRES, '') || ' ' || NVL(T3.APELLIDO_PATERNO, '') || ' ' || NVL(T3.APELLIDO_MATERNO, ''), ' +', ' ')
                        END
                    ) AS NOMBRE_ASOCIADO,
                    NVL((
                        SELECT D.CALLE_PRINCIPAL
                        FROM PERS_DIRECCIONES D
                        WHERE D.CODIGO_PERSONA = T2.CODIGO_PERSONA
                        ORDER BY D.PRINCIPAL DESC, D.ESTADO DESC, D.NUMERO_REGISTRO DESC
                        FETCH FIRST 1 ROW ONLY
                    ), '') AS DIRECCION_DOMICILIO
                FROM CAPTA_CUENTAS_SOCIOS T0
                LEFT JOIN PERS_PERSONAS T2 ON T2.CODIGO_PERSONA = T0.CODIGO_SOCIO
                LEFT JOIN PERS_PERSONAS_NATURALES T3 ON T3.CODIGO_PERSONA = T2.CODIGO_PERSONA
                LEFT JOIN PERS_PERSONAS_NO_NATURALES T4 ON T4.CODIGO_PERSONA = T2.CODIGO_PERSONA
                LEFT JOIN CONF_PRODUCTOS T5
                    ON T0.CODIGO_PRODUCTO = T5.CODIGO_PRODUCTO
                   AND T0.CODIGO_ACT_FINANCIERA = T5.CODIGO_ACT_FINANCIERA
                WHERE T0.CUEN_NUMERO_CUENTA = ?
                FETCH FIRST 1 ROW ONLY
            SQL, [(int) $codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los datos de la cuenta en Oracle.');
        }

        if (! $account) {
            abort(404, 'No se encontró una cuenta de Vimacoop con el código indicado.');
        }

        return [
            'cuenta' => trim((string) $account->codigo_ahorro),
            'codigo_asociado' => trim((string) $account->codigo_asociado),
            'asociado' => trim((string) $account->nombre_asociado),
            'dpi' => trim((string) $account->dpi),
            'direccion' => trim((string) $account->direccion_domicilio),
            'descripcion' => trim((string) $account->descripcion),
            'estado_ahorro' => $this->mapStatus((string) $account->estado_cuenta),
            'fecha_apertura' => ! empty($account->fecha_apertura)
                ? Carbon::parse($account->fecha_apertura)->format('Y-m-d')
                : '',
        ];
    }

    /**
     * @return Collection<int, array{fecha_movimiento: string, tipo: string, comprobante: string, observaciones: string, monto: float, saldo: float}>
     */
    private function movementsFor(string $codigo, ?string $desde, ?string $hasta): Collection
    {
        try {
            $query = <<<'SQL'
                SELECT
                    T0.MOVI_FECHA_TRANSA,
                    T0.ABREVIADO AS TIPO,
                    (T1.SERIE_CORRELACIONAL || ' ' || T1.SECUENCIA_CORRELACIONAL) AS COMPROBANTE,
                    T0.MOVI_OBSERVAC,
                    T0.MOVI_TOTAL_TRANSA,
                    T0.SALDO_TRANSA
                FROM CAPTA_TRANSACCIONES_TN T0
                LEFT JOIN CAPTA_TRANSACCIONES_CORRELACIONAL T1
                    ON T0.CODIGO_MOVIMIENTO = T1.CODIGO_MOVIMIENTO_TN
                WHERE T0.CUEN_NUMERO_CUENTA = ?
            SQL;
            $bindings = [(int) $codigo];

            if ($desde && $hasta) {
                $query .= <<<'SQL'
                    AND T0.MOVI_FECHA_TRANSA >= TO_DATE(?, 'YYYY-MM-DD')
                    AND T0.MOVI_FECHA_TRANSA < TO_DATE(?, 'YYYY-MM-DD') + 1
                SQL;
                $bindings[] = $desde;
                $bindings[] = $hasta;
            }

            $query .= ' ORDER BY T0.MOVI_FECHA_TRANSA DESC, T0.CODIGO_MOVIMIENTO DESC';
            $movements = DB::connection('oracle')->select($query, $bindings);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los movimientos en Oracle.');
        }

        return collect($movements)
            ->map(fn (object $movement): array => [
                'fecha_movimiento' => ! empty($movement->movi_fecha_transa)
                    ? Carbon::parse($movement->movi_fecha_transa)->format('Y-m-d')
                    : '',
                'tipo' => trim((string) $movement->tipo),
                'comprobante' => trim((string) $movement->comprobante),
                'observaciones' => trim((string) $movement->movi_observac),
                'monto' => (float) $movement->movi_total_transa,
                'saldo' => (float) $movement->saldo_transa,
            ])
            ->values();
    }

    private function mapStatus(string $status): string
    {
        return match (trim($status)) {
            '1' => 'A',
            '2', '3' => 'C',
            default => trim($status),
        };
    }
}
