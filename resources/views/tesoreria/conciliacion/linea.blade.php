<x-layouts.app titulo="Conciliar movimiento">
    @include('tesoreria._menu')
    <a href="{{ route('tesoreria.conciliacion.index', ['cuenta' => $linea->cartola->cuenta_bancaria_id]) }}" class="text-sm text-slate-500">&larr; Pendientes</a>

    <div class="mt-2 rounded border bg-white p-4">
        <p class="text-sm text-slate-500">{{ $linea->cartola->cuentaBancaria->nombreVisible() }} · Cartola N° {{ $linea->cartola->numero }}</p>
        <p class="text-lg font-semibold">{{ $linea->fecha->format('d-m-Y') }} · {{ $linea->glosa }} {{ $linea->referencia ? '· '.$linea->referencia : '' }}</p>
        <p class="text-lg">{{ $linea->esCargo() ? 'Cargo' : 'Abono' }} de <strong>{{ pesos($linea->monto()) }}</strong> → se registra un <strong>{{ $tipo }}</strong></p>
    </div>

    @if ($linea->conciliacion)
        <p class="mt-4">Este movimiento ya está conciliado.</p>
    @else
        @if ($candidatos->isNotEmpty())
            <h2 class="mb-2 mt-6 font-semibold">Comprobantes existentes por el mismo monto</h2>
            <form method="POST" action="{{ route('tesoreria.conciliacion.enlazar', $linea) }}" class="rounded border bg-white p-4 text-sm">
                @csrf
                @foreach ($candidatos as $c)
                    <label class="flex items-center gap-2 py-1">
                        <input type="radio" name="comprobante_id" value="{{ $c->id }}" required>
                        {{ $c->fecha->format('d-m-Y') }} · {{ ucfirst($c->tipo) }} {{ $c->numero ?: '#'.$c->id }} · {{ $c->tercero?->nombre }} · {{ pesos($c->monto) }}
                    </label>
                @endforeach
                <button class="mt-2 rounded bg-slate-800 px-3 py-1.5 text-white">Conciliar con el seleccionado</button>
            </form>
        @endif

        <h2 class="mb-2 mt-6 font-semibold">Registrar el {{ $tipo }} de este movimiento</h2>
        <form method="POST" action="{{ route('tesoreria.conciliacion.registrar', $linea) }}" class="rounded border bg-white p-4 text-sm" id="form-comprobante" data-total="{{ \App\Support\Monto::aCentavos($linea->monto()) }}">
            @csrf
            <div class="grid grid-cols-3 gap-4">
                <label>{{ $tipo === 'pago' ? 'Proveedor / destinatario' : 'Cliente / origen' }}
                    <select name="tercero_id" class="mt-1 w-full rounded border px-2 py-1">
                        <option value="">(sin especificar)</option>
                        @foreach ($terceros as $t)<option value="{{ $t->id }}" @selected(old('tercero_id') == $t->id)>{{ $t->nombre }} {{ $t->rut ? '· '.$t->rut : '' }}</option>@endforeach
                    </select>
                </label>
                <label>N° documento<input name="numero" value="{{ old('numero', $linea->referencia) }}" maxlength="20" class="mt-1 w-full rounded border px-2 py-1"></label>
                <label>Glosa<input name="glosa" value="{{ old('glosa', $linea->glosa) }}" maxlength="200" class="mt-1 w-full rounded border px-2 py-1"></label>
            </div>

            @if ($plantillas->isNotEmpty())
                <label class="mt-4 block">Usar plantilla
                    <select id="plantilla" class="mt-1 rounded border px-2 py-1">
                        <option value="">(ninguna)</option>
                        @foreach ($plantillas as $p)
                            <option value="{{ $p->id }}" data-detalle='@json($p->detalles->map(fn ($d) => ['cuenta_flujo_id' => $d->cuenta_flujo_id, 'descripcion' => $d->descripcion]))' data-tercero="{{ $p->tercero_id }}">{{ $p->nombre }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <table class="mt-4 w-full text-sm" id="detalle">
                <thead class="text-left"><tr><th>Cuenta de flujo</th><th class="w-40 text-right">Monto</th><th>Descripción</th><th></th></tr></thead>
                <tbody>
                    @foreach (old('detalle', [['cuenta_flujo_id' => '', 'monto' => (float) $linea->monto(), 'descripcion' => '']]) as $i => $d)
                        <tr class="fila">
                            <td class="py-1 pr-2">
                                <select name="detalle[{{ $i }}][cuenta_flujo_id]" required class="w-full rounded border px-2 py-1">
                                    <option value="">Elegir…</option>
                                    @foreach ($cuentasFlujo->groupBy(fn ($c) => $c->grupo->nombre) as $grupo => $cs)
                                        <optgroup label="{{ $grupo }}">
                                            @foreach ($cs as $c)<option value="{{ $c->id }}" @selected(($d['cuenta_flujo_id'] ?? '') == $c->id)>{{ $c->codigo }} · {{ $c->nombre }}</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-1 pr-2"><input name="detalle[{{ $i }}][monto]" value="{{ $d['monto'] ?? '' }}" type="number" step="0.01" min="0.01" required class="monto w-full rounded border px-2 py-1 text-right"></td>
                            <td class="py-1 pr-2"><input name="detalle[{{ $i }}][descripcion]" value="{{ $d['descripcion'] ?? '' }}" maxlength="200" class="w-full rounded border px-2 py-1"></td>
                            <td class="py-1"><button type="button" class="quitar text-slate-500">Quitar</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-2 flex items-center justify-between">
                <button type="button" id="agregar" class="underline">+ Agregar línea</button>
                <span>Suma del detalle: <strong id="suma"></strong> de {{ pesos($linea->monto()) }}</span>
            </div>
            <button class="mt-4 rounded bg-slate-800 px-4 py-2 text-white">Registrar y conciliar</button>
        </form>
        <script>
            (() => {
                const form = document.getElementById('form-comprobante'), cuerpo = form.querySelector('#detalle tbody');
                const total = Number(form.dataset.total);
                const fmt = n => '$ ' + Math.round(n).toLocaleString('es-CL');
                const recalcular = () => {
                    const suma = [...cuerpo.querySelectorAll('.monto')].reduce((s, i) => s + Math.round(Number(i.value || 0) * 100), 0);
                    const el = document.getElementById('suma');
                    el.textContent = fmt(suma / 100);
                    el.className = suma === total ? 'text-green-700' : 'text-red-700';
                };
                const renumerar = () => cuerpo.querySelectorAll('tr.fila').forEach((tr, i) =>
                    tr.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/detalle\[\d+\]/, `detalle[${i}]`)));
                document.getElementById('agregar').addEventListener('click', () => {
                    const nueva = cuerpo.querySelector('tr.fila').cloneNode(true);
                    nueva.querySelectorAll('input').forEach(i => i.value = '');
                    nueva.querySelector('select').value = '';
                    cuerpo.appendChild(nueva); renumerar(); recalcular();
                });
                cuerpo.addEventListener('click', e => {
                    if (e.target.classList.contains('quitar') && cuerpo.querySelectorAll('tr.fila').length > 1) {
                        e.target.closest('tr').remove(); renumerar(); recalcular();
                    }
                });
                cuerpo.addEventListener('input', recalcular);
                document.getElementById('plantilla')?.addEventListener('change', e => {
                    const op = e.target.selectedOptions[0]; if (!op.value) return;
                    const detalle = JSON.parse(op.dataset.detalle);
                    while (cuerpo.querySelectorAll('tr.fila').length > 1) cuerpo.lastElementChild.remove();
                    detalle.forEach((d, i) => {
                        if (i > 0) document.getElementById('agregar').click();
                        const tr = cuerpo.querySelectorAll('tr.fila')[i];
                        tr.querySelector('select').value = d.cuenta_flujo_id;
                        tr.querySelector('[name$="[descripcion]"]').value = d.descripcion || '';
                        if (detalle.length === 1) tr.querySelector('.monto').value = total / 100;
                    });
                    if (op.dataset.tercero) form.querySelector('[name=tercero_id]').value = op.dataset.tercero;
                    recalcular();
                });
                recalcular();
            })();
        </script>
    @endif
</x-layouts.app>
