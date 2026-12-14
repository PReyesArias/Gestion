<?php

namespace App\Http\Controllers\Maestros;

use App\Http\Controllers\Controller;
use App\Models\GrupoFlujo;
use App\Tenancy\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plan de cuentas de flujo de caja: grupos.
 *
 * No hay ningún filtro por empresa escrito aquí a propósito: lo aplica el
 * modelo (PerteneceAEmpresa). Un ID de otra empresa en la URL responde 404.
 */
class GrupoFlujoController extends Controller
{
    public function index(): View
    {
        return view('maestros.grupos-flujo.index', [
            'grupos' => GrupoFlujo::with('cuentas')->orderBy('tipo')->orderBy('orden')->orderBy('codigo')->get(),
        ]);
    }

    public function create(): View
    {
        return view('maestros.grupos-flujo.form', ['grupo' => new GrupoFlujo(['tipo' => 'egreso', 'activo' => true])]);
    }

    public function store(Request $request, EmpresaActual $empresa): RedirectResponse
    {
        $grupo = GrupoFlujo::create($this->validar($request, $empresa));

        return redirect()->route('maestros.grupos-flujo.edit', $grupo)->with('ok', 'Grupo creado.');
    }

    public function edit(GrupoFlujo $grupo): View
    {
        return view('maestros.grupos-flujo.form', ['grupo' => $grupo->load('cuentas')]);
    }

    public function update(Request $request, GrupoFlujo $grupo, EmpresaActual $empresa): RedirectResponse
    {
        $grupo->update($this->validar($request, $empresa, $grupo));

        return redirect()->route('maestros.grupos-flujo.edit', $grupo)->with('ok', 'Grupo actualizado.');
    }

    private function validar(Request $request, EmpresaActual $empresa, ?GrupoFlujo $grupo = null): array
    {
        return $request->validate([
            'codigo' => ['required', 'string', 'max:20',
                Rule::unique('grupos_flujo')->where('empresa_id', $empresa->idObligatorio())->ignore($grupo)],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(['ingreso', 'egreso'])],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'activo' => ['boolean'],
        ]) + ['activo' => $request->boolean('activo'), 'orden' => (int) $request->input('orden', 0)];
    }
}
