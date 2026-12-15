<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Comprobante de cobro (ingreso) o pago (egreso) (antes te_mcbpgAAAA).
 */
#[Fillable(['tipo', 'numero', 'fecha', 'tercero_id', 'cuenta_bancaria_id', 'monto', 'glosa'])]
class Comprobante extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'comprobantes';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'anulado' => 'boolean',
            'anulado_at' => 'datetime',
        ];
    }

    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    public function cuentaBancaria(): BelongsTo
    {
        return $this->belongsTo(CuentaBancaria::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(ComprobanteDetalle::class);
    }

    public function conciliacion(): HasOne
    {
        return $this->hasOne(Conciliacion::class);
    }

    public function totalDetalle(): string
    {
        return (string) $this->detalles()->where('anulado', false)->sum('monto');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['tipo', 'numero', 'fecha', 'tercero_id', 'cuenta_bancaria_id', 'monto', 'glosa', 'anulado', 'motivo_anulacion'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
