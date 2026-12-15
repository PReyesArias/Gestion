<x-layouts.app titulo="Inicio">
    <h1 class="text-2xl font-semibold">{{ $empresa->nombreVisible() }}</h1>
    <p class="text-sm text-slate-500">RUT {{ $empresa->rut }}</p>

    <div class="mt-6 rounded border bg-white p-4 text-sm text-slate-600">
        @can('tesoreria.conciliar')
            <a href="{{ route('tesoreria.conciliacion.index') }}" class="underline">Ir a la conciliación bancaria</a>
        @else
            <a href="{{ route('tesoreria.cartolas.index') }}" class="underline">Ir a Tesorería</a>
        @endcan
    </div>
</x-layouts.app>
