<?php

use App\Http\Controllers\AssociateController;
use App\Http\Controllers\CreditStatementController;
use App\Http\Controllers\SavingsStatementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('estado-cuenta');
});

Route::get('/api/asociados/buscar', [AssociateController::class, 'search'])
    ->name('asociados.buscar');

Route::get('/api/asociados/{codigo}/creditos', [AssociateController::class, 'credits'])
    ->where('codigo', '\d+')
    ->name('asociados.creditos');

Route::get('/api/asociados/{codigo}/cuentas-vimacoop', [AssociateController::class, 'vimacoop'])
    ->where('codigo', '\d+')
    ->name('asociados.vimacoop');

Route::get('/api/creditos/{codigo}/estado-cuenta', [CreditStatementController::class, 'show'])
    ->where('codigo', '[A-Za-z0-9-]+')
    ->name('estado-cuenta.show');

Route::get('/creditos/{codigo}/estado-cuenta.pdf', [CreditStatementController::class, 'download'])
    ->where('codigo', '[A-Za-z0-9-]+')
    ->name('estado-cuenta.download');

Route::get('/api/ahorros/{codigo}/estado-cuenta', [SavingsStatementController::class, 'show'])
    ->where('codigo', '\d+')
    ->name('ahorros.estado-cuenta.show');

Route::get('/ahorros/{codigo}/estado-cuenta.pdf', [SavingsStatementController::class, 'download'])
    ->where('codigo', '\d+')
    ->name('ahorros.estado-cuenta.download');

Route::get('/api/vimacoop/{codigo}/estado-cuenta', [SavingsStatementController::class, 'showOracle'])
    ->where('codigo', '\d+')
    ->name('vimacoop.estado-cuenta.show');

Route::get('/vimacoop/{codigo}/estado-cuenta.pdf', [SavingsStatementController::class, 'downloadOracle'])
    ->where('codigo', '\d+')
    ->name('vimacoop.estado-cuenta.download');

Route::get('/vimacoop/comprobantes/{codigoMovimiento}/pdf', [SavingsStatementController::class, 'reprintReceipt'])
    ->where('codigoMovimiento', '\d+')
    ->name('vimacoop.comprobantes.pdf');

Route::get('/api/vimacoop/creditos/{codigo}/estado-cuenta', [CreditStatementController::class, 'showOracle'])
    ->where('codigo', '\d+')
    ->name('vimacoop.creditos.estado-cuenta.show');

Route::get('/vimacoop/creditos/{codigo}/estado-cuenta.pdf', [CreditStatementController::class, 'downloadOracle'])
    ->where('codigo', '\d+')
    ->name('vimacoop.creditos.estado-cuenta.download');
