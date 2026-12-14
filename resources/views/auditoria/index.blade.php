<x-layouts.app titulo="Auditoría">
    <h1 class="mb-4 text-xl font-semibold">Auditoría</h1>
    <table class="w-full border bg-white text-sm">
        <thead class="bg-slate-100 text-left">
            <tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Usuario</th><th class="px-3 py-2">Área</th><th class="px-3 py-2">Evento</th><th class="px-3 py-2">Cambios</th></tr>
        </thead>
        <tbody>
            @forelse ($eventos as $evento)
                <tr class="border-t align-top">
                    <td class="whitespace-nowrap px-3 py-2">{{ $evento->created_at->format('d-m-Y H:i') }}</td>
                    <td class="px-3 py-2">{{ $evento->causer?->name ?? 'Sistema' }}</td>
                    <td class="px-3 py-2">{{ $evento->log_name }}</td>
                    <td class="px-3 py-2">{{ $evento->description }}</td>
                    <td class="px-3 py-2 font-mono text-xs">{{ json_encode($evento->attribute_changes ?? $evento->properties, JSON_UNESCAPED_UNICODE) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Sin eventos.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-4">{{ $eventos->links() }}</div>
</x-layouts.app>
