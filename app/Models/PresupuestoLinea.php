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
 * Monto presupuestado para una fecha (antes te_mpptodAAAA).
 */
#[Fillable(['presupuesto_id', 'fecha', 'cuenta_bancaria_id', 'monto', 'descripcion', 'anulado'])]
class PresupuestoLinea extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'presupuesto_lineas';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'anulado' => 'boolean',
        ];
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
