<x-layouts.app :titulo="$cuenta->exists ? 'Editar cuenta bancaria' : 'Nueva cuenta bancaria'">
    @include('tesoreria._menu')
    <h1 class="mb-4 text-xl font-semibold">{{ $cuenta->exists ? 'Editar cuenta bancaria' : 'Nueva cuenta bancaria' }}</h1>
    <form method="POST" action="{{ $cuenta->exists ? route('tesoreria.cuentas.update', $cuenta) : route('tesoreria.cuentas.store') }}" class="grid max-w-xl grid-cols-2 gap-4 rounded border bg-white p-4 text-sm">
        @csrf
        @if ($cuenta->exists) @method('PUT') @endif
        <label>Banco
            <select name="banco_id" class="mt-1 w-full rounded border px-2 py-1">
                @foreach ($bancos as $b)<option value="{{ $b->id }}" @selected(old('banco_id', $cuenta->banco_id) == $b->id)>{{ $b->nombre }}</option>@endforeach
            </select>
        </label>
        <label>Número<input name="numero" value="{{ old('numero', $cuenta->numero) }}" required maxlength="50" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label class="col-span-2">Nombre para mostrar<input name="nombre" value="{{ old('nombre', $cuenta->nombre) }}" maxlength="100" class="mt-1 w-full rounded border px-2 py-1"></label>
        <label>Tipo
            <select name="tipo" class="mt-1 w-full rounded border px-2 py-1">
                @foreach (['corriente' => 'Cuenta corriente', 'vista' => 'Cuenta vista', 'ahorro' => 'Ahorro', 'tarjeta' => 'Tarjeta', 'otra' => 'Otra'] as $v => $n)
                    <option value="{{ $v }}" @selected(old('tipo', $cuenta->tipo) === $v)>{{ $n }}</option>
                @endforeach
            </select>
        </label>
        <label>Moneda
            <select name="moneda" class="mt-1 w-full rounded border px-2 py-1">
                @foreach (['CLP', 'USD'] as $m)<option @selected(old('moneda', $cuenta->moneda) === $m)>{{ $m }}</option>@endforeach
            </select>
        </label>
        <label class="col-span-2">Formato del archivo del banco
            <select name="formato_importacion" class="mt-1 w-full rounded border px-2 py-1">
                <option value="ninguno">Sin importación</option>
                @foreach (\App\Tesoreria\Importacion\ImportadorCartola::NOMBRES as $v => $n)
                    <option value="{{ $v }}" @selected(old('formato_importacion', $cuenta->formato_importacion) === $v)>{{ $n }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2"><input type="hidden" name="activa" value="0"><input type="checkbox" name="activa" value="1" @checked(old('activa', $cuenta->activa))> Activa</label>
        <div class="col-span-2"><button class="rounded bg-slate-800 px-4 py-2 text-white">Guardar</button></div>
    </form>
</x-layouts.app>
