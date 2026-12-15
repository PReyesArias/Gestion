<?php

namespace App\Tesoreria\Importacion;

/**
 * Movimientos Edenred (formato de importaexceledenred.php):
 * A fecha, B tipo ("Utilización" = cargo; otro = abono), C monto, D glosa.
 * Viene del más nuevo al más antiguo.
 *
 * Nota: el sistema anterior reemplazaba la glosa de todos los abonos por
 * un nombre fijo; aquí se conserva la glosa original del archivo.
 */
class LectorEdenred extends LectorBase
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

            $tipo = mb_strtolower((string) $this->celda($hoja, 'B', $fila));
            $monto = abs($this->monto($this->celda($hoja, 'C', $fila)));
            $esCargo = str_starts_with($tipo, 'utiliz');

            $movimientos[] = new MovimientoLeido(
                fecha: $fecha,
                oficina: 'Internet',
                glosa: $this->texto($this->celda($hoja, 'D', $fila)) ?? $this->texto($this->celda($hoja, 'B', $fila)),
                referencia: null,
                cargo: $esCargo ? $monto : 0,
                abono: $esCargo ? 0 : $monto,
            );
        }

        return new ResultadoLectura($movimientos);
    }
}
