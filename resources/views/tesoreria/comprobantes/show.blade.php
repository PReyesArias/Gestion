<x-layouts.app titulo="Comprobante">
    @include('tesoreria._menu')
    <a href="{{ route('tesoreria.comprobantes.index', ['anio' => $comprobante->fecha->year]) }}" class="text-sm text-slate-500">&larr; Comprobantes</a>
    <h1 class="mt-2 text-xl font-semibold">{{ ucfirst($comprobante->tipo) }} {{ $comprobante->numero ?: '#'.$comprobante->id }} · {{ pesos($comprobante->monto) }}</h1>
    <p class="mb-4 text-sm text-slate-500">
        {{ $comprobante->fecha->format('d-m-Y') }} · {{ $comprobante->cuentaBancaria->nombreVisible() }} · {{ $comprobante->tercero?->nombre ?? 'Sin cliente/proveedor' }}
        @if ($comprobante->glosa) · {{ $comprobante->glosa }}@endif
        @if ($comprobante->legacy_id) · Migrado (tabla {{ $comprobante->legacy_anio }}, id {{ $comprobante->legacy_id }})@endif
    </p>

    @if ($comprobante->anulado)
        <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-2 text-red-800">Anulado{{ $comprobante->anulado_at ? ' el '.$comprobante->anulado_at->format('d-m-Y H:i') : '' }}: {{ $comprobante->motivo_anulacion }}</div>
    @endif

    <table class="w-full max-w-3xl border bg-white text-sm">
        <thead class="bg-slate-100 text-left"><tr><th class="px-3 py-2">Cuenta de flujo</th><th class="px-3 py-2">Descripción</th><th class="px-3 py-2 text-right">Monto</th></tr></thead>
        <tbody>
            @foreach ($comprobante->detalles as $d)
                <tr @class(['border-t', 'text-slate-400 line-through' => $d->anulado])>
                    <td class="px-3 py-1.5">{{ $d->cuentaFlujo->codigo }} · {{ $d->cuentaFlujo->nombre }}</td>
                    <td class="px-3 py-1.5">{{ $d->descripcion }}</td>
                    <td class="px-3 py-1.5 text-right">{{ pesos($d->monto) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-6 max-w-3xl rounded border bg-white p-4 text-sm">
        @if ($comprobante->conciliacion)
            Conciliado con el movimiento del {{ $comprobante->conciliacion->linea->fecha->format('d-m-Y') }} «{{ $comprobante->conciliacion->linea->glosa }}»
            (<a class="underline" href="{{ route('tesoreria.cartolas.show', $comprobante->conciliacion->linea->cartola) }}">cartola N° {{ $comprobante->conciliacion->linea->cartola->numero }}</a>).
            @can('tesoreria.conciliar')
                <form method="POST" action="{{ route('tesoreria.conciliacion.deshacer', $comprobante->conciliacion) }}" class="mt-2" onsubmit="return confirm('¿Deshacer esta conciliación?')">
                    @csrf @method('DELETE')
                    <button class="underline">Deshacer conciliación</button>
                </form>
            @endcan
        @elseif (! $comprobante->anulado)
            Sin conciliar.
        @endif
    </div>

    @if (! $comprobante->anulado)
        @can('tesoreria.editar')
            <form method="POST" action="{{ route('tesoreria.comprobantes.anular', $comprobante) }}" class="mt-6 flex max-w-3xl gap-2 text-sm">
                @csrf
                <input name="motivo" required maxlength="200" placeholder="Motivo de la anulación" class="flex-1 rounded border px-2 py-1">
                <button class="rounded border border-red-300 bg-white px-3 py-1 text-red-700">Anular comprobante</button>
            </form>
        @endcan
    @endif
</x-layouts.app>
