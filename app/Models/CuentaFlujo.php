<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Cuenta del plan de flujo de caja (antes te_cpccoco).
 */
#[Fillable(['grupo_flujo_id', 'codigo', 'nombre', 'tipo', 'descripcion', 'ambito', 'activo'])]
class CuentaFlujo extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'cuentas_flujo';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoFlujo::class, 'grupo_flujo_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('maestros');
    }
}
