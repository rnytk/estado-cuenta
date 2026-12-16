<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\Oracle\OracleAssociateQuery;
use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerAssociateQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class AssociateEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('administrador');

        $this->actingAs($user);
    }

    public function test_search_requires_valid_criterio(): void
    {
        $this->getJson('/api/asociados/buscar')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['criterio']);

        $this->getJson('/api/asociados/buscar?criterio=a')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['criterio']);

        $this->getJson('/api/asociados/buscar?criterio=---')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['criterio']);

        $this->getJson('/api/asociados/buscar?criterio=***')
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

    public function test_search_by_name_returns_404_when_no_matches_found(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('searchByName')
            ->once()
            ->with('Juan Perez')
            ->andReturn([
                'resultados' => [],
                'hay_mas' => false,
            ]);

        $this->getJson('/api/asociados/buscar?criterio=Juan%20Perez')
            ->assertNotFound()
            ->assertJsonPath('message', 'No se encontró ningún asociado con el nombre ingresado.');
    }

    public function test_search_by_name_loads_associate_directly_when_single_match_found(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('searchByName')
            ->once()
            ->with('Rony Tacatic')
            ->andReturn([
                'resultados' => [
                    [
                        'codigo_asociado' => '1004360',
                        'nombre_completo' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
                        'dpi' => '3065186270401',
                        'direccion' => 'ALDEA BOLA DE ORO',
                    ],
                ],
                'hay_mas' => false,
            ]);

        $this->mock(SqlServerAssociateQuery::class)
            ->shouldReceive('findLegacyCode')
            ->once()
            ->with('1004360', '3065186270401')
            ->andReturnNull();

        $this->mock(OracleCreditQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1004360')
            ->andReturn(['creditos' => collect(), 'error' => null]);

        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('forAssociate')
            ->once()
            ->with('1004360')
            ->andReturn(['cuentas' => collect(), 'error' => null]);

        $this->getJson('/api/asociados/buscar?criterio=Rony%20%20Tacatic')
            ->assertOk()
            ->assertJsonPath('asociado.codigo_asociado', '1004360')
            ->assertJsonPath('asociado.nombre_completo', 'RONY ESTUARDO TACATIC VELÁSQUEZ')
            ->assertJsonMissingPath('coincidencias');
    }

    public function test_search_by_name_returns_candidates_when_multiple_matches_found(): void
    {
        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('searchByName')
            ->once()
            ->with('María López')
            ->andReturn([
                'resultados' => [
                    [
                        'codigo_asociado' => '1004360',
                        'nombre_completo' => 'MARÍA LÓPEZ PÉREZ',
                        'dpi' => '3065186270401',
                        'direccion' => 'TECPÁN',
                    ],
                    [
                        'codigo_asociado' => '1004361',
                        'nombre_completo' => 'MARÍA JOSÉ LÓPEZ',
                        'dpi' => '3065186270402',
                        'direccion' => 'CHIMALTENANGO',
                    ],
                ],
                'hay_mas' => true,
            ]);

        $this->getJson('/api/asociados/buscar?criterio=Mar%C3%ADa%20L%C3%B3pez')
            ->assertOk()
            ->assertJsonPath('asociado', null)
            ->assertJsonCount(2, 'coincidencias')
            ->assertJsonPath('coincidencias.0.codigo_asociado', '1004360')
            ->assertJsonPath('coincidencias.1.codigo_asociado', '1004361')
            ->assertJsonPath('hay_mas_coincidencias', true);
    }

    public function test_oracle_associate_query_normalizes_accents_and_limits_name_results(): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $sql, array $bindings): bool {
                $casePos = strpos($sql, 'CASE');
                $wherePos = strpos($sql, 'WHERE BASE.NOMBRE_BUSQUEDA');

                return $casePos !== false
                    && $wherePos !== false
                    && $casePos < $wherePos
                    && str_contains($sql, 'FETCH FIRST 3 ROWS ONLY')
                    && $bindings === [
                        'MARIA LOPEZ',
                        'MARIA LOPEZ%',
                        '% MARIA%',
                        '%MARIA%',
                        '%LOPEZ%',
                    ];
            })
            ->andReturn([
                (object) [
                    'codigo_asociado' => ' 1001 ',
                    'nombre_completo' => ' MARÍA LÓPEZ ',
                    'dpi' => ' 1234567890101 ',
                    'direccion_domicilio' => ' CENTRO ',
                ],
                (object) [
                    'codigo_asociado' => '1002',
                    'nombre_completo' => 'MARIA JOSE LOPEZ',
                    'dpi' => '1234567890102',
                    'direccion_domicilio' => '',
                ],
                (object) [
                    'codigo_asociado' => '1003',
                    'nombre_completo' => 'MARIA ELENA LOPEZ',
                    'dpi' => '1234567890103',
                    'direccion_domicilio' => '',
                ],
            ]);

        DB::shouldReceive('connection')
            ->once()
            ->with('oracle')
            ->andReturn($connection);

        $result = app(OracleAssociateQuery::class)->searchByName('  María   López ', 2);

        $this->assertTrue($result['hay_mas']);
        $this->assertCount(2, $result['resultados']);
        $this->assertSame('1001', $result['resultados'][0]['codigo_asociado']);
        $this->assertSame('MARÍA LÓPEZ', $result['resultados'][0]['nombre_completo']);
        $this->assertSame('1002', $result['resultados'][1]['codigo_asociado']);
    }

    public function test_search_requires_associates_search_permission(): void
    {
        $userWithoutPermissions = User::factory()->create();

        $this->actingAs($userWithoutPermissions)
            ->getJson('/api/asociados/buscar?criterio=1004360')
            ->assertForbidden();
    }

    public function test_search_only_returns_modules_allowed_by_user_permissions_and_logs_audit(): void
    {
        $savingsOnlyUser = User::factory()->create();
        $savingsOnlyUser->assignRole('ahorros');

        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('findByCriteria')
            ->once()
            ->with('1004360')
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
            ->andReturnNull();

        $this->mock(OracleCreditQuery::class)
            ->shouldNotReceive('forAssociate');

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

        $this->actingAs($savingsOnlyUser)
            ->getJson('/api/asociados/buscar?criterio=1004360')
            ->assertOk()
            ->assertJsonCount(0, 'creditos')
            ->assertJsonCount(1, 'ahorros');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $savingsOnlyUser->id,
            'action' => 'associates.search',
            'target_type' => 'associate',
            'target_id' => '1004360',
        ]);
    }

    public function test_search_returns_only_credits_when_user_lacks_savings_permission(): void
    {
        $creditsOnlyUser = User::factory()->create();
        $creditsOnlyUser->assignRole('creditos');

        $this->mock(OracleAssociateQuery::class)
            ->shouldReceive('findByCriteria')
            ->once()
            ->with('1004360')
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
            ->andReturnNull();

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

        $this->mock(OracleSavingsQuery::class)
            ->shouldNotReceive('forAssociate');

        $this->actingAs($creditsOnlyUser)
            ->getJson('/api/asociados/buscar?criterio=1004360')
            ->assertOk()
            ->assertJsonCount(1, 'creditos')
            ->assertJsonCount(0, 'ahorros');
    }
}
