<?php

namespace App\Tenancy;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Usar en TODO modelo de negocio (tablas con columna empresa_id).
 *
 * - Filtra automáticamente por la empresa activa (EmpresaScope).
 * - Al crear, asigna SIEMPRE la empresa activa: cualquier empresa_id que
 *   venga de un formulario se sobrescribe.
 * - Impide mover un registro a otra empresa.
 *
 * Para consultar varias empresas a propósito (por ejemplo, un comando de
 * migración) se debe usar explícitamente withoutGlobalScope(EmpresaScope::class).
 */
trait PerteneceAEmpresa
{
    public static function bootPerteneceAEmpresa(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Model $model): void {
            $model->setAttribute('empresa_id', app(EmpresaActual::class)->idObligatorio());
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('empresa_id')) {
                throw new LogicException('Un registro no puede cambiarse de empresa.');
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
