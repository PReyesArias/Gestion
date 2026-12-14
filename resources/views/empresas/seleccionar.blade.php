<x-layouts.guest titulo="Elegir empresa">
    @if ($empresas->isEmpty())
        <p class="text-sm">Tu usuario no tiene empresas asignadas. Pide acceso a un administrador.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button class="text-sm text-slate-500">Salir</button>
        </form>
    @else
        <form method="POST" action="{{ route('empresas.entrar') }}" class="space-y-3">
            @csrf
            <p class="text-sm text-slate-600">¿Con qué empresa vas a trabajar?</p>
            @foreach ($empresas as $empresa)
                <button name="empresa_id" value="{{ $empresa->id }}" class="block w-full rounded border px-4 py-3 text-left hover:bg-slate-50">
                    <span class="font-medium">{{ $empresa->nombreVisible() }}</span>
                    <span class="block text-xs text-slate-500">{{ $empresa->rut }}</span>
                </button>
            @endforeach
        </form>
    @endif
</x-layouts.guest>
