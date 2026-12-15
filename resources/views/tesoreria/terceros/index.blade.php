<x-layouts.app titulo="Clientes y proveedores">
    @include('tesoreria._menu')
    <div class="mb-4 flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Clientes y proveedores</h1>
        <form class="flex gap-2"><input name="q" value="{{ $buscar }}" placeholder="Buscar por nombre o RUT" class="rounded border px-2 py-1 text-sm"><button class="rounded border bg-white px-3 text-sm">Buscar</button></form>
        @can('tesoreria.editar')<a href="{{ route('tesoreria.terceros.create') }}" class="rounded bg-slate-800 px-3 py-2 text-sm text-white">Nuevo</a>@endcan
    </div>
    <table class="w-full border bg-white text-sm">
        <thead class="bg-slate-100 text-left"><tr><th class="px-3 py-2">RUT</th><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Tipo</th><th class="px-3 py-2">Correo</th><th></th></tr></thead>
        <tbody>
            @forelse ($terceros as $t)
                <tr class="border-t">
                    <td class="whitespace-nowrap px-3 py-2">{{ $t->rut }}</td>
                    <td class="px-3 py-2">{{ $t->nombre }}</td>
                    <td class="px-3 py-2 text-xs">{{ collect(['es_cliente' => 'Cliente', 'es_proveedor' => 'Proveedor', 'es_empleado' => 'Empleado', 'es_institucion' => 'Institución'])->filter(fn ($n, $k) => $t->$k)->implode(', ') }}</td>
                    <td class="px-3 py-2">{{ $t->email }}</td>
                    <td class="px-3 py-2 text-right">@can('tesoreria.editar')<a href="{{ route('tesoreria.terceros.edit', $t) }}" class="underline">Editar</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Sin resultados.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-4">{{ $terceros->links() }}</div>
</x-layouts.app>
