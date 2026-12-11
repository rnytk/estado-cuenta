<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EstadoCuentaController extends Controller
{
    public function findAssociate(Request $request): JsonResponse
    {
        $criteria = $this->validateAssociateSearch($request);

        try {
            $associate = DB::connection('oracle')->selectOne(<<<'SQL'
                SELECT
                    T0.CODIGO_PERSONA AS CODIGO_ASOCIADO,
                    T0.NUMERO_IDENTIFICACION AS DPI,
                    TRIM(
                        CASE
                            WHEN T0.CODIGO_TIPO_PERSONA = 2 THEN T2.RAZON_SOCIAL
                            ELSE REGEXP_REPLACE(NVL(T1.NOMBRES, '') || ' ' || NVL(T1.APELLIDO_PATERNO, '') || ' ' || NVL(T1.APELLIDO_MATERNO, ''), ' +', ' ')
                        END
                    ) AS NOMBRE_COMPLETO,
                    NVL((
                        SELECT D.CALLE_PRINCIPAL
                        FROM PERS_DIRECCIONES D
                        WHERE D.CODIGO_PERSONA = T0.CODIGO_PERSONA
                        ORDER BY D.PRINCIPAL DESC, D.ESTADO DESC, D.NUMERO_REGISTRO DESC
                        FETCH FIRST 1 ROW ONLY
                    ), '') AS DIRECCION_DOMICILIO
                FROM PERS_PERSONAS T0
                LEFT JOIN PERS_PERSONAS_NATURALES T1 ON T1.CODIGO_PERSONA = T0.CODIGO_PERSONA
                LEFT JOIN PERS_PERSONAS_NO_NATURALES T2 ON T2.CODIGO_PERSONA = T0.CODIGO_PERSONA
                WHERE TO_CHAR(T0.CODIGO_PERSONA) = LTRIM(?, '0')
                   OR REPLACE(REPLACE(REPLACE(TRIM(T0.NUMERO_IDENTIFICACION), '-', ''), ' ', ''), '.', '') = ?
                ORDER BY CASE WHEN TO_CHAR(T0.CODIGO_PERSONA) = LTRIM(?, '0') THEN 0 ELSE 1 END
                FETCH FIRST 1 ROW ONLY
            SQL, [$criteria, $criteria, $criteria]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar Oracle. Verifique la configuración de conexión.');
        }

        if (! $associate) {
            abort(404, 'No se encontró un asociado con el código o DPI ingresado.');
        }

        $codigoAsociado = trim((string) $associate->codigo_asociado);
        $dpi = trim((string) $associate->dpi);
        $sqlServerCode = $this->sqlServerAssociateCodeFor($codigoAsociado, $dpi);
        $oracleCredits = $this->oracleCreditsFor($codigoAsociado);
        $sqlServerCredits = $sqlServerCode !== null ? $this->creditsFor($sqlServerCode) : collect();
        $vimacoop = $this->vimacoopAccountsFor($codigoAsociado);
        $sqlServerSavings = $sqlServerCode !== null ? $this->savingsFor($sqlServerCode) : collect();

        return response()->json([
            'asociado' => [
                'codigo_asociado' => $codigoAsociado,
                'nombre_completo' => trim((string) $associate->nombre_completo),
                'dpi' => $dpi,
                'direccion' => trim((string) $associate->direccion_domicilio),
            ],
            'creditos' => $this->mergeCredits($oracleCredits['creditos'], $sqlServerCredits),
            'credito_error' => $oracleCredits['error'],
            'ahorros' => $this->mergeSavingsAccounts($vimacoop['cuentas'], $sqlServerSavings),
            'vimacoop_error' => $vimacoop['error'],
        ]);
    }

    public function vimacoopForAssociate(string $codigo): JsonResponse
    {
        $codigo = $this->validateAssociateCode($codigo);
        $vimacoop = $this->vimacoopAccountsFor($codigo);

        if ($vimacoop['error'] !== null) {
            abort(503, $vimacoop['error']);
        }

        return response()->json([
            'asociado' => $codigo,
            'cuentas_vimacoop' => $vimacoop['cuentas'],
        ]);
    }

    public function creditsForAssociate(string $codigo): JsonResponse
    {
        $codigo = $this->validateAssociateCode($codigo);

        return response()->json([
            'asociado' => $codigo,
            'creditos' => $this->creditsFor($codigo),
        ]);
    }

    public function show(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCreditCode($codigo);
        $pagos = $this->paymentsFor($codigo);

        return response()->json($this->payload($codigo, $pagos));
    }

    public function download(Request $request, string $codigo): Response
    {
        $codigo = $this->validateCreditCode($codigo);
        $pagos = $this->paymentsFor($codigo);

        if ($pagos->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito.');
        }

        return $this->renderPdf('pdf.estado-cuenta', $this->payload($codigo, $pagos), "estado-cuenta-{$codigo}.pdf");
    }

    public function savingsStatement(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateSavingsCode($codigo);
        $range = $this->validateSavingsDateRange($request);

        return response()->json($this->savingsPayload($codigo, $range));
    }

    public function downloadSavingsStatement(Request $request, string $codigo): Response
    {
        $codigo = $this->validateSavingsCode($codigo);
        $range = $this->validateSavingsDateRange($request);
        $payload = $this->savingsPayload($codigo, $range);

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos de ahorro para el rango seleccionado.');
        }

        return $this->renderPdf('pdf.estado-cuenta-ahorro', $payload, "estado-cuenta-ahorro-{$codigo}.pdf");
    }

    public function vimacoopStatement(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateSavingsCode($codigo);
        $range = $this->validateSavingsDateRange($request);

        return response()->json($this->vimacoopPayload($codigo, $range));
    }

    public function downloadVimacoopStatement(Request $request, string $codigo): Response
    {
        $codigo = $this->validateSavingsCode($codigo);
        $range = $this->validateSavingsDateRange($request);
        $payload = $this->vimacoopPayload($codigo, $range);

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos en Vimacoop para el rango seleccionado.');
        }

        return $this->renderPdf('pdf.estado-cuenta-vimacoop', $payload, "estado-cuenta-vimacoop-{$codigo}.pdf");
    }

    public function oracleCreditShow(string $codigo): JsonResponse
    {
        $codigo = $this->validateSavingsCode($codigo);

        return response()->json($this->oracleCreditPayload($codigo));
    }

    public function oracleCreditDownload(string $codigo): Response
    {
        $codigo = $this->validateSavingsCode($codigo);
        $payload = $this->oracleCreditPayload($codigo);

        if ($payload['pagos']->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito en Oracle.');
        }

        return $this->renderPdf('pdf.estado-cuenta', $payload, "estado-cuenta-{$codigo}.pdf");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderPdf(string $view, array $data, string $filename): Response
    {
        ini_set('memory_limit', '512M');

        return Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    private function validateCreditCode(string $codigo): string
    {
        $validated = validator(['codigo' => $codigo], [
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
        ])->validate();

        return $validated['codigo'];
    }

    private function validateAssociateCode(string $codigo): string
    {
        $validated = validator(['codigo' => $codigo], [
            'codigo' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
        ])->validate();

        return $validated['codigo'];
    }

    private function validateAssociateSearch(Request $request): string
    {
        $validated = validator($request->query(), [
            'criterio' => ['required', 'string', 'max:30', 'regex:/^[0-9 .-]+$/'],
        ])->validate();

        return str_replace([' ', '.', '-'], '', $validated['criterio']);
    }

    private function validateSavingsCode(string $codigo): string
    {
        $validated = validator(['codigo' => $codigo], [
            'codigo' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
        ])->validate();

        return $validated['codigo'];
    }

    /**
     * @return array{desde: ?string, hasta: ?string}
     */
    private function validateSavingsDateRange(Request $request): array
    {
        $range = validator($request->query(), [
            'desde' => ['nullable', 'required_with:hasta', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'required_with:desde', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ])->validate();

        return [
            'desde' => $range['desde'] ?? null,
            'hasta' => $range['hasta'] ?? null,
        ];
    }

    private function sqlServerAssociateCodeFor(string $codigoOracle, string $dpi): ?string
    {
        $cleanDpi = str_replace([' ', '.', '-'], '', $dpi);

        try {
            $associate = DB::connection('sqlsrv')->selectOne(<<<'SQL'
                SELECT TOP 1 codCli AS CODIGO_ASOCIADO
                FROM cliRegCli
                WHERE TRY_CAST(codCli AS BIGINT) = TRY_CAST(? AS BIGINT)
                   OR (? <> '' AND REPLACE(REPLACE(REPLACE(LTRIM(RTRIM(numIde)), '-', ''), ' ', ''), '.', '') = ?)
                ORDER BY CASE WHEN TRY_CAST(codCli AS BIGINT) = TRY_CAST(? AS BIGINT) THEN 0 ELSE 1 END
            SQL, [$codigoOracle, $cleanDpi, $cleanDpi, $codigoOracle]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar SQL Server. Verifique la configuración de conexión.');
        }

        return $associate ? (string) $associate->CODIGO_ASOCIADO : null;
    }

    private function creditsFor(string $codigo): Collection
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
     * @return array{creditos: Collection<int, array{codigo_credito: string, estado_credito: string, fecha_credito: string, monto_solicitado: float}>, error: ?string}
     */
    private function oracleCreditsFor(string $codigo): array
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
                'error' => 'No fue posible consultar los créditos en Oracle.',
            ];
        }
    }

    /**
     * @param  Collection<int, array{codigo_credito: string, estado_credito: string, fecha_credito: string, monto_solicitado: float}>  $oracleCredits
     * @param  Collection<int, array{codigo_credito: string, estado_credito: string}>  $sqlServerCredits
     * @return Collection<int, array{codigo_credito: string, estado_credito: string, origen: string, fecha_credito: string, monto_solicitado: ?float}>
     */
    private function mergeCredits(Collection $oracleCredits, Collection $sqlServerCredits): Collection
    {
        $normalizeCredit = static fn (string $credit): string => ltrim(trim($credit), '0') ?: '0';

        $oracleKeys = $oracleCredits
            ->map(fn (array $credit): string => $normalizeCredit($credit['codigo_credito']))
            ->flip();

        $mergedOracle = $oracleCredits->map(fn (array $credit): array => [
            'codigo_credito' => $credit['codigo_credito'],
            'estado_credito' => $credit['estado_credito'],
            'origen' => 'oracle',
            'fecha_credito' => $credit['fecha_credito'],
            'monto_solicitado' => $credit['monto_solicitado'],
        ]);

        $sqlServerOnly = $sqlServerCredits
            ->reject(fn (array $credit): bool => $oracleKeys->has($normalizeCredit($credit['codigo_credito'])))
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
     * @return array{credito: string, cliente: string, fecha_desembolso: ?string, monto_solicitado: float}
     */
    private function oracleCreditHeaderFor(string $codigo): array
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

            abort(503, 'No fue posible consultar el crédito en Oracle.');
        }

        if (! $credit) {
            abort(404, 'No se encontró un crédito en Oracle con el código indicado.');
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

    private function oracleCreditPaymentsFor(string $codigo): Collection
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
                ORDER BY FECHA ASC
            SQL, [(int) $codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los pagos del crédito en Oracle.');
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

    /**
     * @return array{credito: string, cliente: string, fecha_desembolso: ?string, monto_solicitado: float, fecha_emision: string, pagos: Collection, resumen: array{cantidad_pagos: int, total_pagado: float|int, capital: float|int, interes: float|int, mora: float|int}}
     */
    private function oracleCreditPayload(string $codigo): array
    {
        $header = $this->oracleCreditHeaderFor($codigo);
        $pagos = $this->oracleCreditPaymentsFor($codigo);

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

    private function savingsFor(string $codigo): Collection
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
                  --AND estAho = 'C'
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
     * @return array{cuentas: Collection<int, array{numero: int, codigo_asociado: string, nombre_socio: string, descripcion: string, fecha_apertura: string, numero_cuenta: string}>, error: ?string}
     */
    private function vimacoopAccountsFor(string $codigo): array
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
                    'estado_ahorro' => match (trim((string) $row->estado_cuenta)) {
                        '1' => 'A',
                        '2', '3' => 'C',
                        default => trim((string) $row->estado_cuenta),
                    },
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
     * @param  Collection<int, array<string, mixed>>  $oracleAccounts
     * @param  Collection<int, array{codigo_ahorro: string, estado_ahorro: string, tipo_cuenta: string}>  $sqlServerAccounts
     * @return Collection<int, array{codigo_ahorro: string, estado_ahorro: string, tipo_cuenta: string, origen: string, fecha_apertura: string}>
     */
    private function mergeSavingsAccounts(Collection $oracleAccounts, Collection $sqlServerAccounts): Collection
    {
        $normalizeAccount = static fn (string $account): string => ltrim(trim($account), '0') ?: '0';

        $oracleKeys = $oracleAccounts
            ->map(fn (array $account): string => $normalizeAccount((string) $account['numero_cuenta']))
            ->flip();

        $mergedOracle = $oracleAccounts->map(fn (array $account): array => [
            'codigo_ahorro' => (string) $account['numero_cuenta'],
            'estado_ahorro' => (string) ($account['estado_ahorro'] ?? 'A'),
            'tipo_cuenta' => (string) $account['descripcion'],
            'origen' => 'oracle',
            'fecha_apertura' => (string) ($account['fecha_apertura'] ?? ''),
        ]);

        $sqlServerOnly = $sqlServerAccounts
            ->reject(fn (array $account): bool => $oracleKeys->has($normalizeAccount($account['codigo_ahorro'])))
            ->map(fn (array $account): array => [
                'codigo_ahorro' => $account['codigo_ahorro'],
                'estado_ahorro' => $account['estado_ahorro'],
                'tipo_cuenta' => $account['tipo_cuenta'],
                'origen' => 'sqlsrv',
                'fecha_apertura' => '',
            ]);

        return $mergedOracle->concat($sqlServerOnly)->values();
    }

    /**
     * @return array{cuenta: string, codigo_asociado: string, asociado: string, dpi: string, direccion: string, descripcion: string, fecha_apertura: string}
     */
    private function vimacoopAccountFor(string $codigo): array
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
            'estado_ahorro' => match (trim((string) $account->estado_cuenta)) {
                '1' => 'A',
                '2', '3' => 'C',
                default => trim((string) $account->estado_cuenta),
            },
            'fecha_apertura' => ! empty($account->fecha_apertura)
                ? Carbon::parse($account->fecha_apertura)->format('Y-m-d')
                : '',
        ];
    }

    private function vimacoopMovementsFor(string $codigo, ?string $desde, ?string $hasta): Collection
    {
        try {
            $query = <<<'SQL'
                SELECT
                    T0.MOVI_FECHA_TRANSA,
                    T0.ABREVIADO AS TIPO, 
                    (T1.SERIE_CORRELACIONAL||' '||T1.SECUENCIA_CORRELACIONAL ) AS COMPROBANTE,  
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

    /**
     * @param  array{desde: ?string, hasta: ?string}  $range
     * @return array{cuenta: string, asociado: string, dpi: string, direccion: string, descripcion: string, fecha_apertura: string, fecha_emision: string, fecha_desde: ?string, fecha_hasta: ?string, movimientos: Collection, resumen: array{cantidad_movimientos: int, saldo_actual: float|int}}
     */
    private function vimacoopPayload(string $codigo, array $range): array
    {
        $account = $this->vimacoopAccountFor($codigo);
        $movements = $this->vimacoopMovementsFor($codigo, $range['desde'], $range['hasta']);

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
     * @return array{cuenta: string, codigo_asociado: string, asociado: string, dpi: string}
     */
    private function savingsAccountFor(string $codigo): array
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
                 -- AND T0.estAho = 'C'
            SQL, [$codigo]);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar los datos de la cuenta de ahorro.');
        }

        if (! $account) {
            abort(404, 'No se encontró una cuenta de ahorro cancelada con el código indicado.');
        }

        return [
            'cuenta' => trim((string) $account->CODIGO_AHORRO),
            'codigo_asociado' => trim((string) $account->CODIGO_ASOCIADO),
            'asociado' => (string) $account->NOMBRE_ASOCIADO,
            'dpi' => (string) $account->DPI,
            'direccion' => (string) $account->DIRECCION_DOMICILIO,
            'estado_ahorro' => trim((string) $account->ESTADO_AHORRO),
            'fecha_apertura' => ! empty($account->FECHA_APERTURA)
            ? Carbon::parse($account->FECHA_APERTURA)->format('Y-m-d') : '',
        ];

    }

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
                WHERE  --T1.estCre = 'C'
                  --AND 
                  T0.descob = 'R'
                  AND T0.codCre = ?
                GROUP BY T0.numIng, T0.fecNor, T0.codCre
                ORDER BY T0.codCre, T0.fecNor ASC
            SQL, [$codigo]));
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar SQL Server. Verifique la configuración de conexión.');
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

            abort(503, 'No fue posible consultar SQL Server. Verifique la configuración de conexión.');
        }

        if (! $disbursement?->FECHA_DESEMBOLSO) {
            return null;
        }

        return Carbon::parse($disbursement->FECHA_DESEMBOLSO)->format('Y-m-d');
    }

    private function savingsMovementsFor(string $codigo, ?string $desde, ?string $hasta): Collection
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
                    'fecha_movimiento' => $movement->FECHA_MOVIMIENTO instanceof \DateTimeInterface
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

    /**
     * @param  array{desde: ?string, hasta: ?string}  $range
     * @return array{cuenta: string, asociado: string, dpi: string, fecha_emision: string, fecha_desde: ?string, fecha_hasta: ?string, movimientos: Collection, resumen: array{cantidad_movimientos: int, saldo_actual: float|int}}
     */
    private function savingsPayload(string $codigo, array $range): array
    {
        $account = $this->savingsAccountFor($codigo);
        $movements = $this->savingsMovementsFor($codigo, $range['desde'], $range['hasta']);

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

    private function payload(string $codigo, Collection $pagos): array
    {
        $items = $pagos->map(function (object $pago): array {
            return [
                'fecha_pago' => $pago->FECHA_PAGO instanceof \DateTimeInterface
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
}
