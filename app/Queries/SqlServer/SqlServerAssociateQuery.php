<?php

namespace App\Queries\SqlServer;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SqlServerAssociateQuery
{
    public function findLegacyCode(string $codigoOracle, string $dpi): ?string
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

            abort(503, 'No fue posible consultar el sistema histórico. Verifique la configuración de conexión.');
        }

        return $associate ? (string) $associate->CODIGO_ASOCIADO : null;
    }
}
