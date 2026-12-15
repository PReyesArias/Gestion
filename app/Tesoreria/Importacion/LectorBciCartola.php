<?php

namespace App\Tesoreria\Importacion;

use App\Tesoreria\ErrorTesoreria;

/**
 * Cartola histórica BCI (formato que usaba importaexcel.php):
 * A fecha, B sucursal, C glosa, D N° documento, F cargo, H abono, J saldo.
 * La última fila trae el resumen: A "dd/mm/aaaa a dd/mm/aaaa",
 * D saldo inicial, F total cargos, H total abonos, J saldo final.
 */
class LectorBciCartola extends LectorBase
{
    public function leer(string $ruta): ResultadoLectura
    {
        $hoja = $this->hoja($ruta);
        $ultima = $hoja->getHighestDataRow();
        $movimientos = [];
        $resumen = null;

        for ($fila = 1; $fila <= $ultima; $fila++) {
            $a = $this->celda($hoja, 'A', $fila);

            if (is_string($a) && preg_match('/(\d{2}\/\d{2}\/\d{4}).+?(\d{2}\/\d{2}\/\d{4})/', $a, $m)) {
                $resumen = [
                    $this->fecha($m[1]), $this->fecha($m[2]),
                    $this->monto($this->celda($hoja, 'D', $fila)), $this->monto($this->celda($hoja, 'F', $fila)),
                    $this->monto($this->celda($hoja, 'H', $fila)), $this->monto($this->celda($hoja, 'J', $fila)),
                ];

                continue;
            }

            $fecha = $this->fecha($a);
            if (! $fecha) {
                continue; // títulos, filas vacías, subtotales
            }

            $movimientos[] = new MovimientoLeido(
                fecha: $fecha,
                oficina: $this->texto($this->celda($hoja, 'B', $fila)),
                glosa: $this->texto($this->celda($hoja, 'C', $fila)),
                referencia: $this->texto($this->celda($hoja, 'D', $fila)),
                cargo: abs($this->monto($this->celda($hoja, 'F', $fila))),
                abono: abs($this->monto($this->celda($hoja, 'H', $fila))),
                saldo: $this->celda($hoja, 'J', $fila) === null ? null : $this->monto($this->celda($hoja, 'J', $fila)),
            );
        }

        if (! $resumen) {
            throw new ErrorTesoreria('No encontré la fila de resumen de la cartola BCI (la que dice "dd/mm/aaaa a dd/mm/aaaa").');
        }

        return new ResultadoLectura($movimientos, ...$resumen);
    }
}
