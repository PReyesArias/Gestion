<x-layouts.app titulo="Conciliación">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="titulo-pagina">Conciliación</h1>
            <p class="text-sm text-gray-500">{{ $pendientes->total() }} movimientos pendientes en esta cuenta.</p>
        </div>
        <form class="text-sm">
            <select name="cuenta" class="campo" onchange="this.form.submit()">
                @foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected($cuentaId == $c->id)>{{ $c->nombreVisible() }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="tarjeta overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Glosa</th><th class="px-3 py-2">Referencia</th><th class="px-3 py-2 text-right">Cargo</th><th class="px-3 py-2 text-right">Abono</th><th></th></tr></thead>
        <tbody>
            @forelse ($pendientes as $l)
                <tr class="border-t">
                    <td class="whitespace-nowrap px-3 py-1.5">{{ $l->fecha->format('d-m-Y') }}</td>
                    <td class="px-3 py-1.5">{{ $l->glosa }}</td>
                    <td class="px-3 py-1.5">{{ $l->referencia }}</td>
                    <td class="px-3 py-1.5 text-right">{{ (float) $l->cargo ? pesos($l->cargo) : '' }}</td>
                    <td class="px-3 py-1.5 text-right">{{ (float) $l->abono ? pesos($l->abono) : '' }}</td>
                    <td class="px-3 py-1.5 text-right"><a href="{{ route('tesoreria.conciliacion.linea', $l) }}" class="btn-chico btn-primario">Conciliar</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">No hay movimientos pendientes en esta cuenta.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $pendientes->links() }}</div>
</x-layouts.app>
