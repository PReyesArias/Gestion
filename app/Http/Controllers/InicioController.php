<?php

namespace App\Http\Controllers;

use App\Tenancy\EmpresaActual;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(EmpresaActual $empresaActual): View
    {
        return view('inicio', ['empresa' => $empresaActual->empresa()]);
    }
}
