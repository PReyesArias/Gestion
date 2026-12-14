<?php

namespace Database\Factories;

use App\Models\GrupoFlujo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Requiere una empresa activa (EmpresaActual) al crear.
 *
 * @extends Factory<GrupoFlujo>
 */
class GrupoFlujoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->bothify('G-###'),
            'nombre' => fake()->words(3, true),
            'tipo' => fake()->randomElement(['ingreso', 'egreso']),
            'orden' => 0,
            'activo' => true,
        ];
    }
}
