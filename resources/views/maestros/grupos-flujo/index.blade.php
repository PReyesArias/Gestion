<x-layouts.app titulo="Plan de cuentas de flujo">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold">Plan de cuentas de flujo</h1>
        @can('maestros.editar')
            <a href="{{ route('maestros.grupos-flujo.create') }}" class="rounded bg-slate-800 px-3 py-2 text-sm text-white">Nuevo grupo</a>
        @endcan
    </div>

    <table class="w-full border bg-white text-sm">
        <thead class="bg-slate-100 text-left">
            <tr><th class="px-3 py-2">Código</th><th class="px-3 py-2">Grupo / cuenta</th><th class="px-3 py-2">Tipo</th><th class="px-3 py-2">Estado</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($grupos as $grupo)
                <tr class="border-t font-medium">
                    <td class="px-3 py-2">{{ $grupo->codigo }}</td>
                    <td class="px-3 py-2">{{ $grupo->nombre }}</td>
                    <td class="px-3 py-2">{{ ucfirst($grupo->tipo) }}</td>
                    <td class="px-3 py-2">{{ $grupo->activo ? 'Activo' : 'Inactivo' }}</td>
                    <td class="px-3 py-2 text-right">
                        @can('maestros.editar')
                            <a href="{{ route('maestros.grupos-flujo.edit', $grupo) }}" class="text-slate-600 underline">Editar</a>
                        @endcan
                    </td>
                </tr>
                @foreach ($grupo->cuentas as $cuenta)
                    <tr class="border-t text-slate-600">
                        <td class="px-3 py-1 pl-8">{{ $cuenta->codigo }}</td>
                        <td class="px-3 py-1 pl-8">{{ $cuenta->nombre }}</td>
                        <td></td>
                        <td class="px-3 py-1">{{ $cuenta->activo ? 'Activa' : 'Inactiva' }}</td>
                        <td></td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Aún no hay grupos.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.app>
