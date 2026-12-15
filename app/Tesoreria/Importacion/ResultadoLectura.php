<?php

namespace App\Tesoreria\Importacion;

/**
 * Lo que entrega un lector: los movimientos y, si el archivo lo trae, el
 * resumen de la cartola (saldos y totales) para validar la lectura.
 */
final class ResultadoLectura
{
    /**
     * @param  MovimientoLeido[]  $movimientos
     */
    public function __construct(
        public array $movimientos,
        public ?string $fechaInicio = null,
        public ?string $fechaFin = null,
        public ?int $saldoInicial = null,
        public ?int $totalCargos = null,
        public ?int $totalAbonos = null,
        public ?int $saldoFinal = null,
    ) {}
}
