<x-layouts.app titulo="Flujo de caja">
    @include('tesoreria._menu')
    @php($meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'])
    @php($fmt = fn ($c) => $c ? number_format($c / 100, 0, ',', '.') : '')
    <div class="mb-4 flex items-end justify-between">
        <div>
            <h1 class="text-xl font-semibold">Flujo de caja {{ $anio }}</h1>
            <p class="text-sm text-slate-500">Comprobantes vigentes por cuenta y mes. Cobros en positivo, pagos en negativo. Montos en pesos.</p>
        </div>
        <form><select name="anio" class="rounded border px-2 py-1 text-sm" onchange="this.form.submit()">@foreach ($anios as $a)<option @selected($anio == $a)>{{ $a }}</option>@endforeach</select></form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border bg-white text-xs">
            <thead class="bg-slate-100"><tr>
                <th class="sticky left-0 bg-slate-100 px-2 py-2 text-left">Cuenta</th>
                @foreach ($meses as $m)<th class="px-2 py-2 text-right">{{ $m }}</th>@endforeach
                <th class="px-2 py-2 text-right">Total</th><th class="px-2 py-2 text-right">Presupuesto</th><th class="px-2 py-2 text-right">Diferencia</th>
            </tr></thead>
            <tbody>
                @php($totalMes = array_fill(1, 12, 0))
                @foreach ($grupos as $g)
                    @php($filas = $g->cuentas->filter(fn ($c) => isset($matriz[$c->id]) || isset($presupuesto[$c->id])))
                    @continue($filas->isEmpty())
                    @php($grupoMes = array_fill(1, 12, 0))
                    <tr class="border-t bg-slate-50 font-semibold"><td class="sticky left-0 bg-slate-50 px-2 py-1.5" colspan="16">{{ $g->codigo }} · {{ $g->nombre }}</td></tr>
                    @foreach ($filas as $c)
                        @php($fila = $matriz[$c->id] ?? [])
                        @php($total = array_sum($fila))
                        @php($ppto = isset($presupuesto[$c->id]) ? ($c->tipo === 'ingreso' ? 1 : -1) * $presupuesto[$c->id] : null)
                        <tr class="border-t">
                            <td class="sticky left-0 bg-white px-2 py-1">{{ $c->codigo }} · {{ $c->nombre }}</td>
                            @for ($m = 1; $m <= 12; $m++)
                                @php($v = $fila[$m] ?? 0)
                                @php($grupoMes[$m] += $v)
                                <td @class(['px-2 py-1 text-right', 'text-red-700' => $v < 0])>{{ $fmt($v) }}</td>
                            @endfor
                            <td @class(['px-2 py-1 text-right font-medium', 'text-red-700' => $total < 0])>{{ $fmt($total) }}</td>
                            <td class="px-2 py-1 text-right text-slate-500">{{ $ppto !== null ? $fmt($ppto) : '' }}</td>
                            <td class="px-2 py-1 text-right text-slate-500">{{ $ppto !== null ? $fmt($total - $ppto) : '' }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t font-medium">
                        <td class="sticky left-0 bg-white px-2 py-1 text-right">Total {{ $g->nombre }}</td>
                        @for ($m = 1; $m <= 12; $m++)
                            @php($totalMes[$m] += $grupoMes[$m])
                            <td class="px-2 py-1 text-right">{{ $fmt($grupoMes[$m]) }}</td>
                        @endfor
                        <td class="px-2 py-1 text-right">{{ $fmt(array_sum($grupoMes)) }}</td><td></td><td></td>
                    </tr>
                @endforeach
                <tr class="border-t-2 bg-slate-100 font-semibold">
                    <td class="sticky left-0 bg-slate-100 px-2 py-2">Flujo neto</td>
                    @for ($m = 1; $m <= 12; $m++)<td @class(['px-2 py-2 text-right', 'text-red-700' => $totalMes[$m] < 0])>{{ $fmt($totalMes[$m]) }}</td>@endfor
                    <td class="px-2 py-2 text-right">{{ $fmt(array_sum($totalMes)) }}</td><td></td><td></td>
                </tr>
            </tbody>
        </table>
    </div>
</x-layouts.app>
