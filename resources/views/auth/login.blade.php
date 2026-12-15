<x-layouts.guest titulo="Ingresar">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 w-full campo">
        </label>
        <label class="block text-sm">Contraseña
            <input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full campo">
        </label>
        <button class="btn btn-primario w-full">Ingresar</button>
        <a href="{{ route('password.request') }}" class="block text-center text-sm text-gray-500">¿Olvidaste tu contraseña?</a>
    </form>
</x-layouts.guest>
