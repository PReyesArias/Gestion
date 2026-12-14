<?php

namespace Database\Factories;

use App\Models\CuentaFlujo;
use App\Models\GrupoFlujo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Requiere una empresa activa (EmpresaActual) al crear.
 *
 * @extends Factory<CuentaFlujo>
 */
class CuentaFlujoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grupo_flujo_id' => GrupoFlujo::factory(),
            'codigo' => fake()->unique()->bothify('C-####'),
            'nombre' => fake()->words(3, true),
            'activo' => true,
        ];
    }
}
