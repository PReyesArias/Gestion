<?php

namespace App\Http\Controllers\Maestros;

use App\Http\Controllers\Controller;
use App\Models\CuentaFlujo;
use App\Models\GrupoFlujo;
use App\Tenancy\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Plan de cuentas de flujo de caja: cuentas dentro de un grupo.
 */
class CuentaFlujoController extends Controller
{
    public function store(Request $request, GrupoFlujo $grupo, EmpresaActual $empresa): RedirectResponse
    {
        $grupo->cuentas()->create($this->validar($request, $empresa));

        return back()->with('ok', 'Cuenta agregada.');
    }

    public function update(Request $request, CuentaFlujo $cuenta, EmpresaActual $empresa): RedirectResponse
    {
        $cuenta->update($this->validar($request, $empresa, $cuenta));

        return back()->with('ok', 'Cuenta actualizada.');
    }

    private function validar(Request $request, EmpresaActual $empresa, ?CuentaFlujo $cuenta = null): array
    {
        return $request->validate([
            'codigo' => ['required', 'string', 'max:20',
                Rule::unique('cuentas_flujo')->where('empresa_id', $empresa->idObligatorio())->ignore($cuenta)],
            'nombre' => ['required', 'string', 'max:120'],
            'activo' => ['boolean'],
        ]) + ['activo' => $request->boolean('activo')];
    }
}
