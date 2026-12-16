<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_non_admin_user_cannot_access_admin_endpoints(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('receptoria');

        $this->actingAs($operator)
            ->getJson('/api/admin/users')
            ->assertForbidden();

        $this->actingAs($operator)
            ->getJson('/api/admin/roles')
            ->assertForbidden();

        $this->actingAs($operator)
            ->getJson('/api/admin/audit-logs')
            ->assertForbidden();
    }

    public function test_admin_can_list_preauthorize_and_update_users_with_roles_and_direct_permissions(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Principal', 'email' => 'admin@katoki.coop']);
        $admin->assignRole('administrador');

        $this->actingAs($admin)
            ->postJson('/api/admin/users', [
                'name' => 'Maria Perez',
                'email' => 'MARIA@KATOKI.COOP',
                'is_active' => true,
                'role' => 'ahorros',
                'permissions' => ['credits.view'],
            ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'maria@katoki.coop')
            ->assertJsonPath('user.role', 'ahorros')
            ->assertJsonPath('user.direct_permissions.0', 'credits.view')
            ->assertJsonPath('user.has_microsoft_linked', false);

        $maria = User::query()->where('email', 'maria@katoki.coop')->firstOrFail();

        $this->assertTrue($maria->can('savings.view'));
        $this->assertTrue($maria->can('credits.view'));
        $this->assertFalse($maria->can('credits.download_pdf'));

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$maria->id}", [
                'name' => 'Maria Perez Actualizada',
                'is_active' => false,
                'role' => 'solo-consulta',
                'permissions' => [],
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Maria Perez Actualizada')
            ->assertJsonPath('user.is_active', false)
            ->assertJsonPath('user.role', 'solo-consulta');

        $this->actingAs($admin)
            ->getJson('/api/admin/users?status=inactive&search=maria')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.email', 'maria@katoki.coop');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_created',
            'target_id' => (string) $maria->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_updated',
            'target_id' => (string) $maria->id,
        ]);
    }

    public function test_admin_cannot_deactivate_self_or_remove_last_active_administrator(): void
    {
        $admin = User::factory()->create(['email' => 'admin@katoki.coop']);
        $admin->assignRole('administrador');

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'is_active' => false,
                'role' => 'administrador',
                'permissions' => [],
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'is_active' => true,
                'role' => 'ahorros',
                'permissions' => [],
            ])
            ->assertStatus(422);
    }

    public function test_admin_can_manage_roles_and_administrator_keeps_required_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $this->actingAs($admin)
            ->postJson('/api/admin/roles', [
                'name' => 'Auditor Interno',
                'permissions' => ['associates.search', 'credits.view', 'savings.view', 'audit.view'],
            ])
            ->assertCreated()
            ->assertJsonPath('role.name', 'auditor-interno')
            ->assertJsonCount(4, 'role.permissions');

        $customRole = Role::findByName('auditor-interno', 'web');

        $this->actingAs($admin)
            ->putJson("/api/admin/roles/{$customRole->id}", [
                'permissions' => ['associates.search', 'audit.view'],
            ])
            ->assertOk()
            ->assertJsonCount(2, 'role.permissions');

        $adminRole = Role::findByName('administrador', 'web');

        $this->actingAs($admin)
            ->putJson("/api/admin/roles/{$adminRole->id}", [
                'permissions' => ['associates.search'],
            ])
            ->assertStatus(422);
    }

    public function test_admin_can_filter_audit_logs(): void
    {
        $admin = User::factory()->create(['name' => 'Rony Admin', 'email' => 'rony@katoki.coop']);
        $admin->assignRole('administrador');

        $cajero = User::factory()->create(['name' => 'Cajero Uno', 'email' => 'cajero@katoki.coop']);
        $cajero->assignRole('receptoria');

        AuditLog::query()->create([
            'user_id' => $cajero->id,
            'user_name' => $cajero->name,
            'user_email' => $cajero->email,
            'action' => 'savings.receipt_reprint',
            'target_type' => 'receipt',
            'target_id' => '174382',
            'description' => 'Reimpresión de comprobante AG 107988',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDay(),
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'action' => 'credits.statement_download',
            'target_type' => 'credit',
            'target_id' => '10003694',
            'description' => 'Descarga PDF de estado de cuenta de crédito 10003694',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/audit-logs?action=savings.&user_id='.$cajero->id.'&search=174382')
            ->assertOk()
            ->assertJsonCount(1, 'logs.data')
            ->assertJsonPath('logs.data.0.action', 'savings.receipt_reprint')
            ->assertJsonPath('logs.data.0.target_id', '174382');

        $today = now()->format('Y-m-d');

        $this->actingAs($admin)
            ->getJson("/api/admin/audit-logs?desde={$today}&hasta={$today}")
            ->assertOk()
            ->assertJsonCount(1, 'logs.data')
            ->assertJsonPath('logs.data.0.action', 'credits.statement_download');
    }

    public function test_granular_admin_permissions_isolate_users_roles_and_audit_endpoints(): void
    {
        $auditor = User::factory()->create();
        $auditor->givePermissionTo('audit.view');

        $this->actingAs($auditor)
            ->getJson('/api/admin/audit-logs')
            ->assertOk();

        $this->actingAs($auditor)
            ->getJson('/api/admin/users')
            ->assertForbidden();

        $this->actingAs($auditor)
            ->getJson('/api/admin/roles')
            ->assertForbidden();
    }

    public function test_seeder_preauthorizes_configured_initial_admin_email(): void
    {
        config([
            'access.initial_admin_email' => 'rony.admin@katoki.coop',
            'access.initial_admin_name' => 'Rony Admin Inicial',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'rony.admin@katoki.coop')->firstOrFail();

        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasRole('administrador'));
        $this->assertSame('Rony Admin Inicial', $admin->name);
    }
}
