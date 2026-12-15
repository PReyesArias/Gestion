<x-layouts.app titulo="Comprobante">
    <a href="{{ route('tesoreria.comprobantes.index', ['anio' => $comprobante->fecha->year]) }}" class="text-sm text-gray-500">&larr; Comprobantes</a>
    <h1 class="mt-2 titulo-pagina">{{ ucfirst($comprobante->tipo) }} {{ $comprobante->numero ?: '#'.$comprobante->id }} · {{ pesos($comprobante->monto) }}</h1>
    <p class="mb-4 text-sm text-gray-500">
        {{ $comprobante->fecha->format('d-m-Y') }} · {{ $comprobante->cuentaBancaria->nombreVisible() }} · {{ $comprobante->tercero?->nombre ?? 'Sin cliente/proveedor' }}
        @if ($comprobante->glosa) · {{ $comprobante->glosa }}@endif
        @if ($comprobante->legacy_id) · Migrado (tabla {{ $comprobante->legacy_anio }}, id {{ $comprobante->legacy_id }})@endif
    </p>

    @if ($comprobante->anulado)
        <div class="mb-4 rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">Anulado{{ $comprobante->anulado_at ? ' el '.$comprobante->anulado_at->format('d-m-Y H:i') : '' }}: {{ $comprobante->motivo_anulacion }}</div>
    @endif

    <div class="tarjeta max-w-3xl overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">Cuenta de flujo</th><th class="px-3 py-2">Descripción</th><th class="px-3 py-2 text-right">Monto</th></tr></thead>
        <tbody>
            @foreach ($comprobante->detalles as $d)
                <tr @class(['border-t', 'text-gray-400 line-through' => $d->anulado])>
                    <td class="px-3 py-1.5">{{ $d->cuentaFlujo->codigo }} · {{ $d->cuentaFlujo->nombre }}</td>
                    <td class="px-3 py-1.5">{{ $d->descripcion }}</td>
                    <td class="px-3 py-1.5 text-right">{{ pesos($d->monto) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>

    <div class="mt-6 max-w-3xl tarjeta p-5 text-sm">
        @if ($comprobante->conciliacion)
            Conciliado con el movimiento del {{ $comprobante->conciliacion->linea->fecha->format('d-m-Y') }} «{{ $comprobante->conciliacion->linea->glosa }}»
            (<a class="enlace" href="{{ route('tesoreria.cartolas.show', $comprobante->conciliacion->linea->cartola) }}">cartola N° {{ $comprobante->conciliacion->linea->cartola->numero }}</a>).
            @can('tesoreria.conciliar')
                <form method="POST" action="{{ route('tesoreria.conciliacion.deshacer', $comprobante->conciliacion) }}" class="mt-2" onsubmit="return confirm('¿Deshacer esta conciliación?')">
                    @csrf @method('DELETE')
                    <button class="enlace">Deshacer conciliación</button>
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
                <input name="motivo" required maxlength="200" placeholder="Motivo de la anulación" class="flex-1 campo">
                <button class="btn btn-peligro">Anular comprobante</button>
            </form>
        @endcan
    @endif
</x-layouts.app>
