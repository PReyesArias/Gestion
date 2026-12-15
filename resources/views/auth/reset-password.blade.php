<x-layouts.guest titulo="Nueva contraseña">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email', $request->email) }}" required class="mt-1 w-full campo">
        </label>
        <label class="block text-sm">Nueva contraseña
            <input type="password" name="password" required autocomplete="new-password" class="mt-1 w-full campo">
        </label>
        <label class="block text-sm">Repetir contraseña
            <input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1 w-full campo">
        </label>
        <button class="btn btn-primario w-full">Guardar</button>
    </form>
</x-layouts.guest>
