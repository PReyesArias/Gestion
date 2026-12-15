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
 * Cuenta bancaria de la empresa (antes te_cbanco).
 */
#[Fillable(['banco_id', 'numero', 'nombre', 'tipo', 'moneda', 'formato_importacion', 'cuenta_flujo_id', 'activa'])]
class CuentaBancaria extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'cuentas_bancarias';

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(Banco::class);
    }

    public function cartolas(): HasMany
    {
        return $this->hasMany(Cartola::class);
    }

    public function nombreVisible(): string
    {
        return $this->nombre ?: ($this->banco?->nombre.' '.$this->numero);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
