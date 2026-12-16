<?php

namespace App\Http\Controllers;

use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Services\AuditLogger;
use App\Services\StatementPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CreditStatementController extends Controller
{
    public function __construct(
        private readonly SqlServerCreditQuery $sqlServerCredits,
        private readonly OracleCreditQuery $oracleCredits,
        private readonly StatementPdfService $pdfService,
        private readonly AuditLogger $audit,
    ) {}

    public function show(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo, '/^[A-Za-z0-9-]+$/');
        $payload = $this->sqlServerCredits->statement($codigo);

        $this->logCreditAction($request, 'credits.statement_view', $codigo, 'sqlsrv', $payload);

        return response()->json($payload);
    }

    public function download(Request $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo, '/^[A-Za-z0-9-]+$/');
        $payload = $this->sqlServerCredits->statement($codigo);

        if ($payload['pagos']->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito.');
        }

        $this->logCreditAction($request, 'credits.statement_download', $codigo, 'sqlsrv', $payload);

        return $this->pdfService->download('pdf.estado-cuenta', $payload, "estado-cuenta-{$codigo}.pdf");
    }

    public function showOracle(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);
        $payload = $this->oracleCredits->statement($codigo);

        $this->logCreditAction($request, 'credits.statement_view', $codigo, 'oracle', $payload);

        return response()->json($payload);
    }

    public function downloadOracle(Request $request, string $codigo): Response
    {
        $codigo = $this->validateCode($codigo);
        $payload = $this->oracleCredits->statement($codigo);

        if ($payload['pagos']->isEmpty()) {
            abort(404, 'No se encontraron pagos para este crédito en Vimacoop.');
        }

        $this->logCreditAction($request, 'credits.statement_download', $codigo, 'oracle', $payload);

        return $this->pdfService->download('pdf.estado-cuenta', $payload, "estado-cuenta-{$codigo}.pdf");
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function logCreditAction(Request $request, string $action, string $codigo, string $origin, array $payload): void
    {
        $label = $action === 'credits.statement_download' ? 'Descarga PDF de estado de cuenta de crédito' : 'Consulta de estado de cuenta de crédito';
        $originLabel = $origin === 'oracle' ? 'Vimacoop' : 'Histórico';

        $this->audit->log(
            $request->user(),
            $action,
            'credit',
            $codigo,
            "{$label} {$codigo} ({$originLabel})",
            [
                'origen' => $origin,
                'credito' => $codigo,
                'cliente' => $payload['cliente'] ?? null,
            ],
            $request,
        );
    }
}
