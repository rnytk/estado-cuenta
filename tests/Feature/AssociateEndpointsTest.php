<?php

namespace Tests\Feature;

use App\Queries\Oracle\OracleAssociateQuery;
use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerAssociateQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use Tests\TestCase;

class AssociateEndpointsTest extends TestCase
{
    public function test_search_requires_valid_criterio(): void
    {
        $this->getJson('/api/asociados/buscar')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['criterio']);

        $this->getJson('/api/asociados/buscar?criterio=abc123')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['criterio']);
    }

    public function test_search_returns_404_when_associate_is_not_found_in_oracle(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('findByCriteria')
            ->once()
            ->with('9999999')
            ->andReturnNull();

        $this->getJson('/api/asociados/buscar?criterio=9999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'No se encontró un asociado con el código o DPI ingresado.');
    }

    public function test_search_returns_unified_products_when_associate_exists_in_both_databases(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('findByCriteria')
            ->once()
            ->with('3065186270401')
            ->andReturn([
                'codigo_asociado' => '1004360',
                'nombre_completo' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
                'dpi' => '3065186270401',
                'direccion' => 'ALDEA BOLA DE ORO',
            ]);

        $this->mock(SqlServerAssociateQuery::class)
            ->shouldReceive('findLegacyCode')
            ->once()
            ->with('1004360', '3065186270401')
            ->andReturn('01004360');

        $this->mock(OracleCreditQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1004360')
            ->andReturn([
                'creditos' => collect([
                    [
                        'codigo_credito' => '10003694',
                        'estado_credito' => 'V',
                        'fecha_credito' => '2026-06-11',
                        'monto_solicitado' => 71000.0,
                    ],
                ]),
                'error' => null,
            ]);

        $this->mock(SqlServerCreditQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('01004360')
            ->andReturn(collect([
                ['codigo_credito' => '010003694', 'estado_credito' => 'V'],
                ['codigo_credito' => '010003093', 'estado_credito' => 'C'],
            ]));

        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1004360')
            ->andReturn([
                'cuentas' => collect([
                    [
                        'numero' => 1,
                        'codigo_asociado' => '1004360',
                        'nombre_socio' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
                        'descripcion' => 'AHORRO CORRIENTE',
                        'estado_ahorro' => 'A',
                        'fecha_apertura' => '2026-02-26',
                        'numero_cuenta' => '100125704',
                    ],
                ]),
                'error' => null,
            ]);

        $this->mock(SqlServerSavingsQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('01004360')
            ->andReturn(collect([
                ['codigo_ahorro' => '0100125704', 'estado_ahorro' => 'A', 'tipo_cuenta' => 'AHORRO CORRIENTE'],
                ['codigo_ahorro' => '0100038099', 'estado_ahorro' => 'C', 'tipo_cuenta' => 'CUENTA RECEPTORA'],
            ]));

        $response = $this->getJson('/api/asociados/buscar?criterio=3065-18627-0401');

        $response->assertOk()
            ->assertJsonPath('asociado.codigo_asociado', '1004360')
            ->assertJsonCount(2, 'creditos')
            ->assertJsonPath('creditos.0.origen', 'oracle')
            ->assertJsonPath('creditos.1.codigo_credito', '010003093')
            ->assertJsonPath('creditos.1.origen', 'sqlsrv')
            ->assertJsonCount(2, 'ahorros')
            ->assertJsonPath('ahorros.0.codigo_ahorro', '100125704')
            ->assertJsonPath('ahorros.0.origen', 'oracle')
            ->assertJsonPath('ahorros.1.codigo_ahorro', '0100038099')
            ->assertJsonPath('ahorros.1.origen', 'sqlsrv');
    }

    public function test_search_returns_oracle_products_when_associate_is_missing_in_sql_server(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('findByCriteria')
            ->once()
            ->with('1009999')
            ->andReturn([
                'codigo_asociado' => '1009999',
                'nombre_completo' => 'ASOCIADO NUEVO',
                'dpi' => '1234567890101',
                'direccion' => 'GUATEMALA',
            ]);

        $this->mock(SqlServerAssociateQuery::class)
            ->shouldReceive('findLegacyCode')
            ->once()
            ->with('1009999', '1234567890101')
            ->andReturnNull();

        $this->mock(OracleCreditQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1009999')
            ->andReturn(['creditos' => collect(), 'error' => null]);

        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1009999')
            ->andReturn([
                'cuentas' => collect([
                    [
                        'numero' => 1,
                        'codigo_asociado' => '1009999',
                        'nombre_socio' => 'ASOCIADO NUEVO',
                        'descripcion' => 'AHORRO CORRIENTE',
                        'estado_ahorro' => 'A',
                        'fecha_apertura' => '2026-12-01',
                        'numero_cuenta' => '100999904',
                    ],
                ]),
                'error' => null,
            ]);

        $this->getJson('/api/asociados/buscar?criterio=1009999')
            ->assertOk()
            ->assertJsonPath('asociado.codigo_asociado', '1009999')
            ->assertJsonCount(0, 'creditos')
            ->assertJsonCount(1, 'ahorros')
            ->assertJsonPath('ahorros.0.codigo_ahorro', '100999904');
    }
}
