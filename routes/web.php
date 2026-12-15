<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Maestros\CuentaFlujoController;
use App\Http\Controllers\Maestros\GrupoFlujoController;
use App\Http\Controllers\SeleccionEmpresaController;
use App\Http\Controllers\Tesoreria\CartolaController;
use App\Http\Controllers\Tesoreria\ComprobanteController;
use App\Http\Controllers\Tesoreria\ConciliacionController;
use App\Http\Controllers\Tesoreria\CuentaBancariaController;
use App\Http\Controllers\Tesoreria\FlujoCajaController;
use App\Http\Controllers\Tesoreria\TerceroController;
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

        Route::prefix('tesoreria')->name('tesoreria.')->group(function () {
            Route::middleware('can:tesoreria.ver')->group(function () {
                Route::get('cuentas', [CuentaBancariaController::class, 'index'])->name('cuentas.index');
                Route::get('terceros', [TerceroController::class, 'index'])->name('terceros.index');
                Route::get('cartolas', [CartolaController::class, 'index'])->name('cartolas.index');
                Route::get('cartolas/{cartola}', [CartolaController::class, 'show'])->whereNumber('cartola')->name('cartolas.show');
                Route::get('comprobantes', [ComprobanteController::class, 'index'])->name('comprobantes.index');
                Route::get('comprobantes/{comprobante}', [ComprobanteController::class, 'show'])->name('comprobantes.show');
                Route::get('flujo-caja', FlujoCajaController::class)->name('flujo-caja');
            });

            Route::middleware('can:tesoreria.editar')->group(function () {
                Route::get('cuentas/crear', [CuentaBancariaController::class, 'create'])->name('cuentas.create');
                Route::post('cuentas', [CuentaBancariaController::class, 'store'])->name('cuentas.store');
                Route::get('cuentas/{cuenta}/editar', [CuentaBancariaController::class, 'edit'])->name('cuentas.edit');
                Route::put('cuentas/{cuenta}', [CuentaBancariaController::class, 'update'])->name('cuentas.update');

                Route::get('terceros/crear', [TerceroController::class, 'create'])->name('terceros.create');
                Route::post('terceros', [TerceroController::class, 'store'])->name('terceros.store');
                Route::get('terceros/{tercero}/editar', [TerceroController::class, 'edit'])->name('terceros.edit');
                Route::put('terceros/{tercero}', [TerceroController::class, 'update'])->name('terceros.update');

                Route::get('cartolas/importar', [CartolaController::class, 'importarForm'])->name('cartolas.importar');
                Route::post('cartolas/importar', [CartolaController::class, 'importar'])->middleware('throttle:20,1')->name('cartolas.importar.store');

                Route::post('comprobantes/{comprobante}/anular', [ComprobanteController::class, 'anular'])->name('comprobantes.anular');
            });

            Route::middleware('can:tesoreria.conciliar')->group(function () {
                Route::get('conciliacion', [ConciliacionController::class, 'index'])->name('conciliacion.index');
                Route::get('conciliacion/lineas/{linea}', [ConciliacionController::class, 'linea'])->name('conciliacion.linea');
                Route::post('conciliacion/lineas/{linea}/registrar', [ConciliacionController::class, 'registrar'])->name('conciliacion.registrar');
                Route::post('conciliacion/lineas/{linea}/enlazar', [ConciliacionController::class, 'enlazar'])->name('conciliacion.enlazar');
                Route::delete('conciliacion/{conciliacion}', [ConciliacionController::class, 'deshacer'])->name('conciliacion.deshacer');
            });
        });

        Route::get('/auditoria', AuditoriaController::class)->middleware('can:auditoria.ver')->name('auditoria');
    });
});
