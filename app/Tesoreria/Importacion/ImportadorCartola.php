<?php

namespace App\Tesoreria\Importacion;

use App\Models\Cartola;
use App\Models\CartolaLinea;
use App\Models\CuentaBancaria;
use App\Support\Monto;
use App\Tesoreria\ErrorTesoreria;
use Illuminate\Support\Facades\DB;

/**
 * Crea una cartola a partir de un archivo del banco.
 *
 * - Valida el archivo antes de guardar nada.
 * - Si el archivo trae resumen, exige que cuadre con sus movimientos.
 * - Si no lo trae, el saldo inicial es el saldo final de la última cartola
 *   de la cuenta (el sistema anterior lo buscaba con IDs de cuenta fijos en
 *   el código).
 * - Omite movimientos que ya estén cargados en esa cuenta (archivos que se
 *   solapan) e informa cuántos omitió.
 * - Todo en una transacción.
 */
class ImportadorCartola
{
    public const LECTORES = [
        'bci_cartola' => LectorBciCartola::class,
        'bci_movimientos' => LectorBciMovimientos::class,
        'santander' => LectorSantander::class,
        'edenred' => LectorEdenred::class,
    ];

    public const NOMBRES = [
        'bci_cartola' => 'BCI: cartola histórica',
        'bci_movimientos' => 'BCI: últimos movimientos',
        'santander' => 'Santander: movimientos',
        'edenred' => 'Edenred: movimientos',
    ];

    /** @return array{cartola: Cartola, importados: int, omitidos: int} */
    public function importar(CuentaBancaria $cuenta, string $ruta, string $formato, ?string $nombreArchivo = null): array
    {
        $lector = self::LECTORES[$formato] ?? throw new ErrorTesoreria('Formato de archivo desconocido.');
        $lectura = (new $lector)->leer($ruta);

        if (! $lectura->movimientos) {
            throw new ErrorTesoreria('El archivo no tiene movimientos reconocibles para el formato elegido.');
        }

        foreach ($lectura->movimientos as $m) {
            if ($m->cargo < 0 || $m->abono < 0 || ($m->cargo > 0 && $m->abono > 0) || ($m->cargo === 0 && $m->abono === 0)) {
                throw new ErrorTesoreria("Movimiento del {$m->fecha} con montos no válidos (\"{$m->glosa}\").");
            }
        }

        return DB::transaction(function () use ($cuenta, $lectura, $nombreArchivo) {
            // Movimientos ya cargados en esta cuenta, para no duplicar.
            $fechas = array_map(fn ($m) => $m->fecha, $lectura->movimientos);
            $existentes = CartolaLinea::query()
                ->whereHas('cartola', fn ($q) => $q->where('cuenta_bancaria_id', $cuenta->id)->where('anulada', false))
                ->whereBetween('fecha', [min($fechas), max($fechas)])
                ->where('anulada', false)
                ->get()
                ->map(fn ($l) => (new MovimientoLeido($l->fecha->toDateString(), null, $l->glosa, $l->referencia,
                    Monto::aCentavos($l->cargo), Monto::aCentavos($l->abono)))->huella())
                ->countBy()
                ->all();

            $nuevos = [];
            $omitidos = 0;
            foreach ($lectura->movimientos as $m) {
                $h = $m->huella();
                if (($existentes[$h] ?? 0) > 0) {
                    $existentes[$h]--;
                    $omitidos++;

                    continue;
                }
                $nuevos[] = $m;
            }

            if (! $nuevos) {
                throw new ErrorTesoreria("Todos los movimientos del archivo ({$omitidos}) ya estaban cargados en esta cuenta.");
            }

            $cargos = array_sum(array_map(fn ($m) => $m->cargo, $nuevos));
            $abonos = array_sum(array_map(fn ($m) => $m->abono, $nuevos));

            if ($lectura->saldoInicial !== null) {
                if ($omitidos > 0) {
                    throw new ErrorTesoreria("La cartola trae {$omitidos} movimientos que ya estaban cargados. Revisa si esta cartola ya se importó.");
                }
                if ($lectura->totalCargos !== $cargos || $lectura->totalAbonos !== $abonos) {
                    throw new ErrorTesoreria('Los totales del resumen del archivo no coinciden con la suma de sus movimientos. No se importó nada.');
                }
                if ($lectura->saldoInicial + $abonos - $cargos !== $lectura->saldoFinal) {
                    throw new ErrorTesoreria('El resumen del archivo no cuadra: saldo inicial + abonos - cargos no da el saldo final. No se importó nada.');
                }
                $saldoInicial = $lectura->saldoInicial;
            } else {
                $ultima = Cartola::where('cuenta_bancaria_id', $cuenta->id)->where('anulada', false)
                    ->orderByDesc('fecha_fin')->orderByDesc('id')->first();
                $saldoInicial = $ultima ? Monto::aCentavos($ultima->saldo_final) : 0;
            }

            $numero = (int) Cartola::where('cuenta_bancaria_id', $cuenta->id)->max('numero') + 1;
            $cartola = Cartola::create([
                'cuenta_bancaria_id' => $cuenta->id,
                'numero' => $numero,
                'fecha_inicio' => $lectura->fechaInicio ?? min($fechas),
                'fecha_fin' => $lectura->fechaFin ?? max($fechas),
                'saldo_inicial' => Monto::desdeCentavos($saldoInicial),
                'total_abonos' => Monto::desdeCentavos($abonos),
                'total_cargos' => Monto::desdeCentavos($cargos),
                'saldo_final' => Monto::desdeCentavos($saldoInicial + $abonos - $cargos),
                'archivo_origen' => $nombreArchivo ? mb_substr($nombreArchivo, 0, 200) : null,
            ]);

            usort($nuevos, fn ($a, $b) => strcmp($a->fecha, $b->fecha));
            $saldo = $saldoInicial;
            foreach ($nuevos as $i => $m) {
                $saldo += $m->abono - $m->cargo;
                $cartola->lineas()->create([
                    'linea' => $i + 1,
                    'fecha' => $m->fecha,
                    'oficina' => $m->oficina ? mb_substr($m->oficina, 0, 50) : null,
                    'glosa' => $m->glosa ? mb_substr($m->glosa, 0, 150) : null,
                    'referencia' => $m->referencia ? mb_substr($m->referencia, 0, 50) : null,
                    'cargo' => Monto::desdeCentavos($m->cargo),
                    'abono' => Monto::desdeCentavos($m->abono),
                    'saldo' => Monto::desdeCentavos($m->saldo ?? $saldo),
                ]);
            }

            return ['cartola' => $cartola, 'importados' => count($nuevos), 'omitidos' => $omitidos];
        });
    }
}
