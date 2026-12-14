<?php

namespace App\Support;

/**
 * Utilidades para RUT chileno.
 */
final class Rut
{
    /** "76.123.456-k" -> "76123456-K" */
    public static function normalizar(string $rut): string
    {
        $limpio = strtoupper(preg_replace('/[^0-9kK]/', '', $rut));

        if (strlen($limpio) < 2) {
            return $limpio;
        }

        return substr($limpio, 0, -1).'-'.substr($limpio, -1);
    }

    public static function esValido(string $rut): bool
    {
        $rut = self::normalizar($rut);

        if (! preg_match('/^(\d{1,8})-([\dK])$/', $rut, $partes)) {
            return false;
        }

        return self::digitoVerificador($partes[1]) === $partes[2];
    }

    public static function digitoVerificador(string $numero): string
    {
        $suma = 0;
        $factor = 2;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $suma += (int) $numero[$i] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }
}
