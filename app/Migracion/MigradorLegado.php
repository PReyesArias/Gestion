<?php

namespace App\Migracion;

use App\Models\Banco;
use App\Models\Empresa;
use App\Support\Monto;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Migra la Tesorería de UNA base de empresa del sistema anterior
 * (u599611838_dbgestion_NNN) a la empresa indicada del sistema nuevo.
 *
 * - Lee el origen en solo lectura (conexión "legado").
 * - Escribe todo dentro de una transacción: o se migra completo o no queda nada.
 * - Une las tablas por año en tablas únicas; guarda legacy_id y legacy_anio
 *   para poder rastrear cada registro hasta su origen.
 * - No corrige datos en silencio: todo lo dudoso queda en el Informe.
 * - Al final compara conteos y totales del origen contra el destino.
 */
class MigradorLegado
{
    /** Tablas de Tesorería de una empresa, en orden de borrado seguro. */
    public const TABLAS_EMPRESA = [
        'conciliaciones', 'comprobante_detalles', 'comprobantes', 'cartola_lineas', 'cartolas',
        'presupuesto_lineas', 'presupuestos', 'plantilla_detalles', 'plantillas',
        'cuentas_bancarias', 'terceros', 'cuentas_flujo', 'grupos_flujo',
    ];

    private const BANCOS = [
        'BANCO BCI' => 'BCI', 'BANCO SANTANDER' => 'SANTANDER', 'BANCO DE CHILE' => 'CHILE',
        'BANCO ITAU CHILE' => 'ITAU', 'BANCO BICE' => 'BICE', 'BANCO BBVA CHILE' => 'BBVA',
        'BCO. NAC. ARGENTINA' => 'NACION_AR', 'BANCO ESTADO' => 'ESTADO', 'BANCO FALABELLA' => 'FALABELLA',
        'BANCO SECURITY' => 'SECURITY', 'CORPBANCA' => 'CORPBANCA', 'SCOTIABANK' => 'SCOTIABANK', 'EDENRED' => 'EDENRED',
    ];

    private const FORMATOS = ['BCI' => 'bci_cartola', 'SANTANDER' => 'santander', 'EDENRED' => 'edenred'];

    private Connection $o;

    private int $e;

    private string $ahora;

    /** @var array<string, true> */
    private array $tablas = [];

    private array $mapGrupo = [];      // codgrupo => id

    private array $mapCuenta = [];     // idcta => id

    private array $mapTercero = [];    // idcc => id

    private array $mapCuentaBanc = []; // idcb => id

    private array $mapCartola = [];    // [anio][idrbco] => [id, cuenta_bancaria_id]

    private array $mapLinea = [];      // [anio][idbco] => id

    private array $mapComprobante = []; // [anio][idcp] => id

    private ?int $cuentaFlujoComodin = null;

    public function __construct(
        private string $base,
        private Empresa $empresa,
        private Informe $informe,
    ) {}

    public static function conectar(string $base): Connection
    {
        if (! preg_match('/^[A-Za-z0-9_]+$/', $base)) {
            throw new RuntimeException('Nombre de base inválido.');
        }

        config(['database.connections.legado.database' => $base]);
        DB::purge('legado');

        return DB::connection('legado');
    }

    public function ejecutar(): Informe
    {
        $this->o = self::conectar($this->base);
        $this->e = $this->empresa->id;
        $this->ahora = now()->toDateTimeString();

        foreach ($this->o->select('SHOW TABLES') as $fila) {
            $this->tablas[array_values((array) $fila)[0]] = true;
        }

        if (! $this->existe('te_cbanco') || ! $this->existe('te_cpccoco')) {
            throw new RuntimeException("La base {$this->base} no parece una base de empresa del sistema anterior.");
        }

        $this->planDeFlujo();
        $this->terceros();
        $this->cuentasBancarias();

        foreach ($this->anios() as $anio) {
            $this->cartolas($anio);
            $this->comprobantes($anio);
            $this->conciliaciones($anio);
            $this->presupuesto($anio);
        }

        $this->plantillas();
        $this->verificar();

        return $this->informe;
    }

    // ------------------------------------------------------------------ utilidades

    private function existe(string $tabla): bool
    {
        return isset($this->tablas[$tabla]);
    }

    /** @return int[] */
    private function anios(): array
    {
        $anios = [];
        foreach (array_keys($this->tablas) as $t) {
            if (preg_match('/^te_(mcartolad|mcbpg|mppto)(\d{4})$/', $t, $m)) {
                $anios[(int) $m[2]] = true;
            }
        }
        ksort($anios);

        return array_keys($anios);
    }

    private function filas(string $tabla, string $orden = '1'): array
    {
        return $this->existe($tabla) ? $this->o->select("SELECT * FROM `{$tabla}` ORDER BY {$orden}") : [];
    }

    private function insertar(string $tabla, array $fila): int
    {
        return (int) DB::table($tabla)->insertGetId($fila + [
            'empresa_id' => $this->e, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ]);
    }

    private function texto(mixed $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : Str::limit($v, $max, '');
    }

    private function fecha(mixed $v): ?string
    {
        if (! $v || str_starts_with((string) $v, '0000')) {
            return null;
        }

        return Carbon::parse($v)->toDateString();
    }

    // ------------------------------------------------------------------ maestros

    private function planDeFlujo(): void
    {
        $tipos = [1 => 'ingreso', 2 => 'egreso', 3 => 'extraordinario', 4 => 'inversion'];
        $usados = [];

        foreach ($this->filas('te_cpccgpo', 'idgrupo') as $g) {
            $codigo = (string) $g->codgrupo;
            if (isset($usados[$codigo])) {
                $this->informe->excepcion('Grupo con código repetido (se agregó sufijo)', null, 'te_cpccgpo', $g->idgrupo, "codgrupo {$codigo}: {$g->nombre}");
                $codigo .= '-'.$g->idgrupo;
            }
            $usados[$codigo] = true;

            $id = $this->insertar('grupos_flujo', [
                'codigo' => $codigo,
                'nombre' => $this->texto($g->nombre, 120) ?? 'Sin nombre',
                'tipo' => $tipos[(int) $g->nivel] ?? 'egreso',
                'orden' => (int) $g->codgrupo,
                'activo' => (int) $g->condicion === 1,
                'legacy_id' => $g->idgrupo,
            ]);
            $this->mapGrupo[(string) $g->codgrupo] ??= $id;
            $this->informe->contar('Plan de flujo', 'Grupos');
        }

        $tipos = ['I' => 'ingreso', 'E' => 'egreso', 'T' => 'traspaso', 'R' => 'inversion'];
        $usados = [];

        foreach ($this->filas('te_cpccoco', 'idcta') as $c) {
            $grupoId = $this->mapGrupo[(string) $c->codgrupo] ?? null;
            if (! $grupoId) {
                $grupoId = $this->grupoSinGrupo();
                $this->informe->excepcion('Cuenta sin grupo válido (quedó en "SIN GRUPO")', null, 'te_cpccoco', $c->idcta, "codgrupo {$c->codgrupo}: {$c->nombre}");
            }

            $codigo = (string) (int) $c->codigo;
            if (isset($usados[$codigo])) {
                $this->informe->excepcion('Cuenta con código repetido (se agregó sufijo)', null, 'te_cpccoco', $c->idcta, "código {$codigo}: {$c->nombre}");
                $codigo .= '-'.$c->idcta;
            }
            $usados[$codigo] = true;

            $this->mapCuenta[$c->idcta] = $this->insertar('cuentas_flujo', [
                'grupo_flujo_id' => $grupoId,
                'codigo' => $codigo,
                'nombre' => $this->texto($c->nombre, 120) ?? 'Sin nombre',
                'tipo' => $tipos[strtoupper((string) $c->tipo)] ?? 'egreso',
                'descripcion' => $this->texto($c->descripcion, 150),
                'ambito' => (int) $c->idfc,
                'activo' => (int) $c->condicion === 1,
                'legacy_id' => $c->idcta,
            ]);
            $this->informe->contar('Plan de flujo', 'Cuentas');
        }
    }

    private function grupoSinGrupo(): int
    {
        return $this->mapGrupo['__SIN__'] ??= $this->insertar('grupos_flujo', [
            'codigo' => 'SIN-GRUPO', 'nombre' => 'SIN GRUPO (migración)', 'tipo' => 'egreso', 'orden' => 9999, 'activo' => true,
        ]);
    }

    private function cuentaComodin(): int
    {
        return $this->cuentaFlujoComodin ??= $this->insertar('cuentas_flujo', [
            'grupo_flujo_id' => $this->grupoSinGrupo(), 'codigo' => 'SIN-CUENTA',
            'nombre' => 'CUENTA INEXISTENTE (migración)', 'tipo' => 'egreso', 'activo' => false,
        ]);
    }

    private function terceros(): void
    {
        $categorias = [];
        foreach ($this->filas('cn_cctacted', 'idccd') as $d) {
            $categorias[$d->idcc][(int) $d->idccc] = true;
        }

        foreach ($this->filas('cn_cctacte', 'idcc') as $t) {
            $cat = $categorias[$t->idcc] ?? [];
            $this->mapTercero[$t->idcc] = $this->insertar('terceros', [
                'rut' => $this->texto($t->num_documento, 20),
                'tipo_documento' => $this->texto($t->tipo_documento, 10) ?? 'RUT',
                'nombre' => $this->texto($t->nombre, 150) ?? 'Sin nombre',
                'abreviatura' => $this->texto($t->abrev, 30),
                'direccion' => $this->texto($t->direccion, 150),
                'telefono' => $this->texto($t->telefono, 30),
                'email' => $this->texto($t->email, 100),
                'es_cliente' => isset($cat[1]),
                'es_proveedor' => isset($cat[2]) || isset($cat[4]),
                'es_empleado' => isset($cat[3]),
                'es_institucion' => isset($cat[5]) || isset($cat[6]) || isset($cat[7]),
                'legacy_id' => $t->idcc,
            ]);
            $this->informe->contar('Terceros', 'Clientes y proveedores');
        }

        $repetidos = collect($this->filas('cn_cctacte', 'idcc'))->filter(fn ($t) => trim((string) $t->num_documento) !== '')
            ->groupBy(fn ($t) => trim((string) $t->num_documento))->filter(fn ($g) => $g->count() > 1);
        foreach ($repetidos as $rut => $grupo) {
            $this->informe->excepcion('Tercero con RUT repetido (se migraron todos)', null, 'cn_cctacte', $grupo->pluck('idcc')->implode(','), "RUT {$rut}: ".$grupo->pluck('nombre')->implode(' / '));
        }
    }

    private function cuentasBancarias(): void
    {
        $bancosLegado = collect($this->filas('te_bancos', 'idmbco'))->keyBy('idmbco');
        $usados = [];

        foreach ($this->filas('te_cbanco', 'idcb') as $c) {
            $nombreBanco = strtoupper(trim((string) ($bancosLegado[$c->idmbco]->nombre ?? 'DESCONOCIDO')));
            $codigo = self::BANCOS[$nombreBanco] ?? Str::upper(Str::slug($nombreBanco, '_'));
            $banco = Banco::firstOrCreate(['codigo' => Str::limit($codigo, 10, '')], ['nombre' => Str::title($nombreBanco)]);

            $numero = $this->texto($c->numero, 50) ?? 'SIN-NUMERO-'.$c->idcb;
            if (isset($usados[$banco->id.'|'.$numero])) {
                $this->informe->excepcion('Cuenta bancaria repetida (se agregó sufijo)', null, 'te_cbanco', $c->idcb, "{$nombreBanco} {$numero}");
                $numero .= '-'.$c->idcb;
            }
            $usados[$banco->id.'|'.$numero] = true;

            $this->mapCuentaBanc[$c->idcb] = $this->insertar('cuentas_bancarias', [
                'banco_id' => $banco->id,
                'numero' => $numero,
                'nombre' => $banco->nombre.' '.$numero,
                'tipo' => 'corriente',
                'formato_importacion' => self::FORMATOS[$banco->codigo] ?? 'ninguno',
                'activa' => (string) $c->condicion !== '0',
                'legacy_id' => $c->idcb,
            ]);
            $this->informe->contar('Tesorería', 'Cuentas bancarias');
        }

        if (! $this->mapCuentaBanc) {
            throw new RuntimeException('La base no tiene cuentas bancarias (te_cbanco vacía).');
        }
    }

    // ------------------------------------------------------------------ movimientos por año

    private function cartolas(int $anio): void
    {
        foreach ($this->filas("te_mcartola{$anio}", 'idrbco') as $k) {
            $cuenta = $this->mapCuentaBanc[$k->idcb] ?? null;
            if (! $cuenta) {
                $this->informe->excepcion('Cartola de una cuenta bancaria inexistente', $anio, "te_mcartola{$anio}", $k->idrbco, "idcb {$k->idcb}; se asignó a la primera cuenta");
                $cuenta = reset($this->mapCuentaBanc);
            }

            $id = $this->insertar('cartolas', [
                'cuenta_bancaria_id' => $cuenta,
                'numero' => (int) $k->numero,
                'fecha_inicio' => $this->fecha($k->fechaini) ?? "{$anio}-01-01",
                'fecha_fin' => $this->fecha($k->fechater) ?? "{$anio}-12-31",
                'saldo_inicial' => $k->inicial,
                'total_abonos' => $k->abono,
                'total_cargos' => $k->cargo,
                'saldo_final' => $k->final,
                'es_apertura' => (int) $k->apertura === 1,
                'cerrada' => (int) $k->Cierre === 1,
                'anulada' => (int) $k->condicion === 0,
                'legacy_id' => $k->idrbco,
                'legacy_anio' => $anio,
            ]);
            $this->mapCartola[$anio][$k->idrbco] = [$id, $cuenta];
            $this->informe->contar("Año {$anio}", 'Cartolas');

            if ((int) $k->inicial + (int) $k->abono - (int) $k->cargo !== (int) $k->final) {
                $this->informe->excepcion('Cartola: inicial + abonos - cargos no da el saldo final', $anio, "te_mcartola{$anio}", $k->idrbco,
                    "N° {$k->numero}: {$k->inicial} + {$k->abono} - {$k->cargo} ≠ {$k->final}");
            }
        }

        $sumas = [];
        $reales = $this->mapCartola[$anio] ?? [];
        foreach ($this->filas("te_mcartolad{$anio}", 'idbco') as $l) {
            $cartola = isset($reales[$l->idrbco]) ? $this->mapCartola[$anio][$l->idrbco] : null;
            if (! $cartola) {
                $cartola = $this->cartolaFaltante($anio, (int) $l->idrbco);
                $this->informe->excepcion('Línea cuya cartola no existe (se creó una cartola "faltante")', $anio, "te_mcartolad{$anio}", $l->idbco, "idrbco {$l->idrbco}, {$l->fecha}, {$l->glosa}");
            }

            $fecha = $this->fecha($l->fecha);
            if (! $fecha || (int) substr($fecha, 0, 4) < 2000) {
                $this->informe->excepcion('Línea con fecha inválida', $anio, "te_mcartolad{$anio}", $l->idbco, "fecha {$l->fecha}, {$l->glosa}, cargo {$l->cargo}, abono {$l->abono}");
                $fecha ??= "{$anio}-01-01";
            } elseif ((int) substr($fecha, 0, 4) !== $anio) {
                $this->informe->excepcion('Línea guardada en la tabla de otro año (se ubica por su fecha real)', $anio, "te_mcartolad{$anio}", $l->idbco, "fecha {$fecha}, {$l->glosa}");
            }

            $this->mapLinea[$anio][$l->idbco] = $this->insertar('cartola_lineas', [
                'cartola_id' => $cartola[0],
                'linea' => $l->linea ?? null,
                'fecha' => $fecha,
                'oficina' => $this->texto($l->oficina, 50),
                'glosa' => $this->texto($l->glosa, 150),
                'referencia' => $this->texto($l->referencia, 50),
                'cargo' => $l->cargo,
                'abono' => $l->abono,
                'saldo' => $l->saldo ?? null,
                'anulada' => (int) $l->condicion === 0,
                'legacy_id' => $l->idbco,
                'legacy_anio' => $anio,
            ]);
            $this->informe->contar("Año {$anio}", 'Líneas de cartola');
            $sumas[$l->idrbco]['a'] = ($sumas[$l->idrbco]['a'] ?? 0) + (int) $l->abono;
            $sumas[$l->idrbco]['c'] = ($sumas[$l->idrbco]['c'] ?? 0) + (int) $l->cargo;
        }

        foreach ($this->filas("te_mcartola{$anio}", 'idrbco') as $k) {
            $s = $sumas[$k->idrbco] ?? ['a' => 0, 'c' => 0];
            if ($s['a'] !== (int) $k->abono || $s['c'] !== (int) $k->cargo) {
                $this->informe->excepcion('Cartola: totales distintos a la suma de sus líneas', $anio, "te_mcartola{$anio}", $k->idrbco,
                    "N° {$k->numero}: abonos {$k->abono} vs líneas {$s['a']}; cargos {$k->cargo} vs líneas {$s['c']}");
            }
        }
    }

    private function cartolaFaltante(int $anio, int $idrbco): array
    {
        if (isset($this->mapCartola[$anio][$idrbco])) {
            return $this->mapCartola[$anio][$idrbco];
        }

        $cuenta = reset($this->mapCuentaBanc);
        $id = $this->insertar('cartolas', [
            'cuenta_bancaria_id' => $cuenta, 'numero' => 0,
            'fecha_inicio' => "{$anio}-01-01", 'fecha_fin' => "{$anio}-12-31",
            'archivo_origen' => "MIGRACION: cartola inexistente idrbco={$idrbco}",
            'legacy_id' => $idrbco, 'legacy_anio' => $anio,
        ]);

        return $this->mapCartola[$anio][$idrbco] = [$id, $cuenta];
    }

    private function comprobantes(int $anio): void
    {
        foreach ($this->filas("te_mcbpg{$anio}", 'idcp') as $c) {
            $tipo = match ((int) $c->tipo) {
                1 => 'cobro',
                2 => 'pago',
                default => null,
            };
            if (! $tipo) {
                $this->informe->excepcion('Comprobante de tipo desconocido (se migró como pago)', $anio, "te_mcbpg{$anio}", $c->idcp, "tipo {$c->tipo}");
                $tipo = 'pago';
            }

            $cuenta = $this->mapCuentaBanc[$c->idcb] ?? null;
            if (! $cuenta) {
                $this->informe->excepcion('Comprobante de una cuenta bancaria inexistente', $anio, "te_mcbpg{$anio}", $c->idcp, "idcb {$c->idcb}; se asignó a la primera cuenta");
                $cuenta = reset($this->mapCuentaBanc);
            }

            $tercero = $this->mapTercero[$c->idcc] ?? null;
            if (! $tercero && (int) $c->idcc !== 0) {
                $this->informe->excepcion('Comprobante con cliente/proveedor inexistente', $anio, "te_mcbpg{$anio}", $c->idcp, "idcc {$c->idcc}");
            }

            $fecha = $this->fecha($c->fecha) ?? "{$anio}-01-01";
            if ((int) substr($fecha, 0, 4) !== $anio) {
                $this->informe->excepcion('Comprobante guardado en la tabla de otro año (se ubica por su fecha real)', $anio, "te_mcbpg{$anio}", $c->idcp, "fecha {$fecha}, N° {$c->numero}");
            }

            $anulado = (string) $c->condicion === '0';
            $this->mapComprobante[$anio][$c->idcp] = $this->insertar('comprobantes', [
                'tipo' => $tipo,
                'numero' => $this->texto($c->numero, 20),
                'fecha' => $fecha,
                'tercero_id' => $tercero,
                'cuenta_bancaria_id' => $cuenta,
                'monto' => $c->monto,
                'anulado' => $anulado,
                'motivo_anulacion' => $anulado ? 'Anulado en el sistema anterior' : null,
                'legacy_usuario_id' => $c->idusuario,
                'legacy_id' => $c->idcp,
                'legacy_anio' => $anio,
            ]);
            $this->informe->contar("Año {$anio}", 'Comprobantes');
        }

        $sumaDetalle = [];
        foreach ($this->filas("te_mcbpgd{$anio}", 'idcpd') as $d) {
            $comprobante = $this->mapComprobante[$anio][$d->idcp] ?? null;
            if (! $comprobante) {
                $this->informe->excepcion('Detalle sin comprobante (no se migró)', $anio, "te_mcbpgd{$anio}", $d->idcpd, "idcp {$d->idcp}, monto ".((int) $d->abono + (int) $d->cargo));

                continue;
            }

            $cuenta = $this->mapCuenta[$d->idcta] ?? null;
            if (! $cuenta) {
                $this->informe->excepcion('Detalle con cuenta de flujo inexistente (quedó en "CUENTA INEXISTENTE")', $anio, "te_mcbpgd{$anio}", $d->idcpd, "idcta {$d->idcta}");
                $cuenta = $this->cuentaComodin();
            }

            if ((int) $d->abono !== 0 && (int) $d->cargo !== 0) {
                $this->informe->excepcion('Detalle con abono y cargo a la vez (se sumaron)', $anio, "te_mcbpgd{$anio}", $d->idcpd, "abono {$d->abono}, cargo {$d->cargo}");
            }

            $monto = (int) $d->abono + (int) $d->cargo;
            $this->insertar('comprobante_detalles', [
                'comprobante_id' => $comprobante,
                'cuenta_flujo_id' => $cuenta,
                'monto' => $monto,
                'descripcion' => $this->texto($d->descripcion, 200),
                'anulado' => (int) $d->condicion === 0,
                'legacy_id' => $d->idcpd,
                'legacy_anio' => $anio,
            ]);
            $this->informe->contar("Año {$anio}", 'Detalles de comprobante');
            if ((int) $d->condicion !== 0) {
                $sumaDetalle[$d->idcp] = ($sumaDetalle[$d->idcp] ?? 0) + $monto;
            }
        }

        foreach ($this->filas("te_mcbpg{$anio}", 'idcp') as $c) {
            if ((string) $c->condicion !== '0' && ($sumaDetalle[$c->idcp] ?? 0) !== (int) $c->monto) {
                $this->informe->excepcion('Comprobante: monto distinto a la suma de su detalle', $anio, "te_mcbpg{$anio}", $c->idcp,
                    "N° {$c->numero}: monto {$c->monto}, detalle ".($sumaDetalle[$c->idcp] ?? 0));
            }
        }
    }

    private function conciliaciones(int $anio): void
    {
        $lineas = collect($this->filas("te_mcartolad{$anio}", 'idbco'))->keyBy('idbco');
        $comprobantes = collect($this->filas("te_mcbpg{$anio}", 'idcp'))->keyBy('idcp');
        $vinculadas = [];

        // Formato antiguo (tabla 2020): el vínculo se guardaba solo en el
        // comprobante (idbco) y la columna "conciliado" de la línea no es un
        // indicador de conciliación.
        $unSentido = $this->esFormatoUnSentido($lineas, $comprobantes);

        foreach ($comprobantes as $c) {
            if ((int) $c->idbco <= 0) {
                continue;
            }

            $l = $lineas[$c->idbco] ?? null;
            $tabla = "te_mcbpg{$anio}";

            if (! $l) {
                $this->informe->excepcion('Comprobante apunta a una línea de cartola inexistente', $anio, $tabla, $c->idcp, "idbco {$c->idbco}, N° {$c->numero}, monto {$c->monto}");

                continue;
            }
            if (! $unSentido && (int) $l->idcp !== (int) $c->idcp) {
                $this->informe->excepcion('Vínculo no recíproco: no se concilió', $anio, $tabla, $c->idcp,
                    "comprobante → línea {$l->idbco}, pero la línea → comprobante {$l->idcp}");

                continue;
            }
            if (isset($vinculadas[$l->idbco])) {
                $this->informe->excepcion('Dos comprobantes apuntan a la misma línea: solo se concilió el primero', $anio, $tabla, $c->idcp, "línea {$l->idbco}");

                continue;
            }
            if ((string) $c->condicion === '0') {
                $this->informe->excepcion('Comprobante anulado que estaba conciliado: no se concilió', $anio, $tabla, $c->idcp, "línea {$l->idbco}");

                continue;
            }

            $montoLinea = (int) $l->cargo + (int) $l->abono;
            $cuentaLinea = $this->mapCartola[$anio][$l->idrbco][1] ?? null;
            $diferencias = [];
            if ($montoLinea !== (int) $c->monto) {
                $diferencias[] = "monto línea {$montoLinea} vs comprobante {$c->monto}";
            }
            if ($cuentaLinea && $cuentaLinea !== ($this->mapCuentaBanc[$c->idcb] ?? null)) {
                // La cartola manda: el movimiento ocurrió en la cuenta de la cartola.
                DB::table('comprobantes')->where('id', $this->mapComprobante[$anio][$c->idcp])->update(['cuenta_bancaria_id' => $cuentaLinea]);
                $this->informe->excepcion('Comprobante con cuenta bancaria distinta a la de su cartola (se usó la de la cartola)', $anio, $tabla, $c->idcp,
                    "N° {$c->numero}: comprobante idcb {$c->idcb}, cartola idcb ".array_search($cuentaLinea, $this->mapCuentaBanc, true));
            }
            if (((int) $l->cargo > 0) !== ((int) $c->tipo === 2)) {
                $diferencias[] = ((int) $l->cargo > 0 ? 'cargo' : 'abono').' conciliado con un '.((int) $c->tipo === 2 ? 'pago' : 'cobro');
            }
            if ($diferencias) {
                $this->informe->excepcion('Conciliación migrada con diferencias', $anio, $tabla, $c->idcp, implode('; ', $diferencias));
            }

            $this->insertar('conciliaciones', [
                'cartola_linea_id' => $this->mapLinea[$anio][$l->idbco],
                'comprobante_id' => $this->mapComprobante[$anio][$c->idcp],
                'migrada' => true,
            ]);
            $vinculadas[$l->idbco] = true;
            $this->informe->contar("Año {$anio}", 'Conciliaciones');
        }

        foreach ($unSentido ? [] : $lineas as $l) {
            if ((int) $l->conciliado === 1 && ! isset($vinculadas[$l->idbco])) {
                $this->informe->excepcion('Línea marcada conciliada sin comprobante válido (queda pendiente)', $anio, "te_mcartolad{$anio}", $l->idbco,
                    "{$l->fecha}, {$l->glosa}, cargo {$l->cargo}, abono {$l->abono}, idcp {$l->idcp}");
            }
        }
    }

    private function esFormatoUnSentido($lineas, $comprobantes): bool
    {
        $primera = $lineas->first();

        return $primera && property_exists($primera, 'ano')
            && $lineas->every(fn ($l) => (int) $l->idcp === 0)
            && $comprobantes->contains(fn ($c) => (int) $c->idbco > 0);
    }

    private function presupuesto(int $anio): void
    {
        $map = [];
        foreach ($this->filas("te_mppto{$anio}", 'idrse') as $p) {
            $cuenta = $this->mapCuenta[$p->idcta] ?? null;
            if (! $cuenta) {
                $this->informe->excepcion('Presupuesto de una cuenta inexistente (quedó en "CUENTA INEXISTENTE")', $anio, "te_mppto{$anio}", $p->idrse, "idcta {$p->idcta}");
                $cuenta = $this->cuentaComodin();
            }
            $map[$p->idrse] = $this->insertar('presupuestos', [
                'anio' => $anio, 'cuenta_flujo_id' => $cuenta, 'monto' => $p->monto,
                'anulado' => (int) $p->condicion === 0, 'legacy_id' => $p->idrse, 'legacy_anio' => $anio,
            ]);
            $this->informe->contar("Año {$anio}", 'Presupuestos');
        }

        $otroAnio = 0;
        foreach ($this->filas("te_mpptod{$anio}", 'id') as $d) {
            $ppto = $map[$d->idrse] ?? null;
            if (! $ppto) {
                $this->informe->excepcion('Línea de presupuesto sin cabecera (no se migró)', $anio, "te_mpptod{$anio}", $d->id, "idrse {$d->idrse}, monto {$d->monto}");

                continue;
            }
            $fecha = $this->fecha($d->fecha) ?? "{$anio}-01-01";
            $otroAnio += (int) substr($fecha, 0, 4) !== $anio ? 1 : 0;
            $this->insertar('presupuesto_lineas', [
                'presupuesto_id' => $ppto, 'fecha' => $fecha,
                'cuenta_bancaria_id' => $this->mapCuentaBanc[$d->idcb] ?? null,
                'monto' => $d->monto, 'descripcion' => $this->texto($d->descripcion, 200),
                'anulado' => (int) $d->condicion === 0, 'legacy_id' => $d->id, 'legacy_anio' => $anio,
            ]);
            $this->informe->contar("Año {$anio}", 'Líneas de presupuesto');
        }

        if ($otroAnio) {
            $this->informe->excepcion('Presupuesto con fechas de otro año (copiado de un año anterior)', $anio, "te_mpptod{$anio}", null, "{$otroAnio} líneas");
        }
    }

    private function plantillas(): void
    {
        $map = [];
        foreach ($this->filas('te_mplan', 'idpa') as $p) {
            $map[$p->idpa] = $this->insertar('plantillas', [
                'tipo' => (int) $p->tipo === 1 ? 'cobro' : 'pago',
                'nombre' => $this->texto($p->descripcion, 150) ?? 'Plantilla '.$p->idpa,
                'tercero_id' => $this->mapTercero[$p->idcc] ?? null,
                'monto' => $p->monto,
                'activa' => (int) $p->condicion === 1,
                'legacy_id' => $p->idpa,
            ]);
            $this->informe->contar('Plantillas', 'Plantillas');
        }

        foreach ($this->filas('te_mplantilla', 'id') as $d) {
            if (! isset($map[$d->idpa])) {
                continue;
            }
            $this->insertar('plantilla_detalles', [
                'plantilla_id' => $map[$d->idpa],
                'cuenta_flujo_id' => $this->mapCuenta[$d->idcta] ?? $this->cuentaComodin(),
                'monto' => (int) $d->abono + (int) $d->cargo,
                'descripcion' => $this->texto($d->descripcion, 200),
                'legacy_id' => $d->id,
            ]);
            $this->informe->contar('Plantillas', 'Detalles de plantilla');
        }
    }

    // ------------------------------------------------------------------ verificación

    private function destino(string $tabla, int $anio, string $expresion): string
    {
        return (string) DB::table($tabla)->where('empresa_id', $this->e)->where('legacy_anio', $anio)->selectRaw("COALESCE({$expresion}, 0) v")->value('v');
    }

    private function origen(string $sql): string
    {
        return (string) ($this->o->selectOne($sql)->v ?? 0);
    }

    private function verificar(): void
    {
        $i = $this->informe;
        $cuenta = fn (string $t) => DB::table($t)->where('empresa_id', $this->e)->count();

        $i->verificar('Grupos de flujo', $this->origen('SELECT COUNT(*) v FROM te_cpccgpo'), $cuenta('grupos_flujo') - (isset($this->mapGrupo['__SIN__']) ? 1 : 0));
        $i->verificar('Cuentas de flujo', $this->origen('SELECT COUNT(*) v FROM te_cpccoco'), $cuenta('cuentas_flujo') - ($this->cuentaFlujoComodin ? 1 : 0));
        $i->verificar('Clientes y proveedores', $this->origen('SELECT COUNT(*) v FROM cn_cctacte'), $cuenta('terceros'));
        $i->verificar('Cuentas bancarias', $this->origen('SELECT COUNT(*) v FROM te_cbanco'), $cuenta('cuentas_bancarias'));

        foreach ($this->anios() as $y) {
            if ($this->existe("te_mcartola{$y}")) {
                $faltantes = DB::table('cartolas')->where('empresa_id', $this->e)->where('legacy_anio', $y)->where('archivo_origen', 'like', 'MIGRACION:%')->count();
                $i->verificar("{$y} cartolas", $this->origen("SELECT COUNT(*) v FROM te_mcartola{$y}"), (int) $this->destino('cartolas', $y, 'COUNT(*)') - $faltantes);
                $i->verificar("{$y} suma saldos finales", $this->origen("SELECT SUM(final) v FROM te_mcartola{$y}"), Monto::aCentavos($this->destino('cartolas', $y, 'SUM(saldo_final)')) / 100);
            }
            if ($this->existe("te_mcartolad{$y}")) {
                $i->verificar("{$y} líneas de cartola", $this->origen("SELECT COUNT(*) v FROM te_mcartolad{$y}"), $this->destino('cartola_lineas', $y, 'COUNT(*)'));
                $i->verificar("{$y} suma de cargos", $this->origen("SELECT SUM(cargo) v FROM te_mcartolad{$y}"), Monto::aCentavos($this->destino('cartola_lineas', $y, 'SUM(cargo)')) / 100);
                $i->verificar("{$y} suma de abonos", $this->origen("SELECT SUM(abono) v FROM te_mcartolad{$y}"), Monto::aCentavos($this->destino('cartola_lineas', $y, 'SUM(abono)')) / 100);
            }
            if ($this->existe("te_mcbpg{$y}")) {
                foreach ([1 => 'cobro', 2 => 'pago'] as $t => $tipo) {
                    $i->verificar("{$y} {$tipo}s: cantidad", $this->origen("SELECT COUNT(*) v FROM te_mcbpg{$y} WHERE tipo={$t}"),
                        (string) DB::table('comprobantes')->where('empresa_id', $this->e)->where('legacy_anio', $y)->where('tipo', $tipo)->count());
                    $i->verificar("{$y} {$tipo}s: monto total", $this->origen("SELECT SUM(monto) v FROM te_mcbpg{$y} WHERE tipo={$t}"),
                        Monto::aCentavos((string) DB::table('comprobantes')->where('empresa_id', $this->e)->where('legacy_anio', $y)->where('tipo', $tipo)->sum('monto')) / 100);
                }
                $i->verificar("{$y} suma del detalle", $this->origen("SELECT SUM(d.abono+d.cargo) v FROM te_mcbpgd{$y} d JOIN te_mcbpg{$y} c ON c.idcp=d.idcp"),
                    Monto::aCentavos($this->destino('comprobante_detalles', $y, 'SUM(monto)')) / 100);

                // Conciliaciones válidas en el origen: vínculo recíproco (o solo desde el
                // comprobante en el formato antiguo) y comprobante vigente.
                $unSentido = $this->esFormatoUnSentido(
                    collect($this->filas("te_mcartolad{$y}", 'idbco')), collect($this->filas("te_mcbpg{$y}", 'idcp')));
                $i->verificar("{$y} conciliaciones válidas", $this->origen($unSentido
                    ? "SELECT COUNT(DISTINCT l.idbco) v FROM te_mcbpg{$y} c JOIN te_mcartolad{$y} l ON l.idbco = c.idbco WHERE c.idbco > 0 AND COALESCE(c.condicion, 1) <> 0"
                    : "SELECT COUNT(*) v FROM te_mcartolad{$y} l JOIN te_mcbpg{$y} c ON c.idcp = l.idcp AND c.idbco = l.idbco WHERE l.idcp > 0 AND COALESCE(c.condicion, 1) <> 0"
                ), (string) DB::table('conciliaciones as x')->join('cartola_lineas as l', 'l.id', '=', 'x.cartola_linea_id')
                    ->where('x.empresa_id', $this->e)->where('l.legacy_anio', $y)->count());
            }
            if ($this->existe("te_mppto{$y}")) {
                $i->verificar("{$y} presupuesto total", $this->origen("SELECT SUM(monto) v FROM te_mppto{$y}"), Monto::aCentavos($this->destino('presupuestos', $y, 'SUM(monto)')) / 100);
            }
        }
    }
}
