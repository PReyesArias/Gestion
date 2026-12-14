<?php

namespace App\Http\Middleware;

use App\Tenancy\EmpresaActual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija la empresa activa de la petición.
 *
 * Se verifica en CADA petición (no solo al elegir la empresa) que el
 * usuario sigue activo y sigue teniendo acceso a esa empresa: si un
 * administrador le quita el acceso, deja de ver los datos de inmediato.
 *
 * Debe ejecutarse antes de SubstituteBindings (ver bootstrap/app.php) para
 * que la búsqueda de modelos por ID de la URL ya quede filtrada por empresa.
 */
class EstablecerEmpresa
{
    public function __construct(private EmpresaActual $empresaActual) {}

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario?->activo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $empresaId = $request->session()->get('empresa_id');

        if (! $empresaId || ! $usuario->puedeEntrarA($empresaId)) {
            $request->session()->forget('empresa_id');

            return redirect()->route('empresas.seleccionar');
        }

        $this->empresaActual->establecer((int) $empresaId);

        // Los roles se asignan por empresa: se descartan los que pudieran
        // estar cargados en memoria de otra empresa.
        $usuario->unsetRelation('roles')->unsetRelation('permissions');

        return $next($request);
    }
}
