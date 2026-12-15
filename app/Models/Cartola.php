<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Support\Monto;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Cartola bancaria: cabecera por cuenta y periodo (antes te_mcartolaAAAA).
 */
#[Fillable(['cuenta_bancaria_id', 'numero', 'fecha_inicio', 'fecha_fin', 'saldo_inicial', 'total_abonos', 'total_cargos', 'saldo_final', 'es_apertura', 'cerrada', 'anulada', 'archivo_origen'])]
class Cartola extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'cartolas';

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'saldo_inicial' => 'decimal:2',
            'total_abonos' => 'decimal:2',
            'total_cargos' => 'decimal:2',
            'saldo_final' => 'decimal:2',
            'es_apertura' => 'boolean',
            'cerrada' => 'boolean',
            'anulada' => 'boolean',
        ];
    }

    public function cuentaBancaria(): BelongsTo
    {
        return $this->belongsTo(CuentaBancaria::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(CartolaLinea::class)->orderBy('fecha')->orderBy('linea')->orderBy('id');
    }

    /** saldo inicial + abonos - cargos = saldo final */
    public function cuadra(): bool
    {
        return Monto::aCentavos($this->saldo_inicial) + Monto::aCentavos($this->total_abonos)
            - Monto::aCentavos($this->total_cargos) === Monto::aCentavos($this->saldo_final);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
