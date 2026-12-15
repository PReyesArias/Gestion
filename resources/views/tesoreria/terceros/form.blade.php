<x-layouts.app :titulo="$tercero->exists ? 'Editar cliente/proveedor' : 'Nuevo cliente/proveedor'">
    @include('tesoreria._menu')
    <h1 class="mb-4 text-xl font-semibold">{{ $tercero->exists ? 'Editar cliente/proveedor' : 'Nuevo cliente/proveedor' }}</h1>
    <form method="POST" action="{{ $tercero->exists ? route('tesoreria.terceros.update', $tercero) : route('tesoreria.terceros.store') }}" class="grid max-w-2xl grid-cols-2 gap-4 rounded border bg-white p-4 text-sm">
        @csrf
        @if ($tercero->exists) @method('PUT') @endif
        <label>Documento
            <select name="tipo_documento" class="mt-1 w-full rounded border px-2 py-1">
                @foreach (['RUT', 'CI', 'OTRO'] as $d)<option @selected(old('tipo_documento', $tercero->tipo_documento) === $d)>{{ $d }}</option>@endforeach
            </select>
        </label>
        <label>RUT / número<input name="rut" value="{{ old('rut', $tercero->rut) }}" maxlength="20" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label class="col-span-2">Nombre o razón social<input name="nombre" value="{{ old('nombre', $tercero->nombre) }}" required maxlength="150" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label>Abreviatura<input name="abreviatura" value="{{ old('abreviatura', $tercero->abreviatura) }}" maxlength="30" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label>Teléfono<input name="telefono" value="{{ old('telefono', $tercero->telefono) }}" maxlength="30" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label class="col-span-2">Dirección<input name="direccion" value="{{ old('direccion', $tercero->direccion) }}" maxlength="150" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label class="col-span-2">Correo<input type="email" name="email" value="{{ old('email', $tercero->email) }}" maxlength="100" class="mt-1 w-full rounded border px-2 py-1"></label>
        <div class="col-span-2 flex flex-wrap gap-4">
            @foreach (['es_cliente' => 'Cliente', 'es_proveedor' => 'Proveedor', 'es_empleado' => 'Empleado', 'es_institucion' => 'Institución (AFP, salud, estatal)', 'activo' => 'Activo'] as $campo => $nombre)
                <label class="flex items-center gap-1"><input type="hidden" name="{{ $campo }}" value="0"><input type="checkbox" name="{{ $campo }}" value="1" @checked(old($campo, $tercero->$campo))> {{ $nombre }}</label>
            @endforeach
        </div>
        <div class="col-span-2"><button class="rounded bg-slate-800 px-4 py-2 text-white">Guardar</button></div>
    </form>
</x-layouts.app>
