<?php

use App\Support\Monto;

if (! function_exists('pesos')) {
    /** Monto en formato chileno para las vistas: $ 1.234.567 */
    function pesos(string|int|float|null $monto): string
    {
        return Monto::formato($monto);
    }
}
