<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión | Cooperativa Kato-Ki, R.L.</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-50 text-katoki-blue antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-katoki-forest/20 bg-katoki-blue text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
                <div class="flex items-center gap-3">
                    <img src="/images/logo-katoki-simbolo.png" alt="Cooperativa Kato-Ki, R.L." class="h-11 w-auto" />
                    <span>
                        <b class="block tracking-tight">CRÉDITOS Y AHORROS</b>
                        <small class="text-white/70">Portal de consulta histórica</small>
                    </span>
                </div>
                <span class="hidden rounded-full border border-katoki-lime/60 px-3 py-1 text-xs text-white sm:block">
                    Acceso restringido
                </span>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 items-center justify-center px-6 py-12">
            <section class="w-full max-w-md rounded-3xl bg-white p-8 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.28)] ring-1 ring-katoki-green/20">
                <p class="text-xs font-semibold tracking-[0.16em] text-katoki-green">AUTENTICACIÓN CORPORATIVA</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">
                    Iniciar sesión en el portal
                </h1>
                <p class="mt-2 text-sm leading-6 text-katoki-gray">
                    Ingresa con tu cuenta institucional de Microsoft 365 para consultar estados de cuenta y comprobantes.
                </p>

                @if (session('auth_error'))
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        {{ session('auth_error') }}
                    </div>
                @endif

                @if (! $microsoftConfigured)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
                        Falta configurar las credenciales de Microsoft 365 en el archivo <code>.env</code>
                        (<code>MICROSOFT_CLIENT_ID</code>, <code>MICROSOFT_CLIENT_SECRET</code> y <code>MICROSOFT_TENANT_ID</code>).
                    </div>
                @endif

                <div class="mt-6">
                    <a
                        href="{{ route('auth.microsoft.redirect') }}"
                        class="flex w-full items-center justify-center gap-3 rounded-xl bg-katoki-blue px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-katoki-blue/90 focus:outline-none focus:ring-4 focus:ring-katoki-lime/40"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 21 21" aria-hidden="true">
                            <rect x="1" y="1" width="9" height="9" fill="#F25022" />
                            <rect x="11" y="1" width="9" height="9" fill="#7FBA00" />
                            <rect x="1" y="11" width="9" height="9" fill="#00A4EF" />
                            <rect x="11" y="11" width="9" height="9" fill="#FFB900" />
                        </svg>
                        <span>Iniciar sesión con Microsoft 365</span>
                    </a>
                </div>

                <p class="mt-5 text-center text-xs text-katoki-gray">
                    Acceso exclusivo para personal autorizado de Cooperativa Kato-Ki, R.L.
                </p>
            </section>
        </main>
    </div>
</body>
</html>
