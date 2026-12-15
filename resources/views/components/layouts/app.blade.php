<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'Gestion' }} · Gestion</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    @php($empresaActual = app(\App\Tenancy\EmpresaActual::class)->empresa())
    <header class="border-b bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <nav class="flex items-center gap-5 text-sm">
                <a href="{{ route('inicio') }}" class="font-semibold">Gestion</a>
                @can('tesoreria.ver')
                    <a href="{{ route('tesoreria.cartolas.index') }}">Tesorería</a>
                @endcan
                @can('maestros.ver')
                    <a href="{{ route('maestros.grupos-flujo.index') }}">Plan de flujo</a>
                @endcan
                @can('auditoria.ver')
                    <a href="{{ route('auditoria') }}">Auditoría</a>
                @endcan
            </nav>
            <div class="flex items-center gap-4 text-sm">
                @if ($empresaActual)
                    <a href="{{ route('empresas.seleccionar') }}" class="rounded bg-slate-100 px-2 py-1" title="Cambiar de empresa">
                        {{ $empresaActual->nombreVisible() }}
                    </a>
                @endif
                <span>{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-slate-500 hover:text-slate-800">Salir</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @if (session('ok'))
            <div class="mb-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-green-800">{{ session('ok') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-2 text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
