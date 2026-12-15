<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Movimiento de una cartola (antes te_mcartoladAAAA).
 */
#[Fillable(['cartola_id', 'linea', 'fecha', 'oficina', 'glosa', 'referencia', 'cargo', 'abono', 'saldo', 'anulada'])]
class CartolaLinea extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'cartola_lineas';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cargo' => 'decimal:2',
            'abono' => 'decimal:2',
            'saldo' => 'decimal:2',
            'anulada' => 'boolean',
        ];
    }

    public function cartola(): BelongsTo
    {
        return $this->belongsTo(Cartola::class);
    }

    public function conciliacion(): HasOne
    {
        return $this->hasOne(Conciliacion::class);
    }

    public function esCargo(): bool
    {
        return (float) $this->cargo > 0;
    }

    /** Monto positivo del movimiento. */
    public function monto(): string
    {
        return $this->esCargo() ? (string) $this->cargo : (string) $this->abono;
    }

    public function scopePendientes($query)
    {
        return $query->where('anulada', false)->whereDoesntHave('conciliacion');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
