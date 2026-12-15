<?php

namespace App\Tesoreria;

use App\Models\CartolaLinea;
use App\Models\Comprobante;
use App\Models\Conciliacion;
use App\Models\CuentaFlujo;
use App\Support\Monto;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de Tesorería que mueven dinero o vínculos.
 *
 * Todas corren dentro de una transacción y bloquean las filas que tocan
 * (SELECT ... FOR UPDATE): dos usuarios no pueden conciliar la misma línea
 * al mismo tiempo, y si algo falla no queda nada a medias. Esto corrige el
 * problema del sistema anterior, donde el vínculo se guardaba en dos tablas
 * por separado y podía quedar "medio conciliado".
 */
class Tesoreria
{
    /**
     * Crea un comprobante con su detalle.
     *
     * @param  array{tipo: string, fecha: string, cuenta_bancaria_id: int, tercero_id?: int|null, numero?: string|null, glosa?: string|null}  $datos
     * @param  array<int, array{cuenta_flujo_id: int, monto: string|int|float, descripcion?: string|null}>  $detalles
     */
    public function crearComprobante(array $datos, array $detalles, ?CartolaLinea $conciliarCon = null): Comprobante
    {
        return DB::transaction(function () use ($datos, $detalles, $conciliarCon) {
            if (! $detalles) {
                throw new ErrorTesoreria('El comprobante debe tener al menos una línea de detalle.');
            }

            $total = 0;
            foreach ($detalles as $d) {
                $centavos = Monto::aCentavos($d['monto']);
                if ($centavos <= 0) {
                    throw new ErrorTesoreria('Cada línea del detalle debe tener un monto mayor que cero.');
                }
                // Se busca con el filtro por empresa: una cuenta de otra empresa no existe aquí.
                CuentaFlujo::where('activo', true)->findOrFail($d['cuenta_flujo_id']);
                $total += $centavos;
            }

            $comprobante = Comprobante::create($datos + ['monto' => Monto::desdeCentavos($total)]);

            foreach ($detalles as $d) {
                $comprobante->detalles()->create([
                    'cuenta_flujo_id' => $d['cuenta_flujo_id'],
                    'monto' => Monto::desdeCentavos(Monto::aCentavos($d['monto'])),
                    'descripcion' => $d['descripcion'] ?? null,
                ]);
            }

            if ($conciliarCon) {
                $this->conciliar($conciliarCon, $comprobante);
            }

            return $comprobante->fresh(['detalles', 'conciliacion']);
        });
    }

    /**
     * Concilia una línea de cartola con un comprobante (1 a 1).
     */
    public function conciliar(CartolaLinea $linea, Comprobante $comprobante): Conciliacion
    {
        return DB::transaction(function () use ($linea, $comprobante) {
            $linea = CartolaLinea::with('cartola')->lockForUpdate()->findOrFail($linea->id);
            $comprobante = Comprobante::lockForUpdate()->findOrFail($comprobante->id);

            if ($linea->anulada) {
                throw new ErrorTesoreria('La línea de cartola está anulada.');
            }
            if ($comprobante->anulado) {
                throw new ErrorTesoreria('El comprobante está anulado.');
            }
            if (Conciliacion::where('cartola_linea_id', $linea->id)->lockForUpdate()->exists()) {
                throw new ErrorTesoreria('La línea de cartola ya está conciliada.');
            }
            if (Conciliacion::where('comprobante_id', $comprobante->id)->lockForUpdate()->exists()) {
                throw new ErrorTesoreria('El comprobante ya está conciliado con otra línea.');
            }
            if ($linea->cartola->cuenta_bancaria_id !== $comprobante->cuenta_bancaria_id) {
                throw new ErrorTesoreria('La línea y el comprobante son de cuentas bancarias distintas.');
            }
            if ($linea->esCargo() !== ($comprobante->tipo === 'pago')) {
                throw new ErrorTesoreria($linea->esCargo()
                    ? 'Un cargo en la cartola solo se concilia con un comprobante de pago.'
                    : 'Un abono en la cartola solo se concilia con un comprobante de cobro.');
            }
            if (! Monto::iguales($linea->monto(), $comprobante->monto)) {
                throw new ErrorTesoreria('El monto de la línea ('.Monto::formato($linea->monto()).') no coincide con el del comprobante ('.Monto::formato($comprobante->monto).').');
            }
            if (! Monto::iguales($comprobante->totalDetalle(), $comprobante->monto)) {
                throw new ErrorTesoreria('El detalle del comprobante no suma su monto total.');
            }

            return Conciliacion::create(['cartola_linea_id' => $linea->id, 'comprobante_id' => $comprobante->id]);
        });
    }

    /**
     * Deshace una conciliación. Ni la línea ni el comprobante se modifican;
     * la auditoría registra quién la deshizo.
     */
    public function desconciliar(Conciliacion $conciliacion): void
    {
        DB::transaction(function () use ($conciliacion) {
            Conciliacion::lockForUpdate()->findOrFail($conciliacion->id)->delete();
        });
    }

    /**
     * Anula un comprobante (no se borra). Si estaba conciliado, primero se
     * desconcilia, en la misma transacción.
     */
    public function anularComprobante(Comprobante $comprobante, string $motivo): Comprobante
    {
        if (trim($motivo) === '') {
            throw new ErrorTesoreria('Indica el motivo de la anulación.');
        }

        return DB::transaction(function () use ($comprobante, $motivo) {
            $comprobante = Comprobante::lockForUpdate()->findOrFail($comprobante->id);

            if ($comprobante->anulado) {
                throw new ErrorTesoreria('El comprobante ya está anulado.');
            }

            if ($c = Conciliacion::where('comprobante_id', $comprobante->id)->lockForUpdate()->first()) {
                $c->delete();
            }

            $comprobante->forceFill([
                'anulado' => true,
                'anulado_at' => now(),
                'anulado_por' => auth()->id(),
                'motivo_anulacion' => $motivo,
            ])->save();

            return $comprobante;
        });
    }
}
