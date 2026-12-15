<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'Ingresar' }} · Gestion</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-50 text-gray-800">
    <div class="w-full max-w-sm tarjeta p-8 shadow-theme-sm">
        <div class="mb-6 flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-lg bg-brand-500 text-lg font-bold text-white">G</span><span class="text-xl font-semibold text-gray-900">Gestion</span></div>
        @if (session('status'))
            <div class="mb-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded bg-red-50 px-3 py-2 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif
        {{ $slot }}
    </div>
</body>
</html>
