<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EstablecerEmpresa;
use App\Tenancy\EmpresaNoSeleccionada;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [CabecerasSeguridad::class]);

        $middleware->alias([
            'empresa' => EstablecerEmpresa::class,
        ]);

        // La empresa activa debe fijarse ANTES de buscar modelos por el ID
        // de la URL; así un ID de otra empresa responde 404.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EstablecerEmpresa::class,
        );

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (EmpresaNoSeleccionada $e, Request $request) {
            if (! $request->expectsJson() && $request->user()) {
                return redirect()->route('empresas.seleccionar');
            }
        });
    })->create();
