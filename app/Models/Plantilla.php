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
 * Plantilla para crear comprobantes frecuentes (antes te_mplan).
 */
#[Fillable(['tipo', 'nombre', 'tercero_id', 'monto', 'activa'])]
class Plantilla extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'plantillas';

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PlantillaDetalle::class);
    }

    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
