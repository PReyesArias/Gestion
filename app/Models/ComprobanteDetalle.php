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
 * Imputación de un comprobante a una cuenta de flujo (antes te_mcbpgdAAAA).
 */
#[Fillable(['comprobante_id', 'cuenta_flujo_id', 'monto', 'descripcion', 'anulado'])]
class ComprobanteDetalle extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'comprobante_detalles';

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'anulado' => 'boolean',
        ];
    }

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

    public function cuentaFlujo(): BelongsTo
    {
        return $this->belongsTo(CuentaFlujo::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
