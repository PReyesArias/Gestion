<?php

namespace App\Support;

/**
 * Aritmética exacta de montos sin depender de la extensión bcmath:
 * los montos se convierten a centavos enteros antes de operar.
 */
final class Monto
{
    public static function aCentavos(string|int|float|null $monto): int
    {
        if ($monto === null || $monto === '') {
            return 0;
        }

        if (is_int($monto)) {
            return $monto * 100;
        }

        $texto = is_float($monto) ? number_format($monto, 2, '.', '') : trim($monto);
        $negativo = str_starts_with($texto, '-');
        $texto = ltrim($texto, '-+');
        [$entero, $decimales] = array_pad(explode('.', $texto, 2), 2, '0');
        $centavos = ((int) $entero) * 100 + (int) str_pad(substr($decimales, 0, 2), 2, '0');

        return $negativo ? -$centavos : $centavos;
    }

    public static function desdeCentavos(int $centavos): string
    {
        $signo = $centavos < 0 ? '-' : '';
        $centavos = abs($centavos);

        return $signo.intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function iguales(string|int|float|null $a, string|int|float|null $b): bool
    {
        return self::aCentavos($a) === self::aCentavos($b);
    }

    /** Formato chileno: $ 1.234.567 (con decimales solo si existen). */
    public static function formato(string|int|float|null $monto): string
    {
        $c = self::aCentavos($monto);
        $decimales = $c % 100 === 0 ? 0 : 2;

        return '$ '.number_format($c / 100, $decimales, ',', '.');
    }
}
