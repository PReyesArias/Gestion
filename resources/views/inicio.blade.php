<x-layouts.app titulo="Inicio">
    <h1 class="text-2xl font-semibold">{{ $empresa->nombreVisible() }}</h1>
    <p class="text-sm text-slate-500">RUT {{ $empresa->rut }}</p>

    <div class="mt-6 rounded border bg-white p-4 text-sm text-slate-600">
        Fase 1: base común. El módulo de Tesorería se agrega en la Fase 2.
    </div>
</x-layouts.app>
