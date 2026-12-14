<x-layouts.app :titulo="$grupo->exists ? 'Editar grupo' : 'Nuevo grupo'">
    <a href="{{ route('maestros.grupos-flujo.index') }}" class="text-sm text-slate-500">&larr; Plan de cuentas de flujo</a>
    <h1 class="mb-4 mt-2 text-xl font-semibold">{{ $grupo->exists ? 'Editar grupo' : 'Nuevo grupo' }}</h1>

    <form method="POST" action="{{ $grupo->exists ? route('maestros.grupos-flujo.update', $grupo) : route('maestros.grupos-flujo.store') }}"
          class="grid max-w-xl grid-cols-2 gap-4 rounded border bg-white p-4">
        @csrf
        @if ($grupo->exists) @method('PUT') @endif
        <label class="text-sm">Código
            <input name="codigo" value="{{ old('codigo', $grupo->codigo) }}" required maxlength="20" class="mt-1 w-full rounded border px-2 py-1">
        </label>
        <label class="text-sm">Tipo
            <select name="tipo" class="mt-1 w-full rounded border px-2 py-1">
                <option value="ingreso" @selected(old('tipo', $grupo->tipo) === 'ingreso')>Ingreso</option>
                <option value="egreso" @selected(old('tipo', $grupo->tipo) === 'egreso')>Egreso</option>
            </select>
        </label>
        <label class="col-span-2 text-sm">Nombre
            <input name="nombre" value="{{ old('nombre', $grupo->nombre) }}" required maxlength="120" class="mt-1 w-full rounded border px-2 py-1">
        </label>
        <label class="text-sm">Orden
            <input type="number" name="orden" value="{{ old('orden', $grupo->orden ?? 0) }}" min="0" class="mt-1 w-full rounded border px-2 py-1">
        </label>
        <label class="flex items-end gap-2 text-sm">
            <input type="hidden" name="activo" value="0">
            <input type="checkbox" name="activo" value="1" @checked(old('activo', $grupo->activo))> Activo
        </label>
        <div class="col-span-2"><button class="rounded bg-slate-800 px-4 py-2 text-sm text-white">Guardar</button></div>
    </form>

    @if ($grupo->exists)
        <h2 class="mb-2 mt-8 font-semibold">Cuentas del grupo</h2>

        {{-- Un <form> no puede ir dentro de una fila de tabla: los campos se asocian con el atributo form="..." --}}
        @foreach ($grupo->cuentas as $cuenta)
            <form id="cuenta-{{ $cuenta->id }}" method="POST" action="{{ route('maestros.cuentas-flujo.update', $cuenta) }}">@csrf @method('PUT')</form>
        @endforeach
        <form id="cuenta-nueva" method="POST" action="{{ route('maestros.cuentas-flujo.store', $grupo) }}">@csrf</form>

        <table class="w-full max-w-3xl border bg-white text-sm">
            <thead class="bg-slate-100 text-left"><tr><th class="px-3 py-2">Código</th><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Activa</th><th></th></tr></thead>
            <tbody>
                @foreach ($grupo->cuentas as $cuenta)
                    @php($f = 'cuenta-'.$cuenta->id)
                    <tr class="border-t">
                        <td class="px-3 py-1"><input form="{{ $f }}" name="codigo" value="{{ $cuenta->codigo }}" maxlength="20" class="w-28 rounded border px-2 py-1"></td>
                        <td class="px-3 py-1"><input form="{{ $f }}" name="nombre" value="{{ $cuenta->nombre }}" maxlength="120" class="w-full rounded border px-2 py-1"></td>
                        <td class="px-3 py-1"><input form="{{ $f }}" type="hidden" name="activo" value="0"><input form="{{ $f }}" type="checkbox" name="activo" value="1" @checked($cuenta->activo)></td>
                        <td class="px-3 py-1"><button form="{{ $f }}" class="text-slate-600 underline">Guardar</button></td>
                    </tr>
                @endforeach
                <tr class="border-t bg-slate-50">
                    <td class="px-3 py-1"><input form="cuenta-nueva" name="codigo" placeholder="Código" required maxlength="20" class="w-28 rounded border px-2 py-1"></td>
                    <td class="px-3 py-1"><input form="cuenta-nueva" name="nombre" placeholder="Nombre de la nueva cuenta" required maxlength="120" class="w-full rounded border px-2 py-1"></td>
                    <td class="px-3 py-1"><input form="cuenta-nueva" type="hidden" name="activo" value="1"></td>
                    <td class="px-3 py-1"><button form="cuenta-nueva" class="text-slate-800 underline">Agregar</button></td>
                </tr>
            </tbody>
        </table>
    @endif
</x-layouts.app>
