<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtro global: toda consulta de un modelo de negocio se limita a la
 * empresa activa. Si no hay empresa activa, la consulta falla.
 */
class EmpresaScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where(
            $model->qualifyColumn('empresa_id'),
            app(EmpresaActual::class)->idObligatorio(),
        );
    }
}
