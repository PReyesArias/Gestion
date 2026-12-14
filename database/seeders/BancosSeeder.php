<?php

namespace Database\Seeders;

use App\Models\Banco;
use Illuminate\Database\Seeder;

/**
 * Bancos del sistema anterior (te_bancos), sin los 12 duplicados que
 * tenía esa tabla. Se puede ejecutar varias veces sin duplicar.
 */
class BancosSeeder extends Seeder
{
    public function run(): void
    {
        $bancos = [
            'BCI' => 'Banco BCI',
            'SANTANDER' => 'Banco Santander',
            'CHILE' => 'Banco de Chile',
            'ITAU' => 'Banco Itaú Chile',
            'BICE' => 'Banco BICE',
            'BBVA' => 'Banco BBVA Chile',
            'NACION_AR' => 'Banco de la Nación Argentina',
            'ESTADO' => 'BancoEstado',
            'FALABELLA' => 'Banco Falabella',
            'SECURITY' => 'Banco Security',
            'CORPBANCA' => 'Corpbanca',
            'SCOTIABANK' => 'Scotiabank',
            'EDENRED' => 'Edenred',
        ];

        foreach ($bancos as $codigo => $nombre) {
            Banco::updateOrCreate(['codigo' => $codigo], ['nombre' => $nombre]);
        }
    }
}
