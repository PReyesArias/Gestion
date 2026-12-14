<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Grupo del plan de cuentas de flujo de caja (antes te_cpccgpo).
 */
#[Fillable(['codigo', 'nombre', 'tipo', 'orden', 'activo'])]
class GrupoFlujo extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'grupos_flujo';

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'orden' => 'integer'];
    }

    public function cuentas(): HasMany
    {
        return $this->hasMany(CuentaFlujo::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('maestros');
    }
}
