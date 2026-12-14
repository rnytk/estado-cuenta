<?php

namespace App\Queries\Oracle;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class OracleAssociateQuery
{
    /**
     * @return array{codigo_asociado: string, nombre_completo: string, dpi: string, direccion: string}|null
     */
    public function findByCriteria(string $criteria): ?array
    {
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
            return null;
        }

        return [
            'codigo_asociado' => trim((string) $associate->codigo_asociado),
            'nombre_completo' => trim((string) $associate->nombre_completo),
            'dpi' => trim((string) $associate->dpi),
            'direccion' => trim((string) $associate->direccion_domicilio),
        ];
    }
}
