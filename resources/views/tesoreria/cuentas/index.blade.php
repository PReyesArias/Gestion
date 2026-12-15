<x-layouts.app titulo="Cuentas bancarias">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="titulo-pagina">Cuentas bancarias</h1>
        @can('tesoreria.editar')<a href="{{ route('tesoreria.cuentas.create') }}" class="btn btn-primario">Nueva cuenta</a>@endcan
    </div>
    <div class="tarjeta overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">Banco</th><th class="px-3 py-2">Número</th><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Formato de importación</th><th class="px-3 py-2 text-right">Cartolas</th><th class="px-3 py-2">Estado</th><th></th></tr></thead>
        <tbody>
            @forelse ($cuentas as $c)
                <tr class="border-t">
                    <td class="px-3 py-2">{{ $c->banco->nombre }}</td>
                    <td class="px-3 py-2">{{ $c->numero }}</td>
                    <td class="px-3 py-2">{{ $c->nombre }}</td>
                    <td class="px-3 py-2">{{ \App\Tesoreria\Importacion\ImportadorCartola::NOMBRES[$c->formato_importacion] ?? 'Sin importación' }}</td>
                    <td class="px-3 py-2 text-right">{{ $c->cartolas_count }}</td>
                    <td class="px-3 py-2"><span @class(['insignia', 'insignia-ok' => $c->activa, 'insignia-neutra' => ! $c->activa])>{{ $c->activa ? 'Activa' : 'Inactiva' }}</span></td>
                    <td class="px-3 py-2 text-right">@can('tesoreria.editar')<a href="{{ route('tesoreria.cuentas.edit', $c) }}" class="enlace">Editar</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">Aún no hay cuentas bancarias.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</x-layouts.app>
