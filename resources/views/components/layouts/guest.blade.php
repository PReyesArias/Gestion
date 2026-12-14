<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'Ingresar' }} · Gestion</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 text-slate-800">
    <div class="w-full max-w-sm rounded-lg border bg-white p-6 shadow-sm">
        <h1 class="mb-4 text-xl font-semibold">Gestion</h1>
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
