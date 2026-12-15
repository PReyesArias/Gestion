<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\Cartola;
use App\Models\CuentaBancaria;
use App\Tesoreria\ErrorTesoreria;
use App\Tesoreria\Importacion\ImportadorCartola;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CartolaController extends Controller
{
    public function index(Request $request): View
    {
        $cuentas = CuentaBancaria::with('banco')->orderBy('nombre')->get();
        $cuentaId = $request->integer('cuenta') ?: $cuentas->first()?->id;
        $anio = $request->integer('anio') ?: (int) now()->year;

        $cartolas = Cartola::query()
            ->where('cuenta_bancaria_id', $cuentaId)
            ->whereYear('fecha_inicio', $anio)
            ->withCount(['lineas', 'lineas as pendientes_count' => fn ($q) => $q->pendientes()])
            ->orderBy('fecha_inicio')->orderBy('numero')
            ->get();

        return view('tesoreria.cartolas.index', compact('cuentas', 'cuentaId', 'anio', 'cartolas'));
    }

    public function show(Cartola $cartola): View
    {
        $cartola->load(['cuentaBancaria.banco', 'lineas.conciliacion.comprobante']);

        return view('tesoreria.cartolas.show', ['cartola' => $cartola]);
    }

    public function importarForm(): View
    {
        return view('tesoreria.cartolas.importar', [
            'cuentas' => CuentaBancaria::with('banco')->where('activa', true)->orderBy('nombre')->get(),
            'formatos' => ImportadorCartola::NOMBRES,
        ]);
    }

    public function importar(Request $request, ImportadorCartola $importador): RedirectResponse
    {
        $datos = $request->validate([
            'cuenta_bancaria_id' => ['required', 'integer'],
            'formato' => ['required', Rule::in(array_keys(ImportadorCartola::LECTORES))],
            'archivo' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv'],
        ]);

        $cuenta = CuentaBancaria::findOrFail($datos['cuenta_bancaria_id']);

        try {
            $r = $importador->importar($cuenta, $request->file('archivo')->getRealPath(), $datos['formato'], $request->file('archivo')->getClientOriginalName());
        } catch (ErrorTesoreria $e) {
            return back()->withInput()->withErrors(['archivo' => $e->getMessage()]);
        }

        $mensaje = "Cartola N° {$r['cartola']->numero} importada con {$r['importados']} movimientos.";
        if ($r['omitidos']) {
            $mensaje .= " Se omitieron {$r['omitidos']} que ya estaban cargados.";
        }

        return redirect()->route('tesoreria.cartolas.show', $r['cartola'])->with('ok', $mensaje);
    }
}
