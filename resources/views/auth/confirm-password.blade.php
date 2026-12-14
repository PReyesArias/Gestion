<x-layouts.guest titulo="Confirmar contraseña">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Por seguridad, confirma tu contraseña para continuar.</p>
        <label class="block text-sm">Contraseña
            <input type="password" name="password" required autocomplete="current-password" autofocus class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <button class="w-full rounded bg-slate-800 px-4 py-2 text-white">Confirmar</button>
    </form>
</x-layouts.guest>
