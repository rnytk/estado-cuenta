<?php

namespace App\Queries\SqlServer;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SqlServerCreditQuery
{
    /**
     * @return Collection<int, array{codigo_credito: string, estado_credito: string}>
     */
    public function forAssociate(string $codigo): Collection
    {
        try {
            return collect(DB::connection('sqlsrv')->select(<<<'SQL'
                SELECT
                    DISTINCT
                    T0.codCre AS CODIGO_CREDITO,
                    T0.estAct AS ESTADO_CREDITO
                FROM creRegCre T0
                INNER JOIN creKarDia T1
                ON T0.codCre = T1.codCre
                WHERE T0.codCli = ?
                ORDER BY T0.codCre ASC
            SQL, [$codigo]))
                ->map(fn (object $credito): array => [
                    'codigo_credito' => (string) $credito->CODIGO_CREDITO,
                    'estado_credito' => (string) $credito->ESTADO_CREDITO,
                ])
                ->values();
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los créditos del asociado.');
        }
    }

    /**
     * @return array{credito: string, cliente: string, fecha_desembolso: ?string, fecha_emision: string, pagos: Collection<int, array{fecha_pago: string, codigo_credito: string, total_pago: float, capital: float, interes: float, mora: float, pago_numero: string, nombre_cliente: string}>, resumen: array{cantidad_pagos: int, total_pagado: float|int, capital: float|int, interes: float|int, mora: float|int}}
     */
    public function statement(string $codigo): array
    {
        $pagos = $this->paymentsFor($codigo);

        $items = $pagos->map(function (object $pago): array {
            return [
                'fecha_pago' => $pago->FECHA_PAGO instanceof DateTimeInterface
                    ? $pago->FECHA_PAGO->format('Y-m-d')
                    : (string) $pago->FECHA_PAGO,
                'codigo_credito' => (string) $pago->CODIGO_CREDITO,
                'total_pago' => (float) $pago->TOTAL_PAGO,
                'capital' => (float) $pago->CAPITAL,
                'interes' => (float) $pago->INTERES,
                'mora' => (float) $pago->MORA,
                'pago_numero' => (string) $pago->PAGO_NUMERO,
                'nombre_cliente' => (string) $pago->NOMBRE_CLIENTE,
            ];
        })->values();

        return [
            'credito' => $codigo,
            'cliente' => $items->first()['nombre_cliente'] ?? 'No disponible',
            'fecha_desembolso' => $this->disbursementDateFor($codigo),
            'fecha_emision' => now()->format('d/m/Y H:i'),
            'pagos' => $items,
            'resumen' => [
                'cantidad_pagos' => $items->count(),
                'total_pagado' => $items->sum('total_pago'),
                'capital' => $items->sum('capital'),
                'interes' => $items->sum('interes'),
                'mora' => $items->sum('mora'),
            ],
        ];
    }

    /**
     * @return Collection<int, object>
     */
    private function paymentsFor(string $codigo): Collection
    {
        try {
            return collect(DB::connection('sqlsrv')->select(<<<'SQL'
                SELECT
                    T0.fecNor AS FECHA_PAGO,
                    T0.codCre AS CODIGO_CREDITO,
                    SUM(CASE WHEN T0.desing = 'TP' THEN T0.moncuo ELSE 0 END) AS TOTAL_PAGO,
                    SUM(CASE WHEN T0.desing = 'KP' THEN T0.moncuo ELSE 0 END) AS CAPITAL,
                    SUM(CASE WHEN T0.desing IN ('IN', 'IP') THEN T0.moncuo ELSE 0 END) AS INTERES,
                    SUM(CASE WHEN T0.desing = 'MO' THEN T0.moncuo ELSE 0 END) AS MORA,
                    T0.numIng AS PAGO_NUMERO,
                    MAX(LTRIM(RTRIM(CONCAT(
                        T2.priNom, ' ', T2.segNom, ' ', T2.priApe, ' ', T2.segApe
                    )))) AS NOMBRE_CLIENTE
                FROM creKarDia AS T0
                INNER JOIN creRegCre AS T1 ON T0.codCre = T1.codCre
                LEFT JOIN cliRegCli AS T2 ON T1.codCli = T2.codCli
                WHERE T0.descob = 'R'
                  AND T0.codCre = ?
                GROUP BY T0.numIng, T0.fecNor, T0.codCre
                ORDER BY T0.codCre, T0.fecNor ASC
            SQL, [$codigo]));
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar el sistema histórico. Verifique la configuración de conexión.');
        }
    }

    private function disbursementDateFor(string $codigo): ?string
    {
        try {
            $disbursement = DB::connection('sqlsrv')->selectOne(<<<'SQL'
                SELECT MIN(fecNor) AS FECHA_DESEMBOLSO
                FROM creKarDia
                WHERE descob = 'D'
                  AND codCre = ?
            SQL, [$codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar el sistema histórico. Verifique la configuración de conexión.');
        }

        if (! $disbursement?->FECHA_DESEMBOLSO) {
            return null;
        }

        return Carbon::parse($disbursement->FECHA_DESEMBOLSO)->format('Y-m-d');
    }
}
