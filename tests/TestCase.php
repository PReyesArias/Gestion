<?php

namespace Tests;

use App\Models\Empresa;
use App\Models\User;
use App\Tenancy\EmpresaActual;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Crea un usuario con acceso y un rol en la empresa indicada.
     */
    protected function usuarioEn(Empresa $empresa, string $rol = 'administrador', array $atributos = []): User
    {
        $this->seed(RolesYPermisosSeeder::class);

        $usuario = User::factory()->create($atributos);
        $usuario->empresas()->attach($empresa, ['activo' => true]);
        app(EmpresaActual::class)->con($empresa, fn () => $usuario->assignRole($rol));

        return $usuario;
    }

    /**
     * Inicia sesión como el usuario y con la empresa ya elegida.
     */
    protected function entrarComo(User $usuario, Empresa $empresa): static
    {
        return $this->actingAs($usuario)->withSession(['empresa_id' => $empresa->id]);
    }

    /**
     * Ejecuta un bloque con la empresa activa (para preparar datos).
     */
    protected function enEmpresa(Empresa $empresa, callable $callback): mixed
    {
        return app(EmpresaActual::class)->con($empresa, $callback);
    }
}
