<?php

namespace App\Migracion;

/**
 * Acumula lo que hizo la migración: conteos, excepciones y verificaciones.
 * Se escribe como Markdown (para leer) y CSV (para revisar en Excel).
 */
class Informe
{
    /** @var array<int, array{tipo: string, anio: int|null, tabla: string, id: int|string|null, detalle: string}> */
    public array $excepciones = [];

    /** @var array<string, array<string, int>> */
    public array $conteos = [];

    /** @var array<int, array{nombre: string, origen: string, destino: string, ok: bool}> */
    public array $verificaciones = [];

    public function __construct(public string $base, public string $empresa) {}

    public function excepcion(string $tipo, ?int $anio, string $tabla, int|string|null $id, string $detalle): void
    {
        $this->excepciones[] = compact('tipo', 'anio', 'tabla', 'id', 'detalle');
    }

    public function contar(string $grupo, string $clave, int $n = 1): void
    {
        $this->conteos[$grupo][$clave] = ($this->conteos[$grupo][$clave] ?? 0) + $n;
    }

    public function verificar(string $nombre, string|int $origen, string|int $destino): bool
    {
        $ok = (string) $origen === (string) $destino;
        $this->verificaciones[] = ['nombre' => $nombre, 'origen' => (string) $origen, 'destino' => (string) $destino, 'ok' => $ok];

        return $ok;
    }

    public function todoCuadra(): bool
    {
        return collect($this->verificaciones)->every('ok');
    }

    public function markdown(): string
    {
        $md = "# Informe de migración: {$this->empresa}\n\n";
        $md .= 'Base de origen: `'.$this->base.'` · Fecha: '.now()->format('d-m-Y H:i')."\n\n";
        $md .= '**Resultado de la verificación:** '.($this->todoCuadra() ? 'todos los conteos y totales cuadran con el sistema anterior.' : 'HAY DIFERENCIAS, revisar la tabla de verificación.')."\n\n";

        $md .= "## Registros migrados\n\n| Grupo | Detalle | Cantidad |\n|---|---|---:|\n";
        foreach ($this->conteos as $grupo => $claves) {
            foreach ($claves as $clave => $n) {
                $md .= "| {$grupo} | {$clave} | {$n} |\n";
            }
        }

        $md .= "\n## Verificación origen contra destino\n\n| Control | Sistema anterior | Sistema nuevo | Cuadra |\n|---|---:|---:|---|\n";
        foreach ($this->verificaciones as $v) {
            $md .= "| {$v['nombre']} | {$v['origen']} | {$v['destino']} | ".($v['ok'] ? 'Sí' : '**NO**')." |\n";
        }

        $porTipo = collect($this->excepciones)->groupBy('tipo');
        $md .= "\n## Excepciones para revisar (".count($this->excepciones).")\n\n";
        $md .= "Nada se corrigió en silencio: cada caso queda listado aquí y en el CSV adjunto.\n\n| Tipo | Cantidad |\n|---|---:|\n";
        foreach ($porTipo as $tipo => $items) {
            $md .= "| {$tipo} | ".count($items)." |\n";
        }

        foreach ($porTipo as $tipo => $items) {
            $md .= "\n### {$tipo}\n\n| Año tabla | Tabla | ID origen | Detalle |\n|---|---|---|---|\n";
            foreach ($items as $e) {
                $md .= "| {$e['anio']} | {$e['tabla']} | {$e['id']} | ".str_replace('|', '/', $e['detalle'])." |\n";
            }
        }

        return $md;
    }

    public function csv(): string
    {
        $f = fopen('php://temp', 'r+');
        fputcsv($f, ['tipo', 'anio_tabla', 'tabla', 'id_origen', 'detalle'], ';');
        foreach ($this->excepciones as $e) {
            fputcsv($f, [$e['tipo'], $e['anio'], $e['tabla'], $e['id'], $e['detalle']], ';');
        }
        rewind($f);

        return "\xEF\xBB\xBF".stream_get_contents($f); // BOM para que Excel lea tildes
    }
}
