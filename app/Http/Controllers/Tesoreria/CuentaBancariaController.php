<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\Banco;
use App\Models\CuentaBancaria;
use App\Tenancy\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CuentaBancariaController extends Controller
{
    public function index(): View
    {
        return view('tesoreria.cuentas.index', [
            'cuentas' => CuentaBancaria::with('banco')->withCount('cartolas')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new CuentaBancaria(['activa' => true, 'tipo' => 'corriente', 'moneda' => 'CLP', 'formato_importacion' => 'ninguno']));
    }

    public function store(Request $request, EmpresaActual $empresa): RedirectResponse
    {
        CuentaBancaria::create($this->validar($request, $empresa));

        return redirect()->route('tesoreria.cuentas.index')->with('ok', 'Cuenta bancaria creada.');
    }

    public function edit(CuentaBancaria $cuenta): View
    {
        return $this->formulario($cuenta);
    }

    public function update(Request $request, CuentaBancaria $cuenta, EmpresaActual $empresa): RedirectResponse
    {
        $cuenta->update($this->validar($request, $empresa, $cuenta));

        return redirect()->route('tesoreria.cuentas.index')->with('ok', 'Cuenta bancaria actualizada.');
    }

    private function formulario(CuentaBancaria $cuenta): View
    {
        return view('tesoreria.cuentas.form', [
            'cuenta' => $cuenta,
            'bancos' => Banco::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    private function validar(Request $request, EmpresaActual $empresa, ?CuentaBancaria $cuenta = null): array
    {
        return $request->validate([
            'banco_id' => ['required', Rule::exists('bancos', 'id')],
            'numero' => ['required', 'string', 'max:50',
                Rule::unique('cuentas_bancarias')->where('empresa_id', $empresa->idObligatorio())
                    ->where('banco_id', $request->integer('banco_id'))->ignore($cuenta)],
            'nombre' => ['nullable', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(['corriente', 'vista', 'ahorro', 'tarjeta', 'otra'])],
            'moneda' => ['required', Rule::in(['CLP', 'USD'])],
            'formato_importacion' => ['required', Rule::in(['ninguno', 'bci_cartola', 'bci_movimientos', 'santander', 'edenred'])],
        ]) + ['activa' => $request->boolean('activa')];
    }
}
