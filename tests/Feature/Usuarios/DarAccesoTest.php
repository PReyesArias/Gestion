<?php

namespace Tests\Feature\Usuarios;

use App\Models\Empresa;
use App\Models\User;
use App\Tenancy\EmpresaActual;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DarAccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_agrega_empresa_sin_quitar_las_anteriores(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        [$a, $b] = Empresa::factory()->count(2)->create();
        $usuario = User::factory()->create(['email' => 'pat@demo.cl']);
        $usuario->empresas()->attach($a->id, ['activo' => true]);
        app(EmpresaActual::class)->con($a->id, fn () => $usuario->assignRole('administrador'));

        $this->artisan('gestion:dar-acceso', ['correo' => 'pat@demo.cl', '--empresa' => [$b->id], '--rol' => 'administrador'])
            ->assertExitCode(0);

        $usuario->refresh();
        $this->assertTrue($usuario->puedeEntrarA($a));
        $this->assertTrue($usuario->puedeEntrarA($b));
        app(EmpresaActual::class)->con($b->id, function () use ($usuario) {
            $usuario->unsetRelation('roles');
            $this->assertTrue($usuario->hasRole('administrador'));
        });
    }

    public function test_rechaza_rol_invalido_y_usuario_inexistente(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $empresa = Empresa::factory()->create();
        User::factory()->create(['email' => 'pat@demo.cl']);

        $this->artisan('gestion:dar-acceso', ['correo' => 'pat@demo.cl', '--empresa' => [$empresa->id], '--rol' => 'jefe'])
            ->assertExitCode(1);
        $this->artisan('gestion:dar-acceso', ['correo' => 'nadie@demo.cl', '--empresa' => [$empresa->id], '--rol' => 'consulta'])
            ->assertExitCode(1);
        $this->assertDatabaseCount('empresa_user', 0);
    }
}
