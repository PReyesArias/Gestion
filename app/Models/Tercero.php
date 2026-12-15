<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Support\Rut;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Cliente, proveedor u otra contraparte (antes cn_cctacte).
 */
#[Fillable(['rut', 'tipo_documento', 'nombre', 'abreviatura', 'direccion', 'telefono', 'email', 'es_cliente', 'es_proveedor', 'es_empleado', 'es_institucion', 'activo'])]
class Tercero extends Model
{
    use HasFactory, LogsActivity, PerteneceAEmpresa, RegistraAutor;

    protected $table = 'terceros';

    protected function casts(): array
    {
        return [
            'es_cliente' => 'boolean',
            'es_proveedor' => 'boolean',
            'es_empleado' => 'boolean',
            'es_institucion' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    protected function rut(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => $v ? Rut::normalizar($v) : null);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('tesoreria');
    }
}
