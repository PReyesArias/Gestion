<?php

namespace App\Tenancy;

use App\Models\Empresa;

/**
 * Empresa con la que está trabajando el usuario en esta petición.
 *
 * Se registra como "scoped" en el contenedor: vive solo durante una
 * petición (o un trabajo en cola) y se reinicia en la siguiente. La fija
 * el middleware EstablecerEmpresa después de verificar que el usuario
 * tiene acceso a ella.
 */
class EmpresaActual
{
    private ?int $id = null;

    public function establecer(Empresa|int $empresa): void
    {
        $this->id = $empresa instanceof Empresa ? $empresa->getKey() : $empresa;

        // Los roles y permisos (spatie/laravel-permission) también son por empresa.
        setPermissionsTeamId($this->id);
    }

    public function olvidar(): void
    {
        $this->id = null;
        setPermissionsTeamId(null);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function hay(): bool
    {
        return $this->id !== null;
    }

    /**
     * Devuelve el id o falla: nunca se debe consultar ni crear un dato de
     * negocio sin saber a qué empresa pertenece.
     */
    public function idObligatorio(): int
    {
        return $this->id ?? throw new EmpresaNoSeleccionada;
    }

    public function empresa(): ?Empresa
    {
        return $this->id ? Empresa::find($this->id) : null;
    }

    /**
     * Ejecuta un bloque con otra empresa activa y luego restaura la anterior.
     * Pensado para comandos de consola (migración de datos) y pruebas.
     */
    public function con(Empresa|int $empresa, callable $callback): mixed
    {
        $anterior = $this->id;
        $this->establecer($empresa);

        try {
            return $callback();
        } finally {
            $anterior === null ? $this->olvidar() : $this->establecer($anterior);
        }
    }
}
