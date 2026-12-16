<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use SocialiteProviders\Microsoft\Provider as MicrosoftProvider;
use Spatie\Permission\Models\Role;
use Throwable;

class MicrosoftAuthController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login', [
            'microsoftConfigured' => $this->isMicrosoftConfigured(),
        ]);
    }

    public function redirect(): RedirectResponse
    {
        if (! $this->isMicrosoftConfigured()) {
            return redirect()
                ->route('login')
                ->with('auth_error', 'La autenticación con Microsoft 365 aún no está configurada.');
        }

        return Socialite::driver('microsoft')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()
                ->route('login')
                ->with('auth_error', 'Microsoft 365 canceló o denegó el inicio de sesión.');
        }

        if (! $this->isMicrosoftConfigured()) {
            return redirect()
                ->route('login')
                ->with('auth_error', 'La autenticación con Microsoft 365 aún no está configurada.');
        }

        try {
            $driver = Socialite::driver('microsoft');
            $microsoftUser = $driver->user();
        } catch (InvalidStateException) {
            return redirect()
                ->route('login')
                ->with('auth_error', 'La sesión de autenticación expiró. Intenta iniciar sesión nuevamente.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('login')
                ->with('auth_error', 'No fue posible validar tu cuenta con Microsoft 365.');
        }

        $microsoftId = trim((string) $microsoftUser->getId());
        $email = $this->resolveEmail($microsoftUser);
        $name = trim((string) ($microsoftUser->getName() ?: $email));
        $tenantId = $this->resolveTenantId($driver, $microsoftUser);

        if ($microsoftId === '' || $email === '') {
            return redirect()
                ->route('login')
                ->with('auth_error', 'Microsoft 365 no devolvió un correo o identificador válido.');
        }

        if (! $this->isAllowedTenant($tenantId) || ! $this->isAllowedDomain($email)) {
            $this->audit->log(
                null,
                'auth.login_blocked',
                'user',
                $email,
                "Intento de ingreso desde organización o dominio no autorizado: {$email}",
                ['email' => $email, 'microsoft_id' => $microsoftId, 'tenant_id' => $tenantId],
                $request,
            );

            return redirect()
                ->route('login')
                ->with('auth_error', 'Tu cuenta no pertenece a la organización autorizada.');
        }

        $user = User::query()
            ->where('microsoft_id', $microsoftId)
            ->orWhere('email', $email)
            ->first();

        $isFirstSystemUser = false;

        if (! $user) {
            if (User::query()->count() === 0) {
                $user = new User;
                $user->is_active = true;
                $isFirstSystemUser = true;
            } else {
                $pendingUser = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'microsoft_id' => $microsoftId,
                    'microsoft_tenant_id' => $tenantId,
                    'is_active' => false,
                ]);

                $this->audit->log(
                    $pendingUser,
                    'auth.login_pending',
                    'user',
                    (string) $pendingUser->getKey(),
                    "Usuario registrado como pendiente de autorización: {$email}",
                    ['microsoft_id' => $microsoftId, 'tenant_id' => $tenantId],
                    $request,
                );

                return redirect()
                    ->route('login')
                    ->with('auth_error', 'Tu usuario fue registrado como pendiente de autorización. Solicita al administrador que active tu acceso.');
            }
        }

        if (! $user->is_active) {
            $this->audit->log(
                $user,
                'auth.login_blocked',
                'user',
                (string) $user->getKey(),
                "Intento de ingreso bloqueado (usuario desactivado): {$email}",
                ['microsoft_id' => $microsoftId, 'tenant_id' => $tenantId],
                $request,
            );

            return redirect()
                ->route('login')
                ->with('auth_error', 'Tu usuario se encuentra desactivado o pendiente de autorización. Contacta al administrador.');
        }

        $user->fill([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'microsoft_id' => $microsoftId,
            'microsoft_tenant_id' => $tenantId,
            'last_login_at' => now(),
        ]);
        $user->save();

        if ($isFirstSystemUser && Role::query()->where('name', 'administrador')->where('guard_name', 'web')->exists()) {
            $user->assignRole('administrador');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $this->audit->log(
            $user,
            'auth.login',
            'user',
            (string) $user->getKey(),
            "Inicio de sesión con Microsoft 365: {$user->email}",
            ['tenant_id' => $tenantId],
            $request,
        );

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user instanceof User) {
            $this->audit->log(
                $user,
                'auth.logout',
                'user',
                (string) $user->getKey(),
                "Cierre de sesión: {$user->email}",
                [],
                $request,
            );
        }

        return redirect()->route('login');
    }

    private function isMicrosoftConfigured(): bool
    {
        return filled(config('services.microsoft.client_id'))
            && filled(config('services.microsoft.client_secret'));
    }

    private function resolveEmail(SocialiteUser $microsoftUser): string
    {
        $raw = method_exists($microsoftUser, 'getRaw') ? $microsoftUser->getRaw() : [];
        $mail = is_array($raw) ? ($raw['mail'] ?? null) : null;

        return strtolower(trim((string) ($mail ?: $microsoftUser->getEmail() ?: '')));
    }

    private function resolveTenantId(object $driver, SocialiteUser $microsoftUser): ?string
    {
        $raw = method_exists($microsoftUser, 'getRaw') ? $microsoftUser->getRaw() : [];

        if (is_array($raw)) {
            $rawTenant = $raw['tid'] ?? ($raw['tenant']['id'] ?? null);

            if (is_string($rawTenant) && trim($rawTenant) !== '') {
                return trim($rawTenant);
            }
        }

        if (method_exists($driver, 'getClaims')) {
            $claims = $driver->getClaims();

            if (is_object($claims) && ! empty($claims->tid)) {
                return trim((string) $claims->tid);
            }
        }

        return null;
    }

    private function isAllowedTenant(?string $tenantId): bool
    {
        $configuredTenant = strtolower(trim((string) config('services.microsoft.tenant', 'common')));

        if ($configuredTenant === 'organizations' && $tenantId === MicrosoftProvider::MS_ENTRA_CONSUMER_TENANT_ID) {
            return false;
        }

        if ($configuredTenant !== '' && ! in_array($configuredTenant, ['common', 'organizations', 'consumers'], true)) {
            if ($tenantId !== null && strcasecmp($tenantId, $configuredTenant) !== 0) {
                return false;
            }
        }

        return true;
    }

    private function isAllowedDomain(string $email): bool
    {
        $allowedDomains = config('services.microsoft.allowed_domains', []);

        if (! is_array($allowedDomains) || $allowedDomains === []) {
            return true;
        }

        $domain = strtolower((string) strrchr($email, '@'));
        $domain = ltrim($domain, '@');

        return $domain !== '' && in_array($domain, $allowedDomains, true);
    }
}
