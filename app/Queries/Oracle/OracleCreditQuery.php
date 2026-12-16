<?php

namespace App\Queries\Oracle;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OracleCreditQuery
{
    /**
     * @return array{creditos: Collection<int, array{codigo_credito: string, estado_credito: string, fecha_credito: string, monto_solicitado: float}>, error: ?string}
     */
    public function forAssociate(string $codigo): array
    {
        try {
            $rows = DB::connection('oracle')->select(<<<'SQL'
                SELECT
                    NUMERO_CREDITO,
                    CODIGO_SOCIO,
                    FECHA_CREDITO,
                    CANT_SOLI,
                    ESTADO_CRED
                FROM cred_creditos
                WHERE ESTADO_CRED IN ('L', 'C')
                  AND CODIGO_SOCIO = ?
                ORDER BY FECHA_CREDITO DESC, NUMERO_CREDITO DESC
            SQL, [(int) $codigo]);

            $creditos = collect($rows)
                ->map(fn (object $credit): array => [
                    'codigo_credito' => trim((string) $credit->numero_credito),
                    'estado_credito' => match (trim((string) $credit->estado_cred)) {
                        'L' => 'V',
                        'C' => 'C',
                        default => trim((string) $credit->estado_cred),
                    },
                    'fecha_credito' => ! empty($credit->fecha_credito)
                        ? Carbon::parse($credit->fecha_credito)->format('Y-m-d')
                        : '',
                    'monto_solicitado' => (float) $credit->cant_soli,
                ])
                ->values();

            return [
                'creditos' => $creditos,
                'error' => null,
            ];
        } catch (QueryException $exception) {
            report($exception);

            return [
                'creditos' => collect(),
                'error' => 'No fue posible consultar los créditos de Vimacoop.',
            ];
        }
    }

    /**
     * @return array{credito: string, cliente: string, fecha_desembolso: ?string, monto_solicitado: float, fecha_emision: string, pagos: Collection<int, array{fecha_pago: string, numero_pago: int, pago_numero: string, capital: float, interes: float, mora: float, total_pago: float}>, resumen: array{cantidad_pagos: int, total_pagado: float|int, capital: float|int, interes: float|int, mora: float|int}}
     */
    public function statement(string $codigo): array
    {
        $header = $this->headerFor($codigo);
        $pagos = $this->paymentsFor($codigo);

        return [
            'credito' => $header['credito'],
            'cliente' => $header['cliente'],
            'fecha_desembolso' => $header['fecha_desembolso'],
            'monto_solicitado' => $header['monto_solicitado'],
            'fecha_emision' => now()->format('d/m/Y H:i'),
            'pagos' => $pagos,
            'resumen' => [
                'cantidad_pagos' => $pagos->count(),
                'total_pagado' => $pagos->sum('total_pago'),
                'capital' => $pagos->sum('capital'),
                'interes' => $pagos->sum('interes'),
                'mora' => $pagos->sum('mora'),
            ],
        ];
    }

    /**
     * @return array{credito: string, cliente: string, fecha_desembolso: ?string, monto_solicitado: float}
     */
    private function headerFor(string $codigo): array
    {
        try {
            $credit = DB::connection('oracle')->selectOne(<<<'SQL'
                SELECT
                    CC.NUMERO_CREDITO,
                    CC.FECHA_CREDITO,
                    CC.CANT_SOLI,
                    TRIM(
                        CASE
                            WHEN P.CODIGO_TIPO_PERSONA = 2 THEN PJ.RAZON_SOCIAL
                            ELSE REGEXP_REPLACE(NVL(PN.NOMBRES, '') || ' ' || NVL(PN.APELLIDO_PATERNO, '') || ' ' || NVL(PN.APELLIDO_MATERNO, ''), ' +', ' ')
                        END
                    ) AS NOMBRE_CLIENTE
                FROM cred_creditos CC
                LEFT JOIN PERS_PERSONAS P ON P.CODIGO_PERSONA = CC.CODIGO_SOCIO
                LEFT JOIN PERS_PERSONAS_NATURALES PN ON PN.CODIGO_PERSONA = P.CODIGO_PERSONA
                LEFT JOIN PERS_PERSONAS_NO_NATURALES PJ ON PJ.CODIGO_PERSONA = P.CODIGO_PERSONA
                WHERE CC.NUMERO_CREDITO = ?
                  AND CC.ESTADO_CRED IN ('L', 'C')
                FETCH FIRST 1 ROW ONLY
            SQL, [(int) $codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar el crédito en Vimacoop.');
        }

        if (! $credit) {
            abort(404, 'No se encontró un crédito en Vimacoop con el código indicado.');
        }

        return [
            'credito' => trim((string) $credit->numero_credito),
            'cliente' => trim((string) $credit->nombre_cliente) ?: 'No disponible',
            'fecha_desembolso' => ! empty($credit->fecha_credito)
                ? Carbon::parse($credit->fecha_credito)->format('Y-m-d')
                : null,
            'monto_solicitado' => (float) $credit->cant_soli,
        ];
    }

    /**
     * @return Collection<int, array{fecha_pago: string, numero_pago: int, pago_numero: string, capital: float, interes: float, mora: float, total_pago: float}>
     */
    private function paymentsFor(string $codigo): Collection
    {
        try {
            $rows = DB::connection('oracle')->select(<<<'SQL'
                SELECT
                    FECHA,
                    ROW_NUMBER() OVER (ORDER BY FECHA DESC) AS NUMERO_PAGO,
                    (SELECT SEC.SERIE_CORRELACIONAL || ' ' || SEC.SECUENCIA_CORRELACIONAL
                     FROM CAPTA_TRANSACCIONES_CORRELACIONAL SEC
                     WHERE SEC.CODIGO_MOVIMIENTO_TN = (
                         SELECT MAX(CODIGO_MOVIMIENTO)
                         FROM CAPTA_TRANSACCIONES_TN TN
                         WHERE TRIM(TN.MOVI_NUMERO_COMPROB) = TO_CHAR(CR.PAGO_NUMERO)
                     )) AS COMPROBANTE,
                    CAPITAL,
                    INTERES,
                    MORA,
                    VALOR
                FROM CRED_CABECERA_PAGOS_CREDITO CR
                WHERE NUMERO_CREDITO = ?
                ORDER BY FECHA DESC
            SQL, [(int) $codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los pagos del crédito en Vimacoop.');
        }

        return collect($rows)
            ->map(fn (object $row): array => [
                'fecha_pago' => ! empty($row->fecha)
                    ? Carbon::parse($row->fecha)->format('Y-m-d')
                    : '',
                'numero_pago' => (int) $row->numero_pago,
                'pago_numero' => trim((string) ($row->comprobante ?? '')) ?: '—',
                'capital' => (float) $row->capital,
                'interes' => (float) $row->interes,
                'mora' => (float) $row->mora,
                'total_pago' => (float) $row->valor,
            ])
            ->values();
    }
}
