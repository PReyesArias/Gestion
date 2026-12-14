<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Support\Rut;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    public function definition(): array
    {
        $numero = (string) fake()->unique()->numberBetween(76000000, 77999999);

        return [
            'rut' => $numero.'-'.Rut::digitoVerificador($numero),
            'razon_social' => fake()->company(),
            'activa' => true,
        ];
    }
}
