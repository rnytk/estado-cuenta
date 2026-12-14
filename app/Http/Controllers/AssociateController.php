<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchAssociateRequest;
use App\Queries\Oracle\OracleAssociateQuery;
use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerAssociateQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use App\Services\ProductMergeService;
use Illuminate\Http\JsonResponse;

class AssociateController extends Controller
{
    public function __construct(
        private readonly OracleAssociateQuery $oracleAssociate,
        private readonly SqlServerAssociateQuery $sqlServerAssociate,
        private readonly OracleCreditQuery $oracleCredits,
        private readonly SqlServerCreditQuery $sqlServerCredits,
        private readonly OracleSavingsQuery $oracleSavings,
        private readonly SqlServerSavingsQuery $sqlServerSavings,
        private readonly ProductMergeService $merger,
    ) {}

    public function search(SearchAssociateRequest $request): JsonResponse
    {
        $associate = $this->oracleAssociate->findByCriteria($request->criterio());

        if (! $associate) {
            abort(404, 'No se encontró un asociado con el código o DPI ingresado.');
        }

        $codigoAsociado = $associate['codigo_asociado'];
        $sqlServerCode = $this->sqlServerAssociate->findLegacyCode($codigoAsociado, $associate['dpi']);

        $oracleCredits = $this->oracleCredits->forAssociate($codigoAsociado);
        $sqlServerCredits = $sqlServerCode !== null
            ? $this->sqlServerCredits->forAssociate($sqlServerCode)
            : collect();

        $oracleSavings = $this->oracleSavings->forAssociate($codigoAsociado);
        $sqlServerSavings = $sqlServerCode !== null
            ? $this->sqlServerSavings->forAssociate($sqlServerCode)
            : collect();

        return response()->json([
            'asociado' => $associate,
            'creditos' => $this->merger->mergeCredits($oracleCredits['creditos'], $sqlServerCredits),
            'credito_error' => $oracleCredits['error'],
            'ahorros' => $this->merger->mergeSavingsAccounts($oracleSavings['cuentas'], $sqlServerSavings),
            'vimacoop_error' => $oracleSavings['error'],
        ]);
    }

    public function credits(string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);

        return response()->json([
            'asociado' => $codigo,
            'creditos' => $this->sqlServerCredits->forAssociate($codigo),
        ]);
    }

    public function vimacoop(string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);
        $vimacoop = $this->oracleSavings->forAssociate($codigo);

        if ($vimacoop['error'] !== null) {
            abort(503, $vimacoop['error']);
        }

        return response()->json([
            'asociado' => $codigo,
            'cuentas_vimacoop' => $vimacoop['cuentas'],
        ]);
    }
}
