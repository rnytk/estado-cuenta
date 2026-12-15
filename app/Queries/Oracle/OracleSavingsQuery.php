<?php

namespace App\Queries\Oracle;

use App\Services\SpanishAmountFormatter;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OracleSavingsQuery
{
    public function __construct(
        private readonly SpanishAmountFormatter $amountFormatter,
    ) {}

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
     * @return array{cuenta: string, asociado: string, dpi: string, direccion: string, descripcion: string, estado_ahorro: string, fecha_apertura: string, fecha_emision: string, fecha_desde: ?string, fecha_hasta: ?string, movimientos: Collection<int, array{codigo_movimiento: string, fecha_movimiento: string, tipo: string, comprobante: string, tipo_correlacional: ?int, observaciones: string, monto: float, saldo: float}>, resumen: array{cantidad_movimientos: int, saldo_actual: float|int}}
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
     * @return Collection<int, array{codigo_movimiento: string, fecha_movimiento: string, tipo: string, comprobante: string, tipo_correlacional: ?int, observaciones: string, monto: float, saldo: float}>
     */
    private function movementsFor(string $codigo, ?string $desde, ?string $hasta): Collection
    {
        try {
            $query = <<<'SQL'
                SELECT
                    T0.CODIGO_MOVIMIENTO,
                    T0.MOVI_FECHA_TRANSA,
                    T0.ABREVIADO AS TIPO,
                    (T1.SERIE_CORRELACIONAL || ' ' || T1.SECUENCIA_CORRELACIONAL) AS COMPROBANTE,
                    T1.TIPO_CORRELACIONAL,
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
                'codigo_movimiento' => trim((string) $movement->codigo_movimiento),
                'fecha_movimiento' => ! empty($movement->movi_fecha_transa)
                    ? Carbon::parse($movement->movi_fecha_transa)->format('Y-m-d')
                    : '',
                'tipo' => trim((string) $movement->tipo),
                'comprobante' => trim((string) $movement->comprobante),
                'tipo_correlacional' => $movement->tipo_correlacional !== null
                    ? (int) $movement->tipo_correlacional
                    : null,
                'observaciones' => trim((string) $movement->movi_observac),
                'monto' => (float) $movement->movi_total_transa,
                'saldo' => (float) $movement->saldo_transa,
            ])
            ->values();
    }

    /**
     * @return array{codigo_movimiento: string, agencia_codigo: string, agencia_nombre: string, agencia_direccion: string, comprobante: string, codigo_transaccion: string, fecha_hora: string, nombre: string, direccion: string, codigo_cuenta: string, destino: string, efectivo: float, cheque: float, total: float, total_letras: string, receptor_pagador: string, reimpreso_por: string, resolucion: string, fecha_resolucion: ?string, numero_inicial: ?int, numero_final: ?int}
     */
    public function receipt(string $codigoMovimiento): array
    {
        try {
            $row = DB::connection('oracle')->selectOne(<<<'SQL'
                SELECT
                    T0.CODIGO_MOVIMIENTO,
                    T0.CUEN_NUMERO_CUENTA,
                    T0.MOVI_FECHA_TRANSA,
                    T0.ABREVIADO,
                    T0.CODIGO_CONCEPTO,
                    T0.MOVI_TOTAL_TRANSA,
                    T0.MOVI_TOTAL_EFEC,
                    T0.MOVI_TOTAL_CHEQ,
                    T0.MOVI_OBSERVAC,
                    T0.CODIGO_SUCURSAL,
                    T0.MOVI_NUMERO_COMPROB,
                    T1.SERIE_CORRELACIONAL,
                    T1.SECUENCIA_CORRELACIONAL,
                    S.DESCRIPCION AS SUCURSAL_DESCRIPCION,
                    S.DIRECCION AS SUCURSAL_DIRECCION,
                    U.USU_NOMBRES || ' ' || U.USU_APELLIDOS AS RECEPTOR_PAGADOR,
                    C.DESCRIPCION AS CONCEPTO_DESCRIPCION,
                    CC.RESOLUCION,
                    CC.FECHA_RESOLUCION,
                    CC.NUMERO_INICIAL,
                    CC.NUMERO_FINAL,
                    TRIM(
                        CASE
                            WHEN P.CODIGO_TIPO_PERSONA = 2 THEN PJ.RAZON_SOCIAL
                            ELSE REGEXP_REPLACE(NVL(PN.NOMBRES, '') || ' ' || NVL(PN.APELLIDO_PATERNO, '') || ' ' || NVL(PN.APELLIDO_MATERNO, ''), ' +', ' ')
                        END
                    ) AS NOMBRE_ASOCIADO,
                    NVL((
                        SELECT D.CALLE_PRINCIPAL
                        FROM PERS_DIRECCIONES D
                        WHERE D.CODIGO_PERSONA = P.CODIGO_PERSONA
                        ORDER BY D.PRINCIPAL DESC, D.ESTADO DESC, D.NUMERO_REGISTRO DESC
                        FETCH FIRST 1 ROW ONLY
                    ), '') AS DIRECCION_ASOCIADO
                FROM CAPTA_TRANSACCIONES_TN T0
                LEFT JOIN CAPTA_TRANSACCIONES_CORRELACIONAL T1
                    ON T0.CODIGO_MOVIMIENTO = T1.CODIGO_MOVIMIENTO_TN
                LEFT JOIN CONF_CODIGO_CORRELACIONALES CC
                    ON CC.TIPO_CORRELACIONAL = T1.TIPO_CORRELACIONAL
                   AND CC.SERIE_CORRELACIONAL = T1.SERIE_CORRELACIONAL
                   AND CC.CODIGO_EMPRESA = T0.CODIGO_EMPRESA
                LEFT JOIN SIFV_SUCURSALES S
                    ON S.CODIGO_SUCURSAL = T0.CODIGO_SUCURSAL
                LEFT JOIN SIFV_USUARIOS_SISTEMA U
                    ON U.CODIGO_USUARIO = T0.CODIGO_USUARIO
                LEFT JOIN CONF_CODIGO_CONCEPTOS_TRAN_TN C
                    ON C.CODIGO_EMPRESA = T0.CODIGO_EMPRESA
                   AND C.CODIGO_MONEDA = T0.CODIGO_MONEDA
                   AND C.CODIGO_PRODUCTO = T0.CODIGO_PRODUCTO
                   AND C.CODIGO_TIPO_CLI = T0.CODIGO_TIPO_CLI
                   AND C.CODIGO_ACT_FINANCIERA = T0.CODIGO_ACT_FINANCIERA
                   AND C.CODIGO_TRANSACCION = T0.CODIGO_TRANSACCION
                   AND C.CODIGO_CONCEPTO = T0.CODIGO_CONCEPTO
                LEFT JOIN CAPTA_CUENTAS_SOCIOS CS
                    ON CS.CUEN_NUMERO_CUENTA = T0.CUEN_NUMERO_CUENTA
                LEFT JOIN PERS_PERSONAS P
                    ON P.CODIGO_PERSONA = CS.CODIGO_SOCIO
                LEFT JOIN PERS_PERSONAS_NATURALES PN
                    ON PN.CODIGO_PERSONA = P.CODIGO_PERSONA
                LEFT JOIN PERS_PERSONAS_NO_NATURALES PJ
                    ON PJ.CODIGO_PERSONA = P.CODIGO_PERSONA
                WHERE T0.CODIGO_MOVIMIENTO = ?
                FETCH FIRST 1 ROW ONLY
            SQL, [(int) $codigoMovimiento]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar el comprobante en Oracle.');
        }

        if (! $row) {
            abort(404, 'No se encontró el comprobante solicitado.');
        }

        $correlacional = trim(trim((string) ($row->serie_correlacional ?? '')).' '.trim((string) ($row->secuencia_correlacional ?? '')));
        $comprobante = $correlacional !== '' ? $correlacional : trim((string) ($row->movi_numero_comprob ?? ''));

        $fechaHora = '';
        if (! empty($row->movi_fecha_transa)) {
            $fecha = Carbon::parse($row->movi_fecha_transa);
            $meridiem = $fecha->format('a') === 'am' ? 'a. m.' : 'p. m.';
            $fechaHora = $fecha->format('d/m/Y h:i:s').' '.$meridiem;
        }

        $conceptoDesc = trim((string) ($row->concepto_descripcion ?? ''));
        $codigoConcepto = trim((string) ($row->codigo_concepto ?? ''));
        $codigoTransaccion = $conceptoDesc !== ''
            ? ($codigoConcepto !== '' ? "{$codigoConcepto} - {$conceptoDesc}" : $conceptoDesc)
            : trim((string) ($row->abreviado ?? ''));

        $total = (float) $row->movi_total_transa;

        return [
            'codigo_movimiento' => trim((string) $row->codigo_movimiento),
            'agencia_codigo' => trim((string) ($row->codigo_sucursal ?? '')),
            'agencia_nombre' => trim((string) ($row->sucursal_descripcion ?? '')),
            'agencia_direccion' => trim((string) ($row->sucursal_direccion ?? '')),
            'comprobante' => $comprobante,
            'codigo_transaccion' => $codigoTransaccion,
            'fecha_hora' => $fechaHora,
            'nombre' => trim((string) ($row->nombre_asociado ?? '')),
            'direccion' => trim((string) ($row->direccion_asociado ?? '')),
            'codigo_cuenta' => trim((string) ($row->cuen_numero_cuenta ?? '')),
            'destino' => trim((string) ($row->movi_observac ?? '')),
            'efectivo' => (float) $row->movi_total_efec,
            'cheque' => (float) $row->movi_total_cheq,
            'total' => $total,
            'total_letras' => $this->amountFormatter->toWords($total),
            'receptor_pagador' => trim((string) ($row->receptor_pagador ?? '')),
            'reimpreso_por' => auth()->user()?->name ?? 'PORTAL DE CONSULTA',
            'resolucion' => trim((string) ($row->resolucion ?? '')),
            'fecha_resolucion' => ! empty($row->fecha_resolucion)
                ? Carbon::parse($row->fecha_resolucion)->format('d/m/Y')
                : null,
            'numero_inicial' => $row->numero_inicial !== null ? (int) $row->numero_inicial : null,
            'numero_final' => $row->numero_final !== null ? (int) $row->numero_final : null,
        ];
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
