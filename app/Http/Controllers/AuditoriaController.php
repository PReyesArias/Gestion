<?php

namespace App\Http\Controllers;

use App\Tenancy\EmpresaActual;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * Registro de auditoría de la empresa activa.
 */
class AuditoriaController extends Controller
{
    public function __invoke(EmpresaActual $empresa): View
    {
        $eventos = Activity::with('causer')
            ->where('empresa_id', $empresa->idObligatorio())
            ->latest('id')
            ->paginate(50);

        return view('auditoria.index', ['eventos' => $eventos]);
    }
}
