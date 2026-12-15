<x-layouts.app titulo="Inicio">
    <div class="mb-6">
        <h1 class="titulo-pagina">{{ $empresa->nombreVisible() }}</h1>
        <p class="text-sm text-gray-500">RUT {{ $empresa->rut }}</p>
    </div>

    @isset($tesoreria)
        @php($centavos = fn (int $c) => pesos(\App\Support\Monto::desdeCentavos($c)))

        {{-- Indicadores --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 md:gap-6">
            <div class="tarjeta p-5 md:p-6">
                <p class="text-sm text-gray-500">Saldo en bancos (CLP)</p>
                <p class="mt-2 text-2xl font-bold text-gray-800">{{ pesos($tesoreria['saldo']) }}</p>
                <p class="mt-1 text-xs text-gray-400">Según la última cartola de cada cuenta activa</p>
            </div>
            <div class="tarjeta p-5 md:p-6">
                <p class="text-sm text-gray-500">Movimientos por conciliar</p>
                <p @class(['mt-2 text-2xl font-bold', 'text-warning-600' => $tesoreria['pendientes'] > 0, 'text-gray-800' => $tesoreria['pendientes'] === 0])>{{ number_format($tesoreria['pendientes'], 0, ',', '.') }}</p>
                @can('tesoreria.conciliar')
                    <a href="{{ route('tesoreria.conciliacion.index') }}" class="enlace mt-1 inline-block text-xs">Ir a conciliar</a>
                @endcan
            </div>
            <div class="tarjeta p-5 md:p-6">
                <p class="text-sm text-gray-500">Cobros de {{ $tesoreria['mes']['nombre'] }}</p>
                <p class="mt-2 text-2xl font-bold text-success-600">{{ $centavos($tesoreria['mes']['cobros']) }}</p>
                <p class="mt-1 text-xs text-gray-400">Comprobantes vigentes del mes</p>
            </div>
            <div class="tarjeta p-5 md:p-6">
                <p class="text-sm text-gray-500">Pagos de {{ $tesoreria['mes']['nombre'] }}</p>
                <p class="mt-2 text-2xl font-bold text-error-600">{{ $centavos($tesoreria['mes']['pagos']) }}</p>
                <p class="mt-1 text-xs text-gray-400">Comprobantes vigentes del mes</p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-5">
            {{-- Cobros y pagos por mes --}}
            <div class="tarjeta p-5 md:p-6 xl:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-800">Cobros y pagos</h2>
                    <div class="flex gap-4 text-xs text-gray-500">
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-500"></span>Cobros</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-200"></span>Pagos</span>
                    </div>
                </div>
                <p class="text-sm text-gray-500">Últimos 6 meses</p>
                <div class="mt-6 flex h-52 items-end justify-between gap-3">
                    @foreach ($tesoreria['meses'] as $m)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <div class="flex h-full w-full items-end justify-center gap-1">
                                <div class="w-1/3 max-w-4 rounded-t-md bg-brand-500" style="height: {{ round($m['cobros'] / $tesoreria['maximo'] * 100, 1) }}%" title="Cobros {{ $m['nombre'] }}: {{ $centavos($m['cobros']) }}"></div>
                                <div class="w-1/3 max-w-4 rounded-t-md bg-brand-200" style="height: {{ round($m['pagos'] / $tesoreria['maximo'] * 100, 1) }}%" title="Pagos {{ $m['nombre'] }}: {{ $centavos($m['pagos']) }}"></div>
                            </div>
                            <span class="text-xs text-gray-500">{{ $m['nombre'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Cuentas bancarias --}}
            <div class="tarjeta overflow-hidden xl:col-span-3">
                <div class="flex items-center justify-between px-5 pt-5 pb-4 md:px-6">
                    <h2 class="text-lg font-semibold text-gray-800">Cuentas bancarias</h2>
                    <a href="{{ route('tesoreria.cartolas.index') }}" class="btn-chico btn-secundario">Ver cartolas</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <thead class="text-left"><tr>
                            <th class="px-5 py-3 md:px-6">Cuenta</th>
                            <th class="px-3 py-3">Última cartola</th>
                            <th class="px-3 py-3 text-right">Saldo</th>
                            <th class="px-5 py-3 text-right md:px-6">Por conciliar</th>
                        </tr></thead>
                        <tbody>
                            @forelse ($tesoreria['cuentas'] as $c)
                                <tr class="border-t">
                                    <td class="px-5 py-3 md:px-6">
                                        <span class="font-medium text-gray-800">{{ $c['cuenta']->nombreVisible() }}</span>
                                        <span class="block text-xs text-gray-500">{{ $c['cuenta']->banco->nombre }} · {{ $c['cuenta']->moneda }}</span>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        @if ($c['ultima'])
                                            <a href="{{ route('tesoreria.cartolas.show', $c['ultima']) }}" class="enlace">N° {{ $c['ultima']->numero }}</a>
                                            <span class="block text-xs text-gray-500">al {{ $c['ultima']->fecha_fin->format('d-m-Y') }}</span>
                                        @else
                                            <span class="text-gray-400">Sin cartolas</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">{{ $c['ultima'] ? pesos($c['ultima']->saldo_final) : '' }}</td>
                                    <td class="px-5 py-3 text-right md:px-6">
                                        @if ($c['pendientes'] > 0)
                                            @can('tesoreria.conciliar')
                                                <a href="{{ route('tesoreria.conciliacion.index', ['cuenta' => $c['cuenta']->id]) }}" class="insignia insignia-alerta hover:underline">{{ $c['pendientes'] }}</a>
                                            @else
                                                <span class="insignia insignia-alerta">{{ $c['pendientes'] }}</span>
                                            @endcan
                                        @else
                                            <span class="insignia insignia-ok">Al día</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">Aún no hay cuentas bancarias activas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="tarjeta p-5 text-sm text-gray-600">Bienvenido. Usa el menú de la izquierda para moverte por el sistema.</div>
    @endisset
</x-layouts.app>
