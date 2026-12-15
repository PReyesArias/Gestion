<x-layouts.app titulo="Cuentas bancarias">
    @include('tesoreria._menu')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold">Cuentas bancarias</h1>
        @can('tesoreria.editar')<a href="{{ route('tesoreria.cuentas.create') }}" class="rounded bg-slate-800 px-3 py-2 text-sm text-white">Nueva cuenta</a>@endcan
    </div>
    <table class="w-full border bg-white text-sm">
        <thead class="bg-slate-100 text-left"><tr><th class="px-3 py-2">Banco</th><th class="px-3 py-2">Número</th><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Formato de importación</th><th class="px-3 py-2 text-right">Cartolas</th><th class="px-3 py-2">Estado</th><th></th></tr></thead>
        <tbody>
            @forelse ($cuentas as $c)
                <tr class="border-t">
                    <td class="px-3 py-2">{{ $c->banco->nombre }}</td>
                    <td class="px-3 py-2">{{ $c->numero }}</td>
                    <td class="px-3 py-2">{{ $c->nombre }}</td>
                    <td class="px-3 py-2">{{ \App\Tesoreria\Importacion\ImportadorCartola::NOMBRES[$c->formato_importacion] ?? 'Sin importación' }}</td>
                    <td class="px-3 py-2 text-right">{{ $c->cartolas_count }}</td>
                    <td class="px-3 py-2">{{ $c->activa ? 'Activa' : 'Inactiva' }}</td>
                    <td class="px-3 py-2 text-right">@can('tesoreria.editar')<a href="{{ route('tesoreria.cuentas.edit', $c) }}" class="underline">Editar</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Aún no hay cuentas bancarias.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.app>
