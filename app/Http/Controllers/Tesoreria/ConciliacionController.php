<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\CartolaLinea;
use App\Models\Comprobante;
use App\Models\Conciliacion;
use App\Models\CuentaBancaria;
use App\Models\CuentaFlujo;
use App\Models\Plantilla;
use App\Models\Tercero;
use App\Support\Monto;
use App\Tesoreria\ErrorTesoreria;
use App\Tesoreria\Tesoreria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla de conciliación: líneas de cartola pendientes de una cuenta y,
 * para cada una, registrar su comprobante o enlazar uno existente.
 */
class ConciliacionController extends Controller
{
    public function index(Request $request): View
    {
        $cuentas = CuentaBancaria::with('banco')->where('activa', true)->orderBy('nombre')->get();
        $cuentaId = $request->integer('cuenta') ?: $cuentas->first()?->id;

        $pendientes = CartolaLinea::pendientes()
            ->whereHas('cartola', fn ($q) => $q->where('cuenta_bancaria_id', $cuentaId)->where('anulada', false))
            ->orderBy('fecha')->orderBy('id')
            ->paginate(100)->withQueryString();

        return view('tesoreria.conciliacion.index', compact('cuentas', 'cuentaId', 'pendientes'));
    }

    public function linea(CartolaLinea $linea): View
    {
        $linea->load('cartola.cuentaBancaria.banco', 'conciliacion');
        $tipo = $linea->esCargo() ? 'pago' : 'cobro';

        // Comprobantes existentes que podrían corresponder: misma cuenta, tipo y monto, sin conciliar.
        $candidatos = Comprobante::with('tercero')
            ->where('cuenta_bancaria_id', $linea->cartola->cuenta_bancaria_id)
            ->where('tipo', $tipo)->where('anulado', false)
            ->where('monto', $linea->monto())
            ->whereDoesntHave('conciliacion')
            ->orderByRaw('ABS(DATEDIFF(fecha, ?))', [$linea->fecha->toDateString()])
            ->limit(10)->get();

        return view('tesoreria.conciliacion.linea', [
            'linea' => $linea,
            'tipo' => $tipo,
            'candidatos' => $candidatos,
            'cuentasFlujo' => CuentaFlujo::with('grupo')->where('activo', true)->orderBy('codigo')->get(),
            'terceros' => Tercero::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'rut']),
            'plantillas' => Plantilla::with('detalles')->where('activa', true)->where('tipo', $tipo)->orderBy('nombre')->get(),
        ]);
    }

    /** Registra un comprobante nuevo para la línea y la concilia, todo junto. */
    public function registrar(Request $request, CartolaLinea $linea, Tesoreria $tesoreria): RedirectResponse
    {
        $datos = $request->validate([
            'numero' => ['nullable', 'string', 'max:20'],
            'tercero_id' => ['nullable', 'integer'],
            'glosa' => ['nullable', 'string', 'max:200'],
            'detalle' => ['required', 'array', 'min:1'],
            'detalle.*.cuenta_flujo_id' => ['required', 'integer'],
            'detalle.*.monto' => ['required', 'numeric', 'gt:0'],
            'detalle.*.descripcion' => ['nullable', 'string', 'max:200'],
        ]);

        if ($datos['tercero_id'] ?? null) {
            Tercero::findOrFail($datos['tercero_id']); // de esta empresa
        }

        $linea->load('cartola');
        $total = array_sum(array_map(fn ($d) => Monto::aCentavos($d['monto']), $datos['detalle']));
        if ($total !== Monto::aCentavos($linea->monto())) {
            return back()->withInput()->withErrors(['detalle' => 'El detalle suma '.Monto::formato(Monto::desdeCentavos($total)).' y la línea es de '.Monto::formato($linea->monto()).'.']);
        }

        try {
            $tesoreria->crearComprobante([
                'tipo' => $linea->esCargo() ? 'pago' : 'cobro',
                'fecha' => $linea->fecha->toDateString(),
                'cuenta_bancaria_id' => $linea->cartola->cuenta_bancaria_id,
                'tercero_id' => $datos['tercero_id'] ?? null,
                'numero' => $datos['numero'] ?? null,
                'glosa' => $datos['glosa'] ?? $linea->glosa,
            ], array_values($datos['detalle']), $linea);
        } catch (ErrorTesoreria $e) {
            return back()->withInput()->withErrors(['detalle' => $e->getMessage()]);
        }

        return redirect()->route('tesoreria.conciliacion.index', ['cuenta' => $linea->cartola->cuenta_bancaria_id])
            ->with('ok', 'Comprobante registrado y conciliado.');
    }

    /** Concilia la línea con un comprobante que ya existía. */
    public function enlazar(Request $request, CartolaLinea $linea, Tesoreria $tesoreria): RedirectResponse
    {
        $comprobante = Comprobante::findOrFail($request->validate(['comprobante_id' => ['required', 'integer']])['comprobante_id']);

        try {
            $tesoreria->conciliar($linea, $comprobante);
        } catch (ErrorTesoreria $e) {
            return back()->withErrors(['comprobante_id' => $e->getMessage()]);
        }

        return redirect()->route('tesoreria.conciliacion.index', ['cuenta' => $comprobante->cuenta_bancaria_id])
            ->with('ok', 'Línea conciliada.');
    }

    public function deshacer(Conciliacion $conciliacion, Tesoreria $tesoreria): RedirectResponse
    {
        $tesoreria->desconciliar($conciliacion);

        return back()->with('ok', 'Conciliación deshecha. La línea y el comprobante quedaron pendientes.');
    }
}
