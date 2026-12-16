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

            abort(503, 'No fue posible consultar el sistema de asociados. Verifique la configuración de conexión.');
        }

        if (! $associate) {
            return null;
        }

        return $this->mapAssociateRow($associate);
    }

    /**
     * @return array{resultados: list<array{codigo_asociado: string, nombre_completo: string, dpi: string, direccion: string}>, hay_mas: bool}
     */
    public function searchByName(string $name, int $limit = 25): array
    {
        $safeLimit = max(1, min($limit, 50));
        $normalizedFull = $this->normalizeSearchText($name);
        $rawTokens = preg_split('/[\s,]+/u', $normalizedFull, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_slice($rawTokens, 0, 6));

        if ($tokens === []) {
            return ['resultados' => [], 'hay_mas' => false];
        }

        $escapedFull = $this->escapeLike($normalizedFull);
        $escapedFirstToken = $this->escapeLike($tokens[0]);

        $bindings = [
            $normalizedFull,
            $escapedFull.'%',
            '% '.$escapedFirstToken.'%',
        ];

        $conditions = [];

        foreach ($tokens as $token) {
            $conditions[] = "BASE.NOMBRE_BUSQUEDA LIKE ? ESCAPE '\\'";
            $bindings[] = '%'.$this->escapeLike($token).'%';
        }

        $whereClause = implode("\n                    AND ", $conditions);

        $fetchLimit = $safeLimit + 1;

        try {
            $rows = DB::connection('oracle')->select(<<<SQL
                SELECT
                    B.CODIGO_ASOCIADO,
                    B.DPI,
                    B.NOMBRE_COMPLETO,
                    NVL((
                        SELECT D.CALLE_PRINCIPAL
                        FROM PERS_DIRECCIONES D
                        WHERE D.CODIGO_PERSONA = B.CODIGO_ASOCIADO
                        ORDER BY D.PRINCIPAL DESC, D.ESTADO DESC, D.NUMERO_REGISTRO DESC
                        FETCH FIRST 1 ROW ONLY
                    ), '') AS DIRECCION_DOMICILIO
                FROM (
                    SELECT
                        BASE.CODIGO_ASOCIADO,
                        BASE.DPI,
                        BASE.NOMBRE_COMPLETO,
                        CASE
                            WHEN BASE.NOMBRE_BUSQUEDA = ? THEN 0
                            WHEN BASE.NOMBRE_BUSQUEDA LIKE ? ESCAPE '\\' THEN 1
                            WHEN ' ' || BASE.NOMBRE_BUSQUEDA LIKE ? ESCAPE '\\' THEN 2
                            ELSE 3
                        END AS ORDEN
                    FROM (
                        SELECT
                            T0.CODIGO_PERSONA AS CODIGO_ASOCIADO,
                            T0.NUMERO_IDENTIFICACION AS DPI,
                            TRIM(
                                CASE
                                    WHEN T0.CODIGO_TIPO_PERSONA = 2 THEN T2.RAZON_SOCIAL
                                    ELSE REGEXP_REPLACE(NVL(T1.NOMBRES, '') || ' ' || NVL(T1.APELLIDO_PATERNO, '') || ' ' || NVL(T1.APELLIDO_MATERNO, ''), ' +', ' ')
                                END
                            ) AS NOMBRE_COMPLETO,
                            TRANSLATE(
                                UPPER(
                                    TRIM(
                                        CASE
                                            WHEN T0.CODIGO_TIPO_PERSONA = 2 THEN NVL(T2.RAZON_SOCIAL, '')
                                            ELSE REGEXP_REPLACE(NVL(T1.NOMBRES, '') || ' ' || NVL(T1.APELLIDO_PATERNO, '') || ' ' || NVL(T1.APELLIDO_MATERNO, ''), ' +', ' ')
                                        END
                                    )
                                ),
                                'ÁÀÄÂÃÉÈËÊÍÌÏÎÓÒÖÔÕÚÙÜÛÑ',
                                'AAAAAEEEEIIIIOOOOOUUUUN'
                            ) AS NOMBRE_BUSQUEDA
                        FROM PERS_PERSONAS T0
                        LEFT JOIN PERS_PERSONAS_NATURALES T1 ON T1.CODIGO_PERSONA = T0.CODIGO_PERSONA
                        LEFT JOIN PERS_PERSONAS_NO_NATURALES T2 ON T2.CODIGO_PERSONA = T0.CODIGO_PERSONA
                    ) BASE
                    WHERE {$whereClause}
                    ORDER BY ORDEN ASC, BASE.NOMBRE_COMPLETO ASC, BASE.CODIGO_ASOCIADO ASC
                    FETCH FIRST {$fetchLimit} ROWS ONLY
                ) B
                ORDER BY B.ORDEN ASC, B.NOMBRE_COMPLETO ASC, B.CODIGO_ASOCIADO ASC
            SQL, $bindings);
        } catch (QueryException $exception) {
            report($exception);

            abort(503, 'No fue posible consultar el sistema de asociados. Verifique la configuración de conexión.');
        }

        $hasMore = count($rows) > $safeLimit;
        $slicedRows = array_slice($rows, 0, $safeLimit);

        return [
            'resultados' => array_map(fn (object $row): array => $this->mapAssociateRow($row), $slicedRows),
            'hay_mas' => $hasMore,
        ];
    }

    /**
     * @return array{codigo_asociado: string, nombre_completo: string, dpi: string, direccion: string}
     */
    private function mapAssociateRow(object $associate): array
    {
        return [
            'codigo_asociado' => trim((string) $associate->codigo_asociado),
            'nombre_completo' => trim((string) $associate->nombre_completo),
            'dpi' => trim((string) $associate->dpi),
            'direccion' => trim((string) $associate->direccion_domicilio),
        ];
    }

    private function normalizeSearchText(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
        $upper = mb_strtoupper($collapsed, 'UTF-8');

        return strtr($upper, [
            'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A', 'Ã' => 'A',
            'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
            'Ñ' => 'N',
        ]);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
