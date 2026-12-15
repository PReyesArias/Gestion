<x-layouts.app titulo="Cartola">
    <a href="{{ route('tesoreria.cartolas.index', ['cuenta' => $cartola->cuenta_bancaria_id, 'anio' => $cartola->fecha_inicio->year]) }}" class="text-sm text-gray-500">&larr; Cartolas</a>
    <h1 class="mt-2 titulo-pagina">Cartola N° {{ $cartola->numero }} · {{ $cartola->cuentaBancaria->nombreVisible() }}</h1>
    <p class="mb-4 text-sm text-gray-500">
        {{ $cartola->fecha_inicio->format('d-m-Y') }} a {{ $cartola->fecha_fin->format('d-m-Y') }} ·
        Saldo inicial {{ pesos($cartola->saldo_inicial) }} · Abonos {{ pesos($cartola->total_abonos) }} · Cargos {{ pesos($cartola->total_cargos) }} · Saldo final {{ pesos($cartola->saldo_final) }}
        @unless ($cartola->cuadra()) · <span class="text-warning-600">no cuadra</span>@endunless
        @if ($cartola->archivo_origen) · Origen: {{ $cartola->archivo_origen }}@endif
    </p>
    <div class="tarjeta overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Glosa</th><th class="px-3 py-2">Referencia</th><th class="px-3 py-2 text-right">Cargo</th><th class="px-3 py-2 text-right">Abono</th><th class="px-3 py-2 text-right">Saldo</th><th class="px-3 py-2">Comprobante</th></tr></thead>
        <tbody>
            @foreach ($cartola->lineas as $l)
                <tr @class(['border-t', 'text-gray-400 line-through' => $l->anulada])>
                    <td class="whitespace-nowrap px-3 py-1.5">{{ $l->fecha->format('d-m-Y') }}</td>
                    <td class="px-3 py-1.5">{{ $l->glosa }}</td>
                    <td class="px-3 py-1.5">{{ $l->referencia }}</td>
                    <td class="px-3 py-1.5 text-right">{{ (float) $l->cargo ? pesos($l->cargo) : '' }}</td>
                    <td class="px-3 py-1.5 text-right">{{ (float) $l->abono ? pesos($l->abono) : '' }}</td>
                    <td class="px-3 py-1.5 text-right">{{ $l->saldo !== null ? pesos($l->saldo) : '' }}</td>
                    <td class="px-3 py-1.5">
                        @if ($l->conciliacion)
                            <a href="{{ route('tesoreria.comprobantes.show', $l->conciliacion->comprobante) }}" class="enlace">{{ ucfirst($l->conciliacion->comprobante->tipo) }} {{ $l->conciliacion->comprobante->numero ?: '#'.$l->conciliacion->comprobante->id }}</a>
                        @elseif (! $l->anulada)
                            @can('tesoreria.conciliar')<a href="{{ route('tesoreria.conciliacion.linea', $l) }}" class="insignia insignia-alerta hover:underline">Conciliar</a>@else<span class="insignia insignia-alerta">Pendiente</span>@endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
</x-layouts.app>
