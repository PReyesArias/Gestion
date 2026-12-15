<nav class="mb-6 flex flex-wrap gap-2 text-sm">
    @php($items = [
        ['tesoreria.conciliacion.index', 'Conciliación', 'tesoreria.conciliar'],
        ['tesoreria.cartolas.index', 'Cartolas', 'tesoreria.ver'],
        ['tesoreria.comprobantes.index', 'Comprobantes', 'tesoreria.ver'],
        ['tesoreria.flujo-caja', 'Flujo de caja', 'tesoreria.ver'],
        ['tesoreria.cuentas.index', 'Cuentas bancarias', 'tesoreria.ver'],
        ['tesoreria.terceros.index', 'Clientes y proveedores', 'tesoreria.ver'],
    ])
    @foreach ($items as [$ruta, $nombre, $permiso])
        @can($permiso)
            <a href="{{ route($ruta) }}" @class(['rounded px-3 py-1.5', 'bg-slate-800 text-white' => request()->routeIs(str_replace('.index', '', $ruta).'*'), 'bg-white border' => ! request()->routeIs(str_replace('.index', '', $ruta).'*')])>{{ $nombre }}</a>
        @endcan
    @endforeach
</nav>
