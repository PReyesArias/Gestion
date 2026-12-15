<?php

namespace App\Http\Controllers;

use App\Models\Cartola;
use App\Models\CartolaLinea;
use App\Models\Comprobante;
use App\Models\CuentaBancaria;
use App\Support\Monto;
use App\Tenancy\EmpresaActual;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Panel de inicio: resumen de Tesorería de la empresa activa.
 * Todas las consultas pasan por modelos con PerteneceAEmpresa.
 */
class InicioController extends Controller
{
    private const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    public function __invoke(Request $request, EmpresaActual $empresaActual): View
    {
        $datos = ['empresa' => $empresaActual->empresa()];

        if ($request->user()->can('tesoreria.ver')) {
            $datos['tesoreria'] = $this->resumenTesoreria();
        }

        return view('inicio', $datos);
    }

    private function resumenTesoreria(): array
    {
        $cuentas = CuentaBancaria::with('banco')->where('activa', true)->orderBy('nombre')->get()
            ->map(function (CuentaBancaria $cuenta) {
                $ultima = Cartola::where('cuenta_bancaria_id', $cuenta->id)->where('anulada', false)
                    ->orderByDesc('fecha_fin')->orderByDesc('numero')->first();

                return [
                    'cuenta' => $cuenta,
                    'ultima' => $ultima,
                    'pendientes' => CartolaLinea::pendientes()
                        ->whereHas('cartola', fn ($q) => $q->where('cuenta_bancaria_id', $cuenta->id)->where('anulada', false))
                        ->count(),
                ];
            });

        $saldoCentavos = $cuentas->filter(fn ($c) => $c['ultima'] && $c['cuenta']->moneda === 'CLP')
            ->sum(fn ($c) => Monto::aCentavos($c['ultima']->saldo_final));

        // Cobros y pagos vigentes de los últimos 6 meses, por mes.
        $desde = Carbon::now()->startOfMonth()->subMonths(5);
        $totales = Comprobante::where('anulado', false)->where('fecha', '>=', $desde->toDateString())
            ->selectRaw('YEAR(fecha) as anio, MONTH(fecha) as mes, tipo, SUM(monto) as total')
            ->groupBy('anio', 'mes', 'tipo')->get();

        $meses = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $desde->copy()->addMonths($i);
            $fila = fn (string $tipo) => Monto::aCentavos($totales->first(
                fn ($t) => (int) $t->anio === $m->year && (int) $t->mes === $m->month && $t->tipo === $tipo
            )?->total);
            $meses[] = ['nombre' => self::MESES[$m->month - 1], 'cobros' => $fila('cobro'), 'pagos' => $fila('pago')];
        }

        return [
            'cuentas' => $cuentas,
            'saldo' => Monto::desdeCentavos($saldoCentavos),
            'pendientes' => $cuentas->sum('pendientes'),
            'mes' => end($meses),
            'meses' => $meses,
            'maximo' => max(1, ...array_map(fn ($m) => max($m['cobros'], $m['pagos']), $meses)),
        ];
    }
}
