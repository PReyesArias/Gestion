<x-layouts.app titulo="Cartolas">
    @include('tesoreria._menu')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-xl font-semibold">Cartolas</h1>
        <form class="flex gap-2 text-sm">
            <select name="cuenta" class="rounded border px-2 py-1" onchange="this.form.submit()">
                @foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected($cuentaId == $c->id)>{{ $c->nombreVisible() }}</option>@endforeach
            </select>
            <select name="anio" class="rounded border px-2 py-1" onchange="this.form.submit()">
                @foreach (range(now()->year, 2020) as $a)<option @selected($anio == $a)>{{ $a }}</option>@endforeach
            </select>
        </form>
        @can('tesoreria.editar')<a href="{{ route('tesoreria.cartolas.importar') }}" class="rounded bg-slate-800 px-3 py-2 text-sm text-white">Importar cartola</a>@endcan
    </div>
    <table class="w-full border bg-white text-sm">
        <thead class="bg-slate-100 text-left"><tr>
            <th class="px-3 py-2">N°</th><th class="px-3 py-2">Periodo</th>
            <th class="px-3 py-2 text-right">Saldo inicial</th><th class="px-3 py-2 text-right">Abonos</th><th class="px-3 py-2 text-right">Cargos</th><th class="px-3 py-2 text-right">Saldo final</th>
            <th class="px-3 py-2 text-right">Líneas</th><th class="px-3 py-2 text-right">Pendientes</th><th class="px-3 py-2">Control</th>
        </tr></thead>
        <tbody>
            @forelse ($cartolas as $k)
                <tr @class(['border-t', 'text-slate-400 line-through' => $k->anulada])>
                    <td class="px-3 py-2"><a href="{{ route('tesoreria.cartolas.show', $k) }}" class="underline">{{ $k->numero }}</a></td>
                    <td class="whitespace-nowrap px-3 py-2">{{ $k->fecha_inicio->format('d-m-Y') }} a {{ $k->fecha_fin->format('d-m-Y') }}</td>
                    <td class="px-3 py-2 text-right">{{ pesos($k->saldo_inicial) }}</td>
                    <td class="px-3 py-2 text-right">{{ pesos($k->total_abonos) }}</td>
                    <td class="px-3 py-2 text-right">{{ pesos($k->total_cargos) }}</td>
                    <td class="px-3 py-2 text-right">{{ pesos($k->saldo_final) }}</td>
                    <td class="px-3 py-2 text-right">{{ $k->lineas_count }}</td>
                    <td class="px-3 py-2 text-right">{{ $k->pendientes_count ?: '' }}</td>
                    <td class="px-3 py-2">@unless ($k->cuadra())<span class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">No cuadra</span>@endunless</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-3 py-6 text-center text-slate-500">No hay cartolas de esta cuenta en {{ $anio }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.app>
