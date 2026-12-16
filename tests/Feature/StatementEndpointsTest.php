<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\Oracle\OracleCreditQuery;
use App\Queries\Oracle\OracleSavingsQuery;
use App\Queries\SqlServer\SqlServerCreditQuery;
use App\Queries\SqlServer\SqlServerSavingsQuery;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatementEndpointsTest extends TestCase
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

    public function test_savings_statement_validates_date_range_rules(): void
    {
        $this->getJson('/api/vimacoop/100125704/estado-cuenta?desde=2026-01-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['hasta']);

        $this->getJson('/api/vimacoop/100125704/estado-cuenta?desde=2026-05-10&hasta=2026-05-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['hasta']);
    }

    public function test_oracle_savings_statement_returns_json_and_downloads_pdf(): void
    {
        $payload = [
            'cuenta' => '100125704',
            'asociado' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
            'dpi' => '3065186270401',
            'direccion' => 'ALDEA BOLA DE ORO',
            'descripcion' => 'AHORRO CORRIENTE',
            'estado_ahorro' => 'A',
            'fecha_apertura' => '2026-02-26',
            'fecha_emision' => '11/12/2026 09:00',
            'fecha_desde' => null,
            'fecha_hasta' => null,
            'movimientos' => collect([
                [
                    'codigo_movimiento' => '275215',
                    'fecha_movimiento' => '2026-12-01',
                    'tipo' => 'N/C TRANS',
                    'comprobante' => 'CV 805',
                    'tipo_correlacional' => 2,
                    'observaciones' => 'Depósito de prueba',
                    'monto' => 100.0,
                    'saldo' => 100.0,
                ],
            ]),
            'resumen' => [
                'cantidad_movimientos' => 1,
                'saldo_actual' => 100.0,
            ],
        ];

        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('statement')
            ->twice()
            ->with('100125704', ['desde' => null, 'hasta' => null])
            ->andReturn($payload);

        $this->getJson('/api/vimacoop/100125704/estado-cuenta')
            ->assertOk()
            ->assertJsonPath('cuenta', '100125704')
            ->assertJsonPath('movimientos.0.tipo_correlacional', 2)
            ->assertJsonPath('resumen.saldo_actual', 100);

        $pdfResponse = $this->get('/vimacoop/100125704/estado-cuenta.pdf');

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_oracle_savings_pdf_returns_404_when_movements_are_empty(): void
    {
        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('100125704', ['desde' => null, 'hasta' => null])
            ->andReturn([
                'cuenta' => '100125704',
                'asociado' => 'RONY',
                'dpi' => '3065186270401',
                'direccion' => '',
                'descripcion' => 'AHORRO CORRIENTE',
                'estado_ahorro' => 'A',
                'fecha_apertura' => '2026-02-26',
                'fecha_emision' => '11/12/2026 09:00',
                'fecha_desde' => null,
                'fecha_hasta' => null,
                'movimientos' => collect(),
                'resumen' => ['cantidad_movimientos' => 0, 'saldo_actual' => 0],
            ]);

        $this->get('/vimacoop/100125704/estado-cuenta.pdf')
            ->assertNotFound();
    }

    public function test_oracle_credit_statement_returns_json_and_downloads_pdf(): void
    {
        $payload = [
            'credito' => '10003694',
            'cliente' => 'ERIK MACDONAL SOCOY SOCOY',
            'fecha_desembolso' => '2026-06-11',
            'monto_solicitado' => 71000.0,
            'fecha_emision' => '11/12/2026 09:00',
            'pagos' => collect([
                [
                    'fecha_pago' => '2026-11-13',
                    'numero_pago' => 1,
                    'pago_numero' => 'AG 101978',
                    'capital' => 680.35,
                    'interes' => 1969.65,
                    'mora' => 0.0,
                    'total_pago' => 2650.0,
                ],
            ]),
            'resumen' => [
                'cantidad_pagos' => 1,
                'total_pagado' => 2650.0,
                'capital' => 680.35,
                'interes' => 1969.65,
                'mora' => 0.0,
            ],
        ];

        $this->mock(OracleCreditQuery::class)
            ->shouldReceive('statement')
            ->twice()
            ->with('10003694')
            ->andReturn($payload);

        $this->getJson('/api/vimacoop/creditos/10003694/estado-cuenta')
            ->assertOk()
            ->assertJsonPath('credito', '10003694')
            ->assertJsonPath('resumen.total_pagado', 2650);

        $pdfResponse = $this->get('/vimacoop/creditos/10003694/estado-cuenta.pdf');

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_sql_server_credit_and_savings_endpoints_return_json(): void
    {
        $this->mock(SqlServerCreditQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('010003093')
            ->andReturn([
                'credito' => '010003093',
                'cliente' => 'CLIENTE HISTORICO',
                'fecha_desembolso' => '2024-01-10',
                'fecha_emision' => '11/12/2026 09:00',
                'pagos' => collect(),
                'resumen' => ['cantidad_pagos' => 0, 'total_pagado' => 0, 'capital' => 0, 'interes' => 0, 'mora' => 0],
            ]);

        $this->mock(SqlServerSavingsQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('0100038099', ['desde' => '2026-01-01', 'hasta' => '2026-01-31'])
            ->andReturn([
                'cuenta' => '0100038099',
                'asociado' => 'CLIENTE HISTORICO',
                'dpi' => '1234567890101',
                'direccion' => 'GUATEMALA',
                'estado_ahorro' => 'C',
                'fecha_apertura' => '2020-01-05',
                'fecha_emision' => '11/12/2026 09:00',
                'fecha_desde' => '2026-01-01',
                'fecha_hasta' => '2026-01-31',
                'movimientos' => collect(),
                'resumen' => ['cantidad_movimientos' => 0, 'saldo_actual' => 0],
            ]);

        $this->getJson('/api/creditos/010003093/estado-cuenta')
            ->assertOk()
            ->assertJsonPath('credito', '010003093');

        $this->getJson('/api/ahorros/0100038099/estado-cuenta?desde=2026-01-01&hasta=2026-01-31')
            ->assertOk()
            ->assertJsonPath('cuenta', '0100038099');
    }

    public function test_oracle_receipt_reprint_renders_pdf(): void
    {
        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('receipt')
            ->once()
            ->with('272679')
            ->andReturn([
                'codigo_movimiento' => '272679',
                'agencia_codigo' => '2',
                'agencia_nombre' => 'TECPAN',
                'agencia_direccion' => '3a. Calle 1-50, zona 2, Tecpán Guatemala, Chimaltenango.',
                'comprobante' => 'AG 107988',
                'codigo_transaccion' => '1 - RETIRO CON LIBRETA',
                'fecha_hora' => '13/12/2026 10:51:55 a. m.',
                'nombre' => 'SHINIC MICULAX MELANY LUCELY',
                'direccion' => '04 CL. 4-37 COLONIA LA CABAÑA',
                'codigo_cuenta' => '200024004',
                'destino' => '.',
                'efectivo' => 300.0,
                'cheque' => 0.0,
                'total' => 300.0,
                'total_letras' => 'TRESCIENTOS 00/100',
                'receptor_pagador' => 'MARIBELA MORALES GONZALEZ',
                'reimpreso_por' => 'PORTAL DE CONSULTA',
                'resolucion' => 'IGC-C-SALF-RESF-1641-2026',
                'fecha_resolucion' => '09/10/2026',
                'numero_inicial' => 100001,
                'numero_final' => 200000,
            ]);

        $response = $this->get('/vimacoop/comprobantes/272679/pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'savings.receipt_reprint',
            'target_type' => 'receipt',
            'target_id' => '272679',
        ]);
    }

    public function test_statement_downloads_and_reprints_enforce_granular_permissions(): void
    {
        $readOnlyUser = User::factory()->create();
        $readOnlyUser->assignRole('solo-consulta');

        $this->actingAs($readOnlyUser)
            ->get('/creditos/010003093/estado-cuenta.pdf')
            ->assertForbidden();

        $this->actingAs($readOnlyUser)
            ->get('/ahorros/0100125704/estado-cuenta.pdf')
            ->assertForbidden();

        $this->actingAs($readOnlyUser)
            ->get('/vimacoop/comprobantes/174382/pdf')
            ->assertForbidden();

        $this->mock(SqlServerCreditQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('010003093')
            ->andReturn([
                'credito' => '010003093',
                'cliente' => 'ASOCIADO DE PRUEBA',
                'fecha_desembolso' => '2026-01-10',
                'fecha_emision' => '16/12/2026 10:00',
                'pagos' => collect(),
                'resumen' => [
                    'cantidad_pagos' => 0,
                    'capital' => 0.0,
                    'interes' => 0.0,
                    'mora' => 0.0,
                    'total_pagado' => 0.0,
                ],
            ]);

        $this->actingAs($readOnlyUser)
            ->getJson('/api/creditos/010003093/estado-cuenta')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $readOnlyUser->id,
            'action' => 'credits.statement_view',
            'target_type' => 'credit',
            'target_id' => '010003093',
        ]);
    }

    public function test_oracle_credit_pdf_download_and_savings_pdf_download_log_audit_entries(): void
    {
        $this->mock(OracleCreditQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('10003694')
            ->andReturn([
                'credito' => '10003694',
                'cliente' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
                'fecha_desembolso' => '2026-06-11',
                'fecha_emision' => '16/12/2026 11:00',
                'pagos' => collect([
                    [
                        'numero_pago' => 1,
                        'fecha_pago' => '2026-07-11',
                        'pago_numero' => 'AG 1001',
                        'capital' => 500.0,
                        'interes' => 100.0,
                        'mora' => 0.0,
                        'total_pago' => 600.0,
                    ],
                ]),
                'resumen' => [
                    'cantidad_pagos' => 1,
                    'capital' => 500.0,
                    'interes' => 100.0,
                    'mora' => 0.0,
                    'total_pagado' => 600.0,
                ],
            ]);

        $this->get('/vimacoop/creditos/10003694/estado-cuenta.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'credits.statement_download',
            'target_type' => 'credit',
            'target_id' => '10003694',
            'description' => 'Descarga PDF de estado de cuenta de crédito 10003694 (Vimacoop)',
        ]);

        $this->mock(OracleSavingsQuery::class)
            ->shouldReceive('statement')
            ->once()
            ->with('100125704', ['desde' => '2026-01-01', 'hasta' => '2026-12-31'])
            ->andReturn([
                'cuenta' => '100125704',
                'asociado' => 'RONY ESTUARDO TACATIC VELÁSQUEZ',
                'dpi' => '3065186270401',
                'direccion' => 'ALDEA BOLA DE ORO',
                'descripcion' => 'AHORRO CORRIENTE',
                'estado_ahorro' => 'A',
                'fecha_apertura' => '2026-02-26',
                'fecha_emision' => '16/12/2026 11:00',
                'fecha_desde' => '2026-01-01',
                'fecha_hasta' => '2026-12-31',
                'movimientos' => collect([
                    [
                        'codigo_movimiento' => '275215',
                        'fecha_movimiento' => '2026-12-01',
                        'tipo' => 'N/C',
                        'comprobante' => 'CV 805',
                        'tipo_correlacional' => 1,
                        'observaciones' => 'Depósito',
                        'monto' => 100.0,
                        'saldo' => 100.0,
                    ],
                ]),
                'resumen' => [
                    'cantidad_movimientos' => 1,
                    'saldo_actual' => 100.0,
                ],
            ]);

        $this->get('/vimacoop/100125704/estado-cuenta.pdf?desde=2026-01-01&hasta=2026-12-31')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'savings.statement_download',
            'target_type' => 'savings',
            'target_id' => '100125704',
            'description' => 'Descarga PDF de estado de cuenta de ahorro 100125704 (Vimacoop)',
        ]);
    }
}
