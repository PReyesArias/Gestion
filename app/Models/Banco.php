<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de bancos, común a todas las empresas.
 */
#[Fillable(['codigo', 'nombre', 'activo'])]
class Banco extends Model
{
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
