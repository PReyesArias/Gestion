<?php

namespace App\Tenancy;

use RuntimeException;

/**
 * Se lanza cuando se intenta leer o escribir un dato de negocio sin una
 * empresa activa. Preferimos fallar de forma ruidosa antes que devolver
 * datos de todas las empresas.
 */
class EmpresaNoSeleccionada extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No hay una empresa activa: no se pueden consultar ni guardar datos de negocio.');
    }
}
