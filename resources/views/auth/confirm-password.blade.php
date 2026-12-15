<x-layouts.guest titulo="Confirmar contraseña">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-gray-600">Por seguridad, confirma tu contraseña para continuar.</p>
        <label class="block text-sm">Contraseña
            <input type="password" name="password" required autocomplete="current-password" autofocus class="mt-1 w-full campo">
        </label>
        <button class="btn btn-primario w-full">Confirmar</button>
    </form>
</x-layouts.guest>
