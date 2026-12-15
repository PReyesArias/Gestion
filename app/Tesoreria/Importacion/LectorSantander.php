<?php

namespace App\Tesoreria\Importacion;

/**
 * Movimientos Santander (formato de importaexcelminicartolasantander.php):
 * A fecha, B sucursal, C glosa, D N° documento, E cargo, F abono.
 * Se ignoran las filas "Saldo Diario ($)" y las de títulos.
 */
class LectorSantander extends LectorBase
{
    public function leer(string $ruta): ResultadoLectura
    {
        $hoja = $this->hoja($ruta);
        $movimientos = [];

        for ($fila = 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = $this->fecha($this->celda($hoja, 'A', $fila));
            if (! $fecha) {
                continue;
            }

            $movimientos[] = new MovimientoLeido(
                fecha: $fecha,
                oficina: $this->texto($this->celda($hoja, 'B', $fila)),
                glosa: $this->texto($this->celda($hoja, 'C', $fila)),
                referencia: $this->texto($this->celda($hoja, 'D', $fila)),
                cargo: abs($this->monto($this->celda($hoja, 'E', $fila))),
                abono: abs($this->monto($this->celda($hoja, 'F', $fila))),
            );
        }

        return new ResultadoLectura($movimientos);
    }
}
