<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos base que necesita cualquier instalación. NO crea usuarios ni
 * empresas: eso se hace con los comandos gestion:crear-empresa y
 * gestion:crear-usuario, que piden la contraseña de forma interactiva.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesYPermisosSeeder::class,
            BancosSeeder::class,
        ]);
    }
}
