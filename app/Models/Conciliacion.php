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
 * Vínculo entre una línea de cartola y un comprobante. Se guarda en un solo lugar (antes en dos tablas: idcp/idbco).
 */
#[Fillable(['cartola_linea_id', 'comprobante_id', 'migrada'])]
class Conciliacion extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'conciliaciones';

    protected function casts(): array
    {
        return [
            'migrada' => 'boolean',
        ];
    }

    public function linea(): BelongsTo
    {
        return $this->belongsTo(CartolaLinea::class, 'cartola_linea_id');
    }

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
