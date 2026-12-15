<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\GrupoFlujo;
use App\Support\Monto;
use App\Tenancy\EmpresaActual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Flujo de caja real por cuenta y mes: suma el detalle de los comprobantes
 * vigentes (cobros suman, pagos restan) y lo compara con el presupuesto.
 */
class FlujoCajaController extends Controller
{
    public function __invoke(Request $request, EmpresaActual $empresa): View
    {
        $anio = $request->integer('anio') ?: (int) now()->year;
        $empresaId = $empresa->idObligatorio();

        // Consulta agregada con parámetros; filtra por empresa de forma explícita
        // porque usa el constructor de consultas (sin modelos).
        $reales = DB::table('comprobante_detalles as d')
            ->join('comprobantes as c', 'c.id', '=', 'd.comprobante_id')
            ->where('d.empresa_id', $empresaId)->where('c.empresa_id', $empresaId)
            ->where('c.anulado', false)->where('d.anulado', false)
            ->whereYear('c.fecha', $anio)
            ->groupBy('d.cuenta_flujo_id', DB::raw('MONTH(c.fecha)'))
            ->selectRaw("d.cuenta_flujo_id, MONTH(c.fecha) as mes, SUM(CASE WHEN c.tipo = 'cobro' THEN d.monto ELSE -d.monto END) as total")
            ->get();

        $presupuesto = DB::table('presupuestos')
            ->where('empresa_id', $empresaId)->where('anio', $anio)->where('anulado', false)
            ->groupBy('cuenta_flujo_id')->selectRaw('cuenta_flujo_id, SUM(monto) as total')
            ->pluck('total', 'cuenta_flujo_id');

        $matriz = [];
        foreach ($reales as $r) {
            $matriz[$r->cuenta_flujo_id][$r->mes] = Monto::aCentavos($r->total);
        }

        $grupos = GrupoFlujo::with(['cuentas' => fn ($q) => $q->orderBy('codigo')])->orderBy('orden')->orderBy('codigo')->get();

        return view('tesoreria.flujo-caja', [
            'anio' => $anio,
            'grupos' => $grupos,
            'matriz' => $matriz,
            'presupuesto' => $presupuesto->map(fn ($v) => Monto::aCentavos($v)),
            'anios' => range((int) now()->year, 2020),
        ]);
    }
}
