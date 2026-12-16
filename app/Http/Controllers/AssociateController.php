<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchAssociateRequest;
use App\Queries\Oracle\OracleAssociateQuery;
use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerAssociateQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use App\Services\AuditLogger;
use App\Services\ProductMergeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        private readonly AuditLogger $audit,
    ) {}

    public function search(SearchAssociateRequest $request): JsonResponse
    {
        $criterio = $request->criterio();

        if (! $request->isCodeOrDpi()) {
            $searchResult = $this->oracleAssociate->searchByName($criterio);

            if ($searchResult['resultados'] === []) {
                $this->audit->log(
                    $request->user(),
                    'associates.search',
                    'search',
                    $criterio,
                    "Búsqueda sin resultados por nombre: {$criterio}",
                    ['criterio' => $criterio, 'tipo' => 'nombre', 'resultados' => 0],
                    $request,
                );

                abort(404, 'No se encontró ningún asociado con el nombre ingresado.');
            }

            if (count($searchResult['resultados']) > 1) {
                $this->audit->log(
                    $request->user(),
                    'associates.search',
                    'search',
                    $criterio,
                    "Búsqueda por nombre ({$criterio}): ".count($searchResult['resultados']).' coincidencias',
                    [
                        'criterio' => $criterio,
                        'tipo' => 'nombre',
                        'resultados' => count($searchResult['resultados']),
                        'hay_mas' => $searchResult['hay_mas'],
                    ],
                    $request,
                );

                return response()->json([
                    'asociado' => null,
                    'coincidencias' => $searchResult['resultados'],
                    'hay_mas_coincidencias' => $searchResult['hay_mas'],
                ]);
            }

            $associate = $searchResult['resultados'][0];
        } else {
            $associate = $this->oracleAssociate->findByCriteria($criterio);

            if (! $associate) {
                $this->audit->log(
                    $request->user(),
                    'associates.search',
                    'search',
                    $criterio,
                    "Búsqueda sin resultados por código/DPI: {$criterio}",
                    ['criterio' => $criterio, 'tipo' => 'codigo_dpi', 'resultados' => 0],
                    $request,
                );

                abort(404, 'No se encontró un asociado con el código o DPI ingresado.');
            }
        }

        $user = $request->user();
        $canViewCredits = $user?->can('credits.view') ?? false;
        $canViewSavings = $user?->can('savings.view') ?? false;

        $codigoAsociado = $associate['codigo_asociado'];
        $sqlServerCode = ($canViewCredits || $canViewSavings)
            ? $this->sqlServerAssociate->findLegacyCode($codigoAsociado, $associate['dpi'])
            : null;

        $oracleCredits = $canViewCredits
            ? $this->oracleCredits->forAssociate($codigoAsociado)
            : ['creditos' => collect(), 'error' => null];
        $sqlServerCredits = ($canViewCredits && $sqlServerCode !== null)
            ? $this->sqlServerCredits->forAssociate($sqlServerCode)
            : collect();

        $oracleSavings = $canViewSavings
            ? $this->oracleSavings->forAssociate($codigoAsociado)
            : ['cuentas' => collect(), 'error' => null];
        $sqlServerSavings = ($canViewSavings && $sqlServerCode !== null)
            ? $this->sqlServerSavings->forAssociate($sqlServerCode)
            : collect();

        $this->audit->log(
            $user,
            'associates.search',
            'associate',
            $codigoAsociado,
            "Consulta de asociado {$codigoAsociado} - {$associate['nombre_completo']}",
            [
                'criterio' => $criterio,
                'codigo_asociado' => $codigoAsociado,
                'nombre_completo' => $associate['nombre_completo'],
                'dpi' => $associate['dpi'],
                'incluyo_creditos' => $canViewCredits,
                'incluyo_ahorros' => $canViewSavings,
            ],
            $request,
        );

        return response()->json([
            'asociado' => $associate,
            'creditos' => $canViewCredits ? $this->merger->mergeCredits($oracleCredits['creditos'], $sqlServerCredits) : [],
            'credito_error' => $oracleCredits['error'],
            'ahorros' => $canViewSavings ? $this->merger->mergeSavingsAccounts($oracleSavings['cuentas'], $sqlServerSavings) : [],
            'vimacoop_error' => $oracleSavings['error'],
        ]);
    }

    public function credits(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);

        $this->audit->log(
            $request->user(),
            'credits.list_view',
            'associate',
            $codigo,
            "Consulta listado de créditos SQL Server para asociado {$codigo}",
            ['origen' => 'sqlsrv'],
            $request,
        );

        return response()->json([
            'asociado' => $codigo,
            'creditos' => $this->sqlServerCredits->forAssociate($codigo),
        ]);
    }

    public function vimacoop(Request $request, string $codigo): JsonResponse
    {
        $codigo = $this->validateCode($codigo);
        $vimacoop = $this->oracleSavings->forAssociate($codigo);

        if ($vimacoop['error'] !== null) {
            abort(503, $vimacoop['error']);
        }

        $this->audit->log(
            $request->user(),
            'savings.list_view',
            'associate',
            $codigo,
            "Consulta listado de cuentas Vimacoop para asociado {$codigo}",
            ['origen' => 'oracle'],
            $request,
        );

        return response()->json([
            'asociado' => $codigo,
            'cuentas_vimacoop' => $vimacoop['cuentas'],
        ]);
    }
}
