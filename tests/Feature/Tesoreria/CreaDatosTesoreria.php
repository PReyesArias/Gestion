<?php

namespace Tests\Feature\Tesoreria;

use App\Models\Banco;
use App\Models\Cartola;
use App\Models\CartolaLinea;
use App\Models\CuentaBancaria;
use App\Models\CuentaFlujo;
use App\Models\Empresa;
use App\Models\GrupoFlujo;

/**
 * Crea datos mínimos de Tesorería para una empresa (con la empresa activa).
 */
trait CreaDatosTesoreria
{
    /** @return array{cuenta: CuentaBancaria, cartola: Cartola, flujo: CuentaFlujo} */
    protected function tesoreriaDe(Empresa $empresa): array
    {
        return $this->enEmpresa($empresa, function () {
            $banco = Banco::firstOrCreate(['codigo' => 'BCI'], ['nombre' => 'Banco BCI']);
            $cuenta = CuentaBancaria::create(['banco_id' => $banco->id, 'numero' => (string) random_int(10000, 99999), 'formato_importacion' => 'santander']);
            $grupo = GrupoFlujo::factory()->create(['tipo' => 'egreso']);
            $flujo = CuentaFlujo::factory()->create(['grupo_flujo_id' => $grupo->id, 'tipo' => 'egreso']);
            $cartola = Cartola::create([
                'cuenta_bancaria_id' => $cuenta->id, 'numero' => 1,
                'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-01-31',
                'saldo_inicial' => 1000000, 'total_abonos' => 50000, 'total_cargos' => 30000, 'saldo_final' => 1020000,
            ]);

            return compact('cuenta', 'cartola', 'flujo');
        });
    }

    protected function linea(Empresa $empresa, Cartola $cartola, int $cargo = 0, int $abono = 0): CartolaLinea
    {
        return $this->enEmpresa($empresa, fn () => $cartola->lineas()->create([
            'fecha' => '2026-01-15', 'glosa' => 'Movimiento', 'cargo' => $cargo, 'abono' => $abono,
        ]));
    }
}
