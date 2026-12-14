<x-layouts.guest titulo="Ingresar">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <label class="block text-sm">Contraseña
            <input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <button class="w-full rounded bg-slate-800 px-4 py-2 text-white">Ingresar</button>
        <a href="{{ route('password.request') }}" class="block text-center text-sm text-slate-500">¿Olvidaste tu contraseña?</a>
    </form>
</x-layouts.guest>
