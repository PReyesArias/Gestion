<x-layouts.guest titulo="Recuperar contraseña">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-gray-600">Te enviaremos un enlace para crear una nueva contraseña.</p>
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full campo">
        </label>
        <button class="btn btn-primario w-full">Enviar enlace</button>
    </form>
</x-layouts.guest>
