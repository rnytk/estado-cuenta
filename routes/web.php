<?php

use App\Http\Controllers\EstadoCuentaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('estado-cuenta');
});

Route::get('/api/asociados/buscar', [EstadoCuentaController::class, 'findAssociate'])
    ->name('asociados.buscar');

Route::get('/api/asociados/{codigo}/creditos', [EstadoCuentaController::class, 'creditsForAssociate'])
    ->where('codigo', '\d+')
    ->name('asociados.creditos');

Route::get('/api/asociados/{codigo}/cuentas-vimacoop', [EstadoCuentaController::class, 'vimacoopForAssociate'])
    ->where('codigo', '\d+')
    ->name('asociados.vimacoop');

Route::get('/api/creditos/{codigo}/estado-cuenta', [EstadoCuentaController::class, 'show'])
    ->where('codigo', '[A-Za-z0-9-]+')
    ->name('estado-cuenta.show');

Route::get('/creditos/{codigo}/estado-cuenta.pdf', [EstadoCuentaController::class, 'download'])
    ->where('codigo', '[A-Za-z0-9-]+')
    ->name('estado-cuenta.download');

Route::get('/api/ahorros/{codigo}/estado-cuenta', [EstadoCuentaController::class, 'savingsStatement'])
    ->where('codigo', '\d+')
    ->name('ahorros.estado-cuenta.show');

Route::get('/ahorros/{codigo}/estado-cuenta.pdf', [EstadoCuentaController::class, 'downloadSavingsStatement'])
    ->where('codigo', '\d+')
    ->name('ahorros.estado-cuenta.download');

Route::get('/api/vimacoop/{codigo}/estado-cuenta', [EstadoCuentaController::class, 'vimacoopStatement'])
    ->where('codigo', '\d+')
    ->name('vimacoop.estado-cuenta.show');

Route::get('/vimacoop/{codigo}/estado-cuenta.pdf', [EstadoCuentaController::class, 'downloadVimacoopStatement'])
    ->where('codigo', '\d+')
    ->name('vimacoop.estado-cuenta.download');

Route::get('/api/vimacoop/creditos/{codigo}/estado-cuenta', [EstadoCuentaController::class, 'oracleCreditShow'])
    ->where('codigo', '\d+')
    ->name('vimacoop.creditos.estado-cuenta.show');

Route::get('/vimacoop/creditos/{codigo}/estado-cuenta.pdf', [EstadoCuentaController::class, 'oracleCreditDownload'])
    ->where('codigo', '\d+')
    ->name('vimacoop.creditos.estado-cuenta.download');
