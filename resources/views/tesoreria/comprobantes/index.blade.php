<x-layouts.app titulo="Comprobantes">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <h1 class="titulo-pagina">Comprobantes de cobro y pago</h1>
        <form class="flex flex-wrap gap-2 text-sm">
            <select name="anio" class="campo">@foreach (range(now()->year, 2020) as $a)<option @selected($anio == $a)>{{ $a }}</option>@endforeach</select>
            <select name="tipo" class="campo"><option value="">Cobros y pagos</option><option value="cobro" @selected(($filtros['tipo'] ?? '') === 'cobro')>Cobros</option><option value="pago" @selected(($filtros['tipo'] ?? '') === 'pago')>Pagos</option></select>
            <select name="cuenta" class="campo"><option value="">Todas las cuentas</option>@foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected(($filtros['cuenta'] ?? '') == $c->id)>{{ $c->nombreVisible() }}</option>@endforeach</select>
            <select name="estado" class="campo"><option value="">Todos</option><option value="sin_conciliar" @selected(($filtros['estado'] ?? '') === 'sin_conciliar')>Sin conciliar</option><option value="anulados" @selected(($filtros['estado'] ?? '') === 'anulados')>Anulados</option></select>
            <button class="btn btn-secundario">Filtrar</button>
        </form>
    </div>
    <div class="tarjeta overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Tipo</th><th class="px-3 py-2">N°</th><th class="px-3 py-2">Cliente / proveedor</th><th class="px-3 py-2">Cuenta</th><th class="px-3 py-2 text-right">Monto</th><th class="px-3 py-2">Estado</th></tr></thead>
        <tbody>
            @forelse ($comprobantes as $c)
                <tr @class(['border-t', 'text-gray-400' => $c->anulado])>
                    <td class="whitespace-nowrap px-3 py-1.5"><a class="enlace" href="{{ route('tesoreria.comprobantes.show', $c) }}">{{ $c->fecha->format('d-m-Y') }}</a></td>
                    <td class="px-3 py-1.5">{{ ucfirst($c->tipo) }}</td>
                    <td class="px-3 py-1.5">{{ $c->numero }}</td>
                    <td class="px-3 py-1.5">{{ $c->tercero?->nombre }}</td>
                    <td class="px-3 py-1.5">{{ $c->cuentaBancaria->nombreVisible() }}</td>
                    <td class="px-3 py-1.5 text-right">{{ pesos($c->monto) }}</td>
                    <td class="px-3 py-1.5">
                        @if ($c->anulado)<span class="insignia insignia-error">Anulado</span>
                        @elseif ($c->conciliacion)<span class="insignia insignia-ok">Conciliado</span>
                        @else<span class="insignia insignia-alerta">Sin conciliar</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">Sin comprobantes con estos filtros.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $comprobantes->links() }}</div>
</x-layouts.app>
