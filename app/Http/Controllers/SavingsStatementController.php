<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavingsDateRangeRequest;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use App\Services\StatementPdfService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SavingsStatementController extends Controller
{
    public function __construct(
        private readonly SqlServerSavingsQuery $sqlServerSavings,
        private readonly OracleSavingsQuery $oracleSavings,
        private readonly StatementPdfService $pdfService,
    ) {}

    public function show(SavingsDateRangeRequest $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);

        return response()->json($this->sqlServerSavings->statement($codigo, $request->dateRange()));
    }

    public function download(SavingsDateRangeRequest $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $payload = $this->sqlServerSavings->statement($codigo, $request->dateRange());

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos de ahorro para el rango seleccionado.');
        }

        return $this->pdfService->download('pdf.estado-cuenta-ahorro', $payload, "estado-cuenta-ahorro-{$codigo}.pdf");
    }

    public function showOracle(SavingsDateRangeRequest $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);

        return response()->json($this->oracleSavings->statement($codigo, $request->dateRange()));
    }

    public function downloadOracle(SavingsDateRangeRequest $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $payload = $this->oracleSavings->statement($codigo, $request->dateRange());

        if ($payload['movimientos']->isEmpty()) {
            abort(404, 'No se encontraron movimientos en Vimacoop para el rango seleccionado.');
        }

        return $this->pdfService->download('pdf.estado-cuenta-vimacoop', $payload, "estado-cuenta-vimacoop-{$codigo}.pdf");
    }

    public function reprintReceipt(string $codigoMovimiento): Response
    {
        $codigoMovimiento = $this->validateCode($codigoMovimiento);
        $receipt = $this->oracleSavings->receipt($codigoMovimiento);

        return $this->pdfService->stream(
            'pdf.comprobante-vimacoop',
            $receipt,
            "comprobante-{$codigoMovimiento}.pdf",
            'a5',
            'landscape',
        );
    }
}
