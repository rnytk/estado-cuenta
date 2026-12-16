<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavingsDateRangeRequest;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use App\Services\AuditLogger;
use App\Services\StatementPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SavingsStatementController extends Controller
{
    public function __construct(
        private readonly SqlServerSavingsQuery $sqlServerSavings,
        private readonly OracleSavingsQuery $oracleSavings,
        private readonly StatementPdfService $pdfService,
        private readonly AuditLogger $audit,
    ) {}

    public function show(SavingsDateRangeRequest $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);
        $range = $request->dateRange();
        $payload = $this->sqlServerSavings->statement($codigo, $range);

        $this->logSavingsAction($request, 'savings.statement_view', $codigo, 'sqlsrv', $range, $payload);

        return response()->json($payload);
    }

    public function download(SavingsDateRangeRequest $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $range = $request->dateRange();
        $payload = $this->sqlServerSavings->statement($codigo, $range);

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos de ahorro para el rango seleccionado.');
        }

        $this->logSavingsAction($request, 'savings.statement_download', $codigo, 'sqlsrv', $range, $payload);

        return $this->pdfService->download('pdf.estado-cuenta-ahorro', $payload, "estado-cuenta-ahorro-{$codigo}.pdf");
    }

    public function showOracle(SavingsDateRangeRequest $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);
        $range = $request->dateRange();
        $payload = $this->oracleSavings->statement($codigo, $range);

        $this->logSavingsAction($request, 'savings.statement_view', $codigo, 'oracle', $range, $payload);

        return response()->json($payload);
    }

    public function downloadOracle(SavingsDateRangeRequest $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $range = $request->dateRange();
        $payload = $this->oracleSavings->statement($codigo, $range);

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos en Vimacoop para el rango seleccionado.');
        }

        $this->logSavingsAction($request, 'savings.statement_download', $codigo, 'oracle', $range, $payload);

        return $this->pdfService->download('pdf.estado-cuenta-vimacoop', $payload, "estado-cuenta-vimacoop-{$codigo}.pdf");
    }

    public function reprintReceipt(Request $request, string $codigoMovimiento): Response
    {
        $codigoMovimiento = $this->validateCode($codigoMovimiento);
        $receipt = $this->oracleSavings->receipt($codigoMovimiento);

        $comprobante = $receipt['comprobante'] ?? null;
        $this->audit->log(
            $request->user(),
            'savings.receipt_reprint',
            'receipt',
            $codigoMovimiento,
            'Reimpresión de comprobante '.($comprobante ?: $codigoMovimiento)." (movimiento {$codigoMovimiento})",
            [
                'origen' => 'oracle',
                'codigo_movimiento' => $codigoMovimiento,
                'comprobante' => $comprobante,
                'codigo_cuenta' => $receipt['codigo_cuenta'] ?? null,
                'asociado' => $receipt['nombre'] ?? null,
                'total' => $receipt['total'] ?? null,
            ],
            $request,
        );

        return $this->pdfService->stream(
            'pdf.comprobante-vimacoop',
            $receipt,
            "comprobante-{$codigoMovimiento}.pdf",
            'a5',
            'landscape',
        );
    }

    /**
     * @param  array{desde: ?string, hasta: ?string}  $range
     * @param  array<string, mixed>  $payload
     */
    private function logSavingsAction(
        Request $request,
        string $action,
        string $codigo,
        string $origin,
        array $range,
        array $payload,
    ): void {
        $label = $action === 'savings.statement_download' ? 'Descarga PDF de estado de cuenta de ahorro' : 'Consulta de estado de cuenta de ahorro';
        $originLabel = $origin === 'oracle' ? 'Vimacoop' : 'Histórico';

        $this->audit->log(
            $request->user(),
            $action,
            'savings',
            $codigo,
            "{$label} {$codigo} ({$originLabel})",
            [
                'origen' => $origin,
                'cuenta' => $codigo,
                'asociado' => $payload['asociado'] ?? null,
                'desde' => $range['desde'],
                'hasta' => $range['hasta'],
            ],
            $request,
        );
    }
}
