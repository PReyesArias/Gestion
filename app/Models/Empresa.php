<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use App\Support\Rut;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Empresa cliente del sistema. No usa PerteneceAEmpresa porque ES la
 * empresa: el acceso a ella se controla por la tabla empresa_user.
 */
#[Fillable(['rut', 'razon_social', 'nombre_fantasia', 'giro', 'direccion', 'comuna', 'codigo_anterior', 'activa'])]
class Empresa extends Model
{
    use HasFactory, LogsActivity, RegistraAutor;

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    protected function rut(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => $valor === null ? null : Rut::normalizar($valor));
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('activo')->withTimestamps();
    }

    public function nombreVisible(): string
    {
        return $this->nombre_fantasia ?: $this->razon_social;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('empresas');
    }
}
