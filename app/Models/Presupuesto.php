<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Presupuesto anual por cuenta de flujo (antes te_mpptoAAAA).
 */
#[Fillable(['anio', 'cuenta_flujo_id', 'monto', 'anulado'])]
class Presupuesto extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'presupuestos';

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'anulado' => 'boolean',
            'anio' => 'integer',
        ];
    }

    public function cuentaFlujo(): BelongsTo
    {
        return $this->belongsTo(CuentaFlujo::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(PresupuestoLinea::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
