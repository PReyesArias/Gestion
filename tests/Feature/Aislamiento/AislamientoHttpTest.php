<?php

namespace Tests\Feature\Aislamiento;

use App\Models\CuentaFlujo;
use App\Models\Empresa;
use App\Models\GrupoFlujo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Capas 1 y 4: la empresa activa se verifica en cada petición y un usuario
 * no puede ver ni modificar datos de otra empresa manipulando la URL.
 */
class AislamientoHttpTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $a;

    private Empresa $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Empresa::factory()->create(['razon_social' => 'Empresa A']);
        $this->b = Empresa::factory()->create(['razon_social' => 'Empresa B']);
    }

    public function test_el_listado_muestra_solo_los_datos_de_la_empresa_activa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->create(['nombre' => 'Grupo de A']));
        $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create(['nombre' => 'Grupo de B']));

        $this->entrarComo($usuario, $this->a)
            ->get(route('maestros.grupos-flujo.index'))
            ->assertOk()
            ->assertSee('Grupo de A')
            ->assertDontSee('Grupo de B');
    }

    public function test_abrir_por_url_un_registro_de_otra_empresa_responde_404(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $grupoDeB = $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create());

        $this->entrarComo($usuario, $this->a)
            ->get(route('maestros.grupos-flujo.edit', $grupoDeB->id))
            ->assertNotFound();
    }

    public function test_modificar_por_url_un_registro_de_otra_empresa_responde_404_y_no_cambia_nada(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $grupoDeB = $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create(['nombre' => 'Original']));

        $this->entrarComo($usuario, $this->a)
            ->put(route('maestros.grupos-flujo.update', $grupoDeB->id), [
                'codigo' => 'X', 'nombre' => 'Hackeado', 'tipo' => 'ingreso', 'activo' => 1,
            ])
            ->assertNotFound();

        $this->assertSame('Original', $this->enEmpresa($this->b, fn () => $grupoDeB->fresh()->nombre));
    }

    public function test_no_se_puede_agregar_una_cuenta_a_un_grupo_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $grupoDeB = $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create());

        $this->entrarComo($usuario, $this->a)
            ->post(route('maestros.cuentas-flujo.store', $grupoDeB->id), ['codigo' => 'C1', 'nombre' => 'Intrusa'])
            ->assertNotFound();

        $this->assertSame(0, $this->enEmpresa($this->b, fn () => CuentaFlujo::count()));
    }

    public function test_enviar_empresa_id_en_el_formulario_no_permite_crear_en_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);

        $this->entrarComo($usuario, $this->a)
            ->post(route('maestros.grupos-flujo.store'), [
                'empresa_id' => $this->b->id, 'codigo' => 'G1', 'nombre' => 'Nuevo', 'tipo' => 'egreso', 'activo' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->enEmpresa($this->a, fn () => GrupoFlujo::count()));
        $this->assertSame(0, $this->enEmpresa($this->b, fn () => GrupoFlujo::count()));
    }

    public function test_no_se_puede_elegir_una_empresa_sin_acceso(): void
    {
        $usuario = $this->usuarioEn($this->a);

        $this->actingAs($usuario)
            ->post(route('empresas.entrar'), ['empresa_id' => $this->b->id])
            ->assertSessionHasErrors('empresa_id');

        $this->assertNull(session('empresa_id'));
    }

    public function test_poner_a_mano_otra_empresa_en_la_sesion_no_da_acceso(): void
    {
        $usuario = $this->usuarioEn($this->a);

        $this->actingAs($usuario)->withSession(['empresa_id' => $this->b->id])
            ->get(route('inicio'))
            ->assertRedirect(route('empresas.seleccionar'));
    }

    public function test_si_se_quita_el_acceso_deja_de_ver_la_empresa_de_inmediato(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->entrarComo($usuario, $this->a)->get(route('inicio'))->assertOk();

        $usuario->empresas()->updateExistingPivot($this->a->id, ['activo' => false]);

        $this->get(route('inicio'))->assertRedirect(route('empresas.seleccionar'));
    }

    public function test_una_empresa_desactivada_no_es_accesible(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->a->update(['activa' => false]);

        $this->entrarComo($usuario, $this->a)->get(route('inicio'))->assertRedirect(route('empresas.seleccionar'));
    }

    public function test_los_roles_son_por_empresa(): void
    {
        // Administrador en A, solo consulta en B.
        $usuario = $this->usuarioEn($this->a, 'administrador');
        $usuario->empresas()->attach($this->b, ['activo' => true]);
        $this->enEmpresa($this->b, fn () => $usuario->assignRole('consulta'));

        $this->entrarComo($usuario, $this->a)->get(route('maestros.grupos-flujo.create'))->assertOk();

        $this->entrarComo($usuario, $this->b)->get(route('maestros.grupos-flujo.create'))->assertForbidden();
        $this->entrarComo($usuario, $this->b)->get(route('maestros.grupos-flujo.index'))->assertOk();
    }

    public function test_la_auditoria_muestra_solo_eventos_de_la_empresa_activa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->create(['nombre' => 'Visible en A']));
        $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create(['nombre' => 'Secreto de B']));

        $this->entrarComo($usuario, $this->a)
            ->get(route('auditoria'))
            ->assertOk()
            ->assertSee('Visible en A')
            ->assertDontSee('Secreto de B');
    }
}
