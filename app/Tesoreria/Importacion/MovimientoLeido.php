<?php

namespace App\Tesoreria\Importacion;

/**
 * Un movimiento leído de un archivo de banco. Montos en centavos (enteros).
 */
final class MovimientoLeido
{
    public function __construct(
        public string $fecha,
        public ?string $oficina,
        public ?string $glosa,
        public ?string $referencia,
        public int $cargo,
        public int $abono,
        public ?int $saldo = null,
    ) {}

    /** Clave para detectar el mismo movimiento cargado dos veces. */
    public function huella(): string
    {
        return implode('|', [$this->fecha, $this->cargo, $this->abono, mb_strtoupper(trim((string) $this->glosa)), trim((string) $this->referencia)]);
    }
}
