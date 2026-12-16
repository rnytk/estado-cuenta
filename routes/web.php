<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AssociateController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\CreditStatementController;
use App\Http\Controllers\SavingsStatementController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [MicrosoftAuthController::class, 'showLogin'])
    ->name('login');

Route::get('/auth/microsoft/redirect', [MicrosoftAuthController::class, 'redirect'])
    ->name('auth.microsoft.redirect');

Route::get('/auth/microsoft/callback', [MicrosoftAuthController::class, 'callback'])
    ->name('auth.microsoft.callback');

Route::post('/logout', [MicrosoftAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', function () {
        return view('estado-cuenta');
    })->name('home');

    Route::get('/api/asociados/buscar', [AssociateController::class, 'search'])
        ->middleware('can:associates.search')
        ->name('asociados.buscar');

    Route::get('/api/asociados/{codigo}/creditos', [AssociateController::class, 'credits'])
        ->middleware('can:credits.view')
        ->where('codigo', '\d+')
        ->name('asociados.creditos');

    Route::get('/api/asociados/{codigo}/cuentas-vimacoop', [AssociateController::class, 'vimacoop'])
        ->middleware('can:savings.view')
        ->where('codigo', '\d+')
        ->name('asociados.vimacoop');

    Route::get('/api/creditos/{codigo}/estado-cuenta', [CreditStatementController::class, 'show'])
        ->middleware('can:credits.view')
        ->where('codigo', '[A-Za-z0-9-]+')
        ->name('estado-cuenta.show');

    Route::get('/creditos/{codigo}/estado-cuenta.pdf', [CreditStatementController::class, 'download'])
        ->middleware(['can:credits.view', 'can:credits.download_pdf'])
        ->where('codigo', '[A-Za-z0-9-]+')
        ->name('estado-cuenta.download');

    Route::get('/api/ahorros/{codigo}/estado-cuenta', [SavingsStatementController::class, 'show'])
        ->middleware('can:savings.view')
        ->where('codigo', '\d+')
        ->name('ahorros.estado-cuenta.show');

    Route::get('/ahorros/{codigo}/estado-cuenta.pdf', [SavingsStatementController::class, 'download'])
        ->middleware(['can:savings.view', 'can:savings.download_pdf'])
        ->where('codigo', '\d+')
        ->name('ahorros.estado-cuenta.download');

    Route::get('/api/vimacoop/{codigo}/estado-cuenta', [SavingsStatementController::class, 'showOracle'])
        ->middleware('can:savings.view')
        ->where('codigo', '\d+')
        ->name('vimacoop.estado-cuenta.show');

    Route::get('/vimacoop/{codigo}/estado-cuenta.pdf', [SavingsStatementController::class, 'downloadOracle'])
        ->middleware(['can:savings.view', 'can:savings.download_pdf'])
        ->where('codigo', '\d+')
        ->name('vimacoop.estado-cuenta.download');

    Route::get('/vimacoop/comprobantes/{codigoMovimiento}/pdf', [SavingsStatementController::class, 'reprintReceipt'])
        ->middleware('can:savings.reprint_receipt')
        ->where('codigoMovimiento', '\d+')
        ->name('vimacoop.comprobantes.pdf');

    Route::get('/api/vimacoop/creditos/{codigo}/estado-cuenta', [CreditStatementController::class, 'showOracle'])
        ->middleware('can:credits.view')
        ->where('codigo', '\d+')
        ->name('vimacoop.creditos.estado-cuenta.show');

    Route::get('/vimacoop/creditos/{codigo}/estado-cuenta.pdf', [CreditStatementController::class, 'downloadOracle'])
        ->middleware(['can:credits.view', 'can:credits.download_pdf'])
        ->where('codigo', '\d+')
        ->name('vimacoop.creditos.estado-cuenta.download');

    Route::prefix('api/admin')->group(function (): void {
        Route::get('/users', [UserManagementController::class, 'index'])
            ->middleware('can:users.manage')
            ->name('admin.users.index');

        Route::post('/users', [UserManagementController::class, 'store'])
            ->middleware('can:users.manage')
            ->name('admin.users.store');

        Route::patch('/users/{user}', [UserManagementController::class, 'update'])
            ->middleware('can:users.manage')
            ->name('admin.users.update');

        Route::get('/roles', [RoleManagementController::class, 'index'])
            ->middleware('can:roles.manage')
            ->name('admin.roles.index');

        Route::post('/roles', [RoleManagementController::class, 'store'])
            ->middleware('can:roles.manage')
            ->name('admin.roles.store');

        Route::put('/roles/{role}', [RoleManagementController::class, 'update'])
            ->middleware('can:roles.manage')
            ->name('admin.roles.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('can:audit.view')
            ->name('admin.audit-logs.index');
    });
});
