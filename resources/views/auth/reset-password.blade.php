<x-layouts.guest titulo="Nueva contraseña">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email', $request->email) }}" required class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <label class="block text-sm">Nueva contraseña
            <input type="password" name="password" required autocomplete="new-password" class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <label class="block text-sm">Repetir contraseña
            <input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <button class="w-full rounded bg-slate-800 px-4 py-2 text-white">Guardar</button>
    </form>
</x-layouts.guest>
