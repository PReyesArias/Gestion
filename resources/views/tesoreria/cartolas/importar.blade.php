<x-layouts.app titulo="Importar cartola">
    @include('tesoreria._menu')
    <h1 class="mb-4 text-xl font-semibold">Importar cartola desde el archivo del banco</h1>
    <form method="POST" action="{{ route('tesoreria.cartolas.importar.store') }}" enctype="multipart/form-data" class="grid max-w-xl gap-4 rounded border bg-white p-4 text-sm">
        @csrf
        <label>Cuenta bancaria
            <select name="cuenta_bancaria_id" class="mt-1 w-full rounded border px-2 py-1" id="cuenta-importar">
                @foreach ($cuentas as $c)<option value="{{ $c->id }}" data-formato="{{ $c->formato_importacion }}" @selected(old('cuenta_bancaria_id') == $c->id)>{{ $c->nombreVisible() }}</option>@endforeach
            </select>
        </label>
        <label>Formato del archivo
            <select name="formato" class="mt-1 w-full rounded border px-2 py-1" id="formato-importar">
                @foreach ($formatos as $v => $n)<option value="{{ $v }}" @selected(old('formato') === $v)>{{ $n }}</option>@endforeach
            </select>
        </label>
        <label>Archivo (.xlsx, .xls o .csv, máximo 5 MB)<input type="file" name="archivo" accept=".xlsx,.xls,.csv" required class="mt-1 w-full"></label>
        <p class="text-slate-500">Se valida todo el archivo antes de guardar. Si un movimiento ya estaba cargado en esta cuenta, se omite y se informa.</p>
        <div><button class="rounded bg-slate-800 px-4 py-2 text-white">Importar</button></div>
    </form>
    <script>
        // Propone el formato configurado en la cuenta elegida.
        (() => {
            const cuenta = document.getElementById('cuenta-importar'), formato = document.getElementById('formato-importar');
            const proponer = () => { const f = cuenta.selectedOptions[0]?.dataset.formato; if (f && f !== 'ninguno') formato.value = f; };
            cuenta.addEventListener('change', proponer);
            @unless (old('formato')) proponer(); @endunless
        })();
    </script>
</x-layouts.app>
