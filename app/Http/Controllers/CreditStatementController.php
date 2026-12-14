<?php

namespace App\Http\Controllers;

use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Services\StatementPdfService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CreditStatementController extends Controller
{
    public function __construct(
        private readonly SqlServerCreditQuery $sqlServerCredits,
        private readonly OracleCreditQuery $oracleCredits,
        private readonly StatementPdfService $pdfService,
    ) {}

    public function show(string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo, '/^[A-Za-z0-9-]+$/');

        return response()->json($this->sqlServerCredits->statement($codigo));
    }

    public function download(string $codigo): Response
    {
        $codigo = $this->validateCode($codigo, '/^[A-Za-z0-9-]+$/');
        $payload = $this->sqlServerCredits->statement($codigo);

        if ($payload['pagos']->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito.');
        }

        return $this->pdfService->download('pdf.estado-cuenta', $payload, "estado-cuenta-{$codigo}.pdf");
    }

    public function showOracle(string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);

        return response()->json($this->oracleCredits->statement($codigo));
    }

    public function downloadOracle(string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $payload = $this->oracleCredits->statement($codigo);

        if ($payload['pagos']->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito en Oracle.');
        }

        return $this->pdfService->download('pdf.estado-cuenta', $payload, "estado-cuenta-{$codigo}.pdf");
    }
}
