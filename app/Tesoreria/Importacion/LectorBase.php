<?php

namespace App\Tesoreria\Importacion;

use App\Support\Monto;
use App\Tesoreria\ErrorTesoreria;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Utilidades comunes para leer planillas de bancos.
 */
abstract class LectorBase
{
    abstract public function leer(string $ruta): ResultadoLectura;

    protected function hoja(string $ruta): Worksheet
    {
        try {
            $lector = IOFactory::createReaderForFile($ruta);
            $lector->setReadDataOnly(true);
            $libro = $lector->load($ruta);
        } catch (Throwable) {
            throw new ErrorTesoreria('No se pudo leer el archivo. Verifica que sea un Excel (.xlsx, .xls) o CSV válido.');
        }

        return $libro->getSheet(0);
    }

    protected function celda(Worksheet $hoja, string $columna, int $fila): mixed
    {
        $valor = $hoja->getCell($columna.$fila)->getValue();

        return is_string($valor) ? trim($valor) : $valor;
    }

    /**
     * Acepta número de serie de Excel, "dd-mm-aaaa", "dd/mm/aaaa" o "aaaa-mm-dd".
     * Devuelve null si no es una fecha (por ejemplo, una fila de títulos).
     */
    protected function fecha(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor) && (float) $valor > 20000 && (float) $valor < 80000) {
            return Carbon::instance(FechaExcel::excelToDateTimeObject((float) $valor))->toDateString();
        }

        $valor = (string) $valor;
        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $valor, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $valor, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;
        }

        return null;
    }

    /**
     * Convierte "$ -1.234.567", "1234567", 1234567 o "(1.234)" a centavos.
     * En pesos chilenos el punto es separador de miles.
     */
    protected function monto(mixed $valor): int
    {
        if ($valor === null || $valor === '') {
            return 0;
        }
        if (is_int($valor) || is_float($valor)) {
            return Monto::aCentavos((float) $valor);
        }

        $texto = (string) $valor;
        $negativo = str_contains($texto, '-') || (str_contains($texto, '(') && str_contains($texto, ')'));
        $texto = preg_replace('/[^0-9,]/', '', $texto);
        $texto = str_replace(',', '.', $texto);
        $centavos = Monto::aCentavos($texto === '' ? '0' : $texto);

        return $negativo ? -$centavos : $centavos;
    }

    protected function texto(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
