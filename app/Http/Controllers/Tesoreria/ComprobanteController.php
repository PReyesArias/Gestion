<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\CuentaBancaria;
use App\Tesoreria\ErrorTesoreria;
use App\Tesoreria\Tesoreria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComprobanteController extends Controller
{
    public function index(Request $request): View
    {
        $anio = $request->integer('anio') ?: (int) now()->year;
        $filtros = $request->only(['tipo', 'cuenta', 'estado']);

        $comprobantes = Comprobante::with(['tercero', 'cuentaBancaria.banco', 'conciliacion'])
            ->whereYear('fecha', $anio)
            ->when($filtros['tipo'] ?? null, fn ($q, $t) => $q->where('tipo', $t))
            ->when($filtros['cuenta'] ?? null, fn ($q, $c) => $q->where('cuenta_bancaria_id', $c))
            ->when(($filtros['estado'] ?? null) === 'anulados', fn ($q) => $q->where('anulado', true))
            ->when(($filtros['estado'] ?? null) === 'sin_conciliar', fn ($q) => $q->where('anulado', false)->whereDoesntHave('conciliacion'))
            ->orderByDesc('fecha')->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return view('tesoreria.comprobantes.index', [
            'comprobantes' => $comprobantes,
            'anio' => $anio,
            'filtros' => $filtros,
            'cuentas' => CuentaBancaria::with('banco')->orderBy('nombre')->get(),
        ]);
    }

    public function show(Comprobante $comprobante): View
    {
        $comprobante->load(['tercero', 'cuentaBancaria.banco', 'detalles.cuentaFlujo', 'conciliacion.linea.cartola']);

        return view('tesoreria.comprobantes.show', ['comprobante' => $comprobante]);
    }

    public function anular(Request $request, Comprobante $comprobante, Tesoreria $tesoreria): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:200']])['motivo'];

        try {
            $tesoreria->anularComprobante($comprobante, $motivo);
        } catch (ErrorTesoreria $e) {
            return back()->withErrors(['motivo' => $e->getMessage()]);
        }

        return back()->with('ok', 'Comprobante anulado.');
    }
}
