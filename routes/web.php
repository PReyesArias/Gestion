<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Maestros\CuentaFlujoController;
use App\Http\Controllers\Maestros\GrupoFlujoController;
use App\Http\Controllers\SeleccionEmpresaController;
use Illuminate\Support\Facades\Route;

/*
| Todas las rutas de la aplicación exigen sesión iniciada ('auth').
| Las que tocan datos de negocio exigen además empresa activa ('empresa')
| y un permiso ('can:...'). No existen endpoints abiertos.
| Las rutas de login, 2FA y recuperación de clave las registra Fortify.
*/

Route::redirect('/', '/inicio');

Route::middleware('auth')->group(function () {
    Route::get('/empresas/seleccionar', [SeleccionEmpresaController::class, 'index'])->name('empresas.seleccionar');
    Route::post('/empresas/seleccionar', [SeleccionEmpresaController::class, 'store'])->name('empresas.entrar');

    Route::middleware('empresa')->group(function () {
        Route::get('/inicio', InicioController::class)->name('inicio');

        Route::prefix('maestros')->name('maestros.')->group(function () {
            Route::middleware('can:maestros.ver')->group(function () {
                Route::get('grupos-flujo', [GrupoFlujoController::class, 'index'])->name('grupos-flujo.index');
            });

            Route::middleware('can:maestros.editar')->group(function () {
                Route::get('grupos-flujo/crear', [GrupoFlujoController::class, 'create'])->name('grupos-flujo.create');
                Route::post('grupos-flujo', [GrupoFlujoController::class, 'store'])->name('grupos-flujo.store');
                Route::get('grupos-flujo/{grupo}/editar', [GrupoFlujoController::class, 'edit'])->name('grupos-flujo.edit');
                Route::put('grupos-flujo/{grupo}', [GrupoFlujoController::class, 'update'])->name('grupos-flujo.update');
                Route::post('grupos-flujo/{grupo}/cuentas', [CuentaFlujoController::class, 'store'])->name('cuentas-flujo.store');
                Route::put('cuentas-flujo/{cuenta}', [CuentaFlujoController::class, 'update'])->name('cuentas-flujo.update');
            });
        });

        Route::get('/auditoria', AuditoriaController::class)->middleware('can:auditoria.ver')->name('auditoria');
    });
});
