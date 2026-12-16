<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Microsoft\MicrosoftUser;
use Tests\TestCase;

class MicrosoftAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_web_and_receive_401_for_api(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));

        $this->get('/vimacoop/comprobantes/174382/pdf')
            ->assertRedirect(route('login'));

        $this->getJson('/api/asociados/buscar?criterio=1004360')
            ->assertUnauthorized();
    }

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Iniciar sesión con Microsoft 365');
    }

    public function test_first_system_user_becomes_active_administrator_and_logs_audit(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
            'services.microsoft.allowed_domains' => ['katoki.coop'],
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-001', 'Rony Tacatic', 'rony@katoki.coop', 'tenant-katoki-123');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'rony@katoki.coop')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('administrador'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_preauthorized_active_user_can_login_and_links_microsoft_id(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $existingAdmin = User::factory()->create(['email' => 'admin@katoki.coop']);
        $existingAdmin->assignRole('administrador');

        $preauthorizedUser = User::factory()->create([
            'name' => 'Colaborador Preautorizado',
            'email' => 'cajero@katoki.coop',
            'microsoft_id' => null,
            'is_active' => true,
        ]);
        $preauthorizedUser->assignRole('receptoria');

        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-pre', 'Cajero Katoki', 'cajero@katoki.coop', 'tenant-katoki-123');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($preauthorizedUser->fresh());
        $this->assertSame('ms-oid-pre', $preauthorizedUser->fresh()->microsoft_id);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $preauthorizedUser->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_unknown_microsoft_user_is_created_as_pending_and_blocked(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $existingAdmin = User::factory()->create(['email' => 'admin@katoki.coop']);
        $existingAdmin->assignRole('administrador');

        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-nuevo', 'Nuevo Empleado', 'nuevo@katoki.coop', 'tenant-katoki-123');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@katoki.coop',
            'microsoft_id' => 'ms-oid-nuevo',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_email' => 'nuevo@katoki.coop',
            'action' => 'auth.login_pending',
        ]);
    }

    public function test_microsoft_callback_rejects_unauthorized_tenant(): void
    {
        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-002', 'Usuario Externo', 'externo@otra.com', 'tenant-externo-999');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_email' => 'externo@otra.com',
            'action' => 'auth.login_blocked',
        ]);
    }

    public function test_microsoft_callback_rejects_disallowed_email_domain(): void
    {
        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'common',
            'services.microsoft.allowed_domains' => ['katoki.coop'],
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-003', 'Cuenta Personal', 'usuario@gmail.com', 'tenant-cualquiera');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error');

        $this->assertGuest();
    }

    public function test_microsoft_callback_rejects_inactive_user(): void
    {
        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
        ]);

        $inactiveUser = User::factory()->inactive()->create([
            'microsoft_id' => 'ms-oid-004',
            'email' => 'desactivado@katoki.coop',
        ]);

        $socialiteUser = $this->fakeMicrosoftUser('ms-oid-004', 'Usuario Desactivado', 'desactivado@katoki.coop', 'tenant-katoki-123');
        Socialite::fake('microsoft', $socialiteUser);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $inactiveUser->id,
            'action' => 'auth.login_blocked',
        ]);
    }

    public function test_active_middleware_logs_out_disabled_user(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->inactive()->create();
        $user->assignRole('administrador');

        $this->actingAs($user)
            ->getJson('/api/asociados/buscar?criterio=1004360')
            ->assertUnauthorized();

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.session_revoked',
        ]);
    }

    public function test_authenticated_user_can_logout_and_logs_audit(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }

    public function test_microsoft_redirect_uses_https_proxy_headers_when_served_through_tunnel(): void
    {
        config([
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'services.microsoft.tenant' => 'tenant-katoki-123',
            'services.microsoft.redirect' => '/auth/microsoft/callback',
        ]);

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo.trycloudflare.com',
        ])->get(route('auth.microsoft.redirect'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringContainsString(
            urlencode('https://demo.trycloudflare.com/auth/microsoft/callback'),
            $location,
        );
    }

    private function fakeMicrosoftUser(string $id, string $name, string $email, string $tenantId): MicrosoftUser
    {
        return (new MicrosoftUser)
            ->setRaw([
                'id' => $id,
                'displayName' => $name,
                'mail' => $email,
                'userPrincipalName' => $email,
                'tid' => $tenantId,
            ])
            ->map([
                'id' => $id,
                'name' => $name,
                'email' => $email,
            ]);
    }
}
