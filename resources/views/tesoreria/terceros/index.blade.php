<x-layouts.app titulo="Clientes y proveedores">
    <div class="mb-4 flex items-center justify-between gap-4">
        <h1 class="titulo-pagina">Clientes y proveedores</h1>
        <form class="flex gap-2"><input name="q" value="{{ $buscar }}" placeholder="Buscar por nombre o RUT" class="campo text-sm"><button class="btn btn-secundario">Buscar</button></form>
        @can('tesoreria.editar')<a href="{{ route('tesoreria.terceros.create') }}" class="btn btn-primario">Nuevo</a>@endcan
    </div>
    <div class="tarjeta overflow-x-auto"><table class="tabla">
        <thead class="text-left"><tr><th class="px-3 py-2">RUT</th><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Tipo</th><th class="px-3 py-2">Correo</th><th></th></tr></thead>
        <tbody>
            @forelse ($terceros as $t)
                <tr class="border-t">
                    <td class="whitespace-nowrap px-3 py-2">{{ $t->rut }}</td>
                    <td class="px-3 py-2">{{ $t->nombre }}</td>
                    <td class="px-3 py-2 text-xs">{{ collect(['es_cliente' => 'Cliente', 'es_proveedor' => 'Proveedor', 'es_empleado' => 'Empleado', 'es_institucion' => 'Institución'])->filter(fn ($n, $k) => $t->$k)->implode(', ') }}</td>
                    <td class="px-3 py-2">{{ $t->email }}</td>
                    <td class="px-3 py-2 text-right">@can('tesoreria.editar')<a href="{{ route('tesoreria.terceros.edit', $t) }}" class="enlace">Editar</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">Sin resultados.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $terceros->links() }}</div>
</x-layouts.app>
