<x-layouts.guest titulo="Verificación en dos pasos">
    <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">Código de tu aplicación de autenticación
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <label class="block text-sm">o un código de recuperación
            <input type="text" name="recovery_code" autocomplete="one-time-code" class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <button class="w-full rounded bg-slate-800 px-4 py-2 text-white">Verificar</button>
    </form>
</x-layouts.guest>
