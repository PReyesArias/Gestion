<?php

namespace App\Http\Controllers;

use App\Tenancy\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Elección de la empresa con la que se trabajará en la sesión.
 */
class SeleccionEmpresaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $empresas = $request->user()->empresasHabilitadas()->orderBy('razon_social')->get();

        // Con una sola empresa no hay nada que elegir.
        if ($empresas->count() === 1) {
            return $this->entrar($request, $empresas->first()->id);
        }

        return view('empresas.seleccionar', ['empresas' => $empresas]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['empresa_id' => ['required', 'integer']]);

        return $this->entrar($request, (int) $datos['empresa_id']);
    }

    private function entrar(Request $request, int $empresaId): RedirectResponse
    {
        if (! $request->user()->puedeEntrarA($empresaId)) {
            // Mismo mensaje exista o no la empresa: no se revela información.
            throw ValidationException::withMessages(['empresa_id' => 'No tienes acceso a esa empresa.']);
        }

        // Nueva sesión al cambiar de empresa: evita reutilizar datos de la anterior.
        $request->session()->regenerate();
        $request->session()->put('empresa_id', $empresaId);

        app(EmpresaActual::class)->con($empresaId, fn () => activity('accesos')
            ->causedBy($request->user())
            ->withProperties(['ip' => $request->ip()])
            ->log('Ingreso a la empresa'));

        return redirect()->intended(route('inicio'));
    }
}
