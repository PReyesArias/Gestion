<x-layouts.guest titulo="Recuperar contraseña">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Te enviaremos un enlace para crear una nueva contraseña.</p>
        <label class="block text-sm">Correo
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <button class="w-full rounded bg-slate-800 px-4 py-2 text-white">Enviar enlace</button>
    </form>
</x-layouts.guest>
