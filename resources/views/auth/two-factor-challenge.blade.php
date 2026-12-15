<x-layouts.guest titulo="Verificación en dos pasos">
    <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">Código de tu aplicación de autenticación
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus class="mt-1 w-full campo">
        </label>
        <label class="block text-sm">o un código de recuperación
            <input type="text" name="recovery_code" autocomplete="one-time-code" class="mt-1 w-full campo">
        </label>
        <button class="btn btn-primario w-full">Verificar</button>
    </form>
</x-layouts.guest>
