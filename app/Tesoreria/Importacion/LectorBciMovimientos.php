<?php

namespace App\Tesoreria\Importacion;

/**
 * Movimientos / minicartola BCI (formato de importaexcelminicartolabci.php):
 * desde la fila 10, A fecha "dd-mm-aaaa", B glosa, C N° documento,
 * D monto con signo (negativo = cargo). Viene del más nuevo al más antiguo.
 */
class LectorBciMovimientos extends LectorBase
{
    public function leer(string $ruta): ResultadoLectura
    {
        $hoja = $this->hoja($ruta);
        $movimientos = [];

        for ($fila = $hoja->getHighestDataRow(); $fila >= 1; $fila--) {
            $fecha = $this->fecha($this->celda($hoja, 'A', $fila));
            if (! $fecha) {
                continue;
            }

            $monto = $this->monto($this->celda($hoja, 'D', $fila));
            $movimientos[] = new MovimientoLeido(
                fecha: $fecha,
                oficina: 'Internet',
                glosa: $this->texto($this->celda($hoja, 'B', $fila)),
                referencia: $this->texto($this->celda($hoja, 'C', $fila)),
                cargo: $monto < 0 ? -$monto : 0,
                abono: $monto > 0 ? $monto : 0,
            );
        }

        return new ResultadoLectura($movimientos);
    }
}
