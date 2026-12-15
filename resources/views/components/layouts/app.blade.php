<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'Gestion' }} · Gestion</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-800">
    @php
        $empresaActual = app(\App\Tenancy\EmpresaActual::class)->empresa();
        $activa = fn (string $ruta) => request()->routeIs(str_replace('.index', '', $ruta).'*');
        $menuTesoreria = [
            ['tesoreria.conciliacion.index', 'Conciliación', 'tesoreria.conciliar'],
            ['tesoreria.cartolas.index', 'Cartolas', 'tesoreria.ver'],
            ['tesoreria.comprobantes.index', 'Comprobantes', 'tesoreria.ver'],
            ['tesoreria.flujo-caja', 'Flujo de caja', 'tesoreria.ver'],
            ['tesoreria.cuentas.index', 'Cuentas bancarias', 'tesoreria.ver'],
            ['tesoreria.terceros.index', 'Clientes y proveedores', 'tesoreria.ver'],
        ];
    @endphp

    <div class="min-h-screen xl:flex" x-data>
        {{-- Fondo oscuro cuando el menú se abre en el celular --}}
        <div x-show="$store.menu.abiertoMovil" x-cloak @click="$store.menu.abiertoMovil = false" class="fixed inset-0 z-40 bg-gray-900/50 xl:hidden"></div>

        {{-- Menú lateral --}}
        <aside id="menu-lateral"
            class="fixed top-0 left-0 z-50 flex h-screen w-[290px] flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 xl:translate-x-0"
            :class="{ 'translate-x-0': $store.menu.abiertoMovil, '-translate-x-full': ! $store.menu.abiertoMovil, 'xl:w-[90px]': ! $store.menu.expandido }">
            <div class="flex items-center gap-3 py-7" :class="$store.menu.visible ? '' : 'xl:justify-center'">
                <a href="{{ route('inicio') }}" class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-brand-500 text-lg font-bold text-white">G</span>
                    <span x-show="$store.menu.visible" class="text-xl font-semibold text-gray-900">Gestion</span>
                </a>
            </div>

            <nav class="no-scrollbar flex flex-col gap-6 overflow-y-auto pb-6">
                <div>
                    <h2 class="mb-3 text-xs leading-5 text-gray-400 uppercase" x-show="$store.menu.visible">Menú</h2>
                    <ul class="flex flex-col gap-1">
                        <li>
                            <a href="{{ route('inicio') }}" @class(['menu-item group', 'menu-item-active' => request()->routeIs('inicio'), 'menu-item-inactive' => ! request()->routeIs('inicio')]) :class="$store.menu.visible ? '' : 'xl:justify-center'" title="Inicio">
                                <x-icono nombre="inicio" :class="request()->routeIs('inicio') ? 'menu-item-icon-active' : 'menu-item-icon-inactive'" />
                                <span x-show="$store.menu.visible">Inicio</span>
                            </a>
                        </li>

                        @can('tesoreria.ver')
                            @php($enTesoreria = request()->routeIs('tesoreria.*'))
                            <li x-data="{ abierto: @js($enTesoreria) }">
                                <button type="button" @click="abierto = ! abierto" @class(['menu-item group', 'menu-item-active' => $enTesoreria, 'menu-item-inactive' => ! $enTesoreria]) :class="$store.menu.visible ? '' : 'xl:justify-center'" title="Tesorería">
                                    <x-icono nombre="tesoreria" :class="$enTesoreria ? 'menu-item-icon-active' : 'menu-item-icon-inactive'" />
                                    <span x-show="$store.menu.visible">Tesorería</span>
                                    <x-icono nombre="flecha-abajo" class="ml-auto size-4 transition-transform" x-show="$store.menu.visible" ::class="abierto && 'rotate-180'" />
                                </button>
                                <ul x-show="abierto && $store.menu.visible" @unless ($enTesoreria) x-cloak @endunless class="mt-1 ml-8 flex flex-col gap-1">
                                    @foreach ($menuTesoreria as [$ruta, $nombre, $permiso])
                                        @can($permiso)
                                            <li><a href="{{ route($ruta) }}" @class(['menu-dropdown-item', 'menu-dropdown-item-active' => $activa($ruta), 'menu-dropdown-item-inactive' => ! $activa($ruta)])>{{ $nombre }}</a></li>
                                        @endcan
                                    @endforeach
                                </ul>
                            </li>
                        @endcan

                        @can('maestros.ver')
                            @php($enMaestros = request()->routeIs('maestros.*'))
                            <li>
                                <a href="{{ route('maestros.grupos-flujo.index') }}" @class(['menu-item group', 'menu-item-active' => $enMaestros, 'menu-item-inactive' => ! $enMaestros]) :class="$store.menu.visible ? '' : 'xl:justify-center'" title="Plan de flujo">
                                    <x-icono nombre="plan" :class="$enMaestros ? 'menu-item-icon-active' : 'menu-item-icon-inactive'" />
                                    <span x-show="$store.menu.visible">Plan de flujo</span>
                                </a>
                            </li>
                        @endcan
                    </ul>
                </div>

                @can('auditoria.ver')
                    <div>
                        <h2 class="mb-3 text-xs leading-5 text-gray-400 uppercase" x-show="$store.menu.visible">Sistema</h2>
                        <ul class="flex flex-col gap-1">
                            <li>
                                <a href="{{ route('auditoria') }}" @class(['menu-item group', 'menu-item-active' => request()->routeIs('auditoria'), 'menu-item-inactive' => ! request()->routeIs('auditoria')]) :class="$store.menu.visible ? '' : 'xl:justify-center'" title="Auditoría">
                                    <x-icono nombre="auditoria" :class="request()->routeIs('auditoria') ? 'menu-item-icon-active' : 'menu-item-icon-inactive'" />
                                    <span x-show="$store.menu.visible">Auditoría</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endcan
            </nav>
        </aside>

        {{-- Contenido --}}
        <div class="min-w-0 flex-1 transition-all duration-300 xl:ml-[290px]" :class="$store.menu.expandido ? '' : 'xl:ml-[90px]!'">
            <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 xl:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="$store.menu.alternar()" class="flex size-10 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100" aria-label="Mostrar u ocultar el menú">
                        <x-icono nombre="menu" />
                    </button>
                    <span class="hidden text-sm font-medium text-gray-500 sm:inline">{{ $titulo ?? '' }}</span>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    @if ($empresaActual)
                        <a href="{{ route('empresas.seleccionar') }}" class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-gray-700 hover:bg-gray-50" title="Cambiar de empresa">
                            <x-icono nombre="empresa" class="size-4 text-gray-500" />
                            <span class="max-w-48 truncate">{{ $empresaActual->nombreVisible() }}</span>
                        </a>
                    @endif

                    <div class="relative" x-data="{ abierto: false }" @click.outside="abierto = false">
                        <button type="button" @click="abierto = ! abierto" class="flex items-center gap-2 rounded-lg px-2 py-2 text-gray-700 hover:bg-gray-100">
                            <span class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-brand-500"><x-icono nombre="usuario" class="size-4" /></span>
                            <span class="hidden max-w-40 truncate font-medium md:inline">{{ auth()->user()->name }}</span>
                            <x-icono nombre="flecha-abajo" class="size-4 text-gray-500" />
                        </button>
                        <div x-show="abierto" x-cloak x-transition class="absolute right-0 mt-2 w-56 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg">
                            <p class="truncate px-3 pb-2 font-medium text-gray-800">{{ auth()->user()->name }}</p>
                            <p class="truncate px-3 pb-3 text-xs text-gray-500">{{ auth()->user()->email }}</p>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-200 pt-2">
                                @csrf
                                <button class="menu-item menu-item-inactive group">
                                    <x-icono nombre="salir" class="menu-item-icon-inactive" />
                                    Salir
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
                @if (session('ok'))
                    <div class="mb-4 rounded-xl border border-success-500/30 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('ok') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
