<?php

namespace Tests\Feature\Aislamiento;

use App\Models\Empresa;
use App\Models\GrupoFlujo;
use App\Models\User;
use App\Tenancy\EmpresaActual;
use App\Tenancy\EmpresaNoSeleccionada;
use App\Tenancy\EmpresaScope;
use App\Tenancy\PerteneceAEmpresa;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

/**
 * Capas 2 y 3 del aislamiento: filtro automático en los modelos y claves
 * foráneas compuestas en la base de datos.
 */
class AislamientoModeloTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $a;

    private Empresa $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Empresa::factory()->create();
        $this->b = Empresa::factory()->create();
    }

    public function test_cada_empresa_ve_solo_sus_registros(): void
    {
        $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->count(3)->create());
        $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->count(2)->create());

        $this->assertSame(3, $this->enEmpresa($this->a, fn () => GrupoFlujo::count()));
        $this->assertSame(2, $this->enEmpresa($this->b, fn () => GrupoFlujo::count()));
    }

    public function test_buscar_por_id_un_registro_de_otra_empresa_no_lo_encuentra(): void
    {
        $deB = $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create());

        $this->assertNull($this->enEmpresa($this->a, fn () => GrupoFlujo::find($deB->id)));
    }

    public function test_sin_empresa_activa_las_consultas_fallan_en_vez_de_devolver_todo(): void
    {
        $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->create());
        app(EmpresaActual::class)->olvidar();

        $this->expectException(EmpresaNoSeleccionada::class);
        GrupoFlujo::all();
    }

    public function test_sin_empresa_activa_no_se_puede_crear(): void
    {
        $this->expectException(EmpresaNoSeleccionada::class);
        GrupoFlujo::create(['codigo' => 'X', 'nombre' => 'X', 'tipo' => 'ingreso']);
    }

    public function test_al_crear_se_ignora_el_empresa_id_que_venga_en_los_datos(): void
    {
        $grupo = $this->enEmpresa($this->a, function () {
            $g = new GrupoFlujo(['codigo' => 'G1', 'nombre' => 'Ventas', 'tipo' => 'ingreso']);
            $g->empresa_id = $this->b->id; // intento de escribir en otra empresa
            $g->save();

            return $g;
        });

        $this->assertSame($this->a->id, $grupo->fresh()->empresa_id);
    }

    public function test_un_registro_no_se_puede_mover_a_otra_empresa(): void
    {
        $grupo = $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->create());

        $this->expectException(LogicException::class);
        $this->enEmpresa($this->a, function () use ($grupo) {
            $grupo->empresa_id = $this->b->id;
            $grupo->save();
        });
    }

    public function test_la_base_de_datos_rechaza_una_cuenta_que_apunte_a_un_grupo_de_otra_empresa(): void
    {
        $grupoDeB = $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create());

        // Aunque el código fallara y se saltara el filtro, MySQL lo impide.
        $this->expectException(QueryException::class);
        DB::table('cuentas_flujo')->insert([
            'empresa_id' => $this->a->id,
            'grupo_flujo_id' => $grupoDeB->id,
            'codigo' => 'C1',
            'nombre' => 'Cruce indebido',
            'activo' => true,
        ]);
    }

    public function test_el_mismo_codigo_puede_existir_en_dos_empresas(): void
    {
        $this->enEmpresa($this->a, fn () => GrupoFlujo::factory()->create(['codigo' => '1.01']));
        $this->enEmpresa($this->b, fn () => GrupoFlujo::factory()->create(['codigo' => '1.01']));

        $this->assertSame(2, GrupoFlujo::withoutGlobalScope(EmpresaScope::class)->where('codigo', '1.01')->count());
    }

    public function test_todo_modelo_con_columna_empresa_id_usa_el_filtro_por_empresa(): void
    {
        // Red de seguridad para el futuro: si alguien crea un modelo de
        // negocio y olvida PerteneceAEmpresa, esta prueba falla.
        $excepciones = [User::class, Empresa::class];
        $sinFiltro = [];

        foreach (glob(app_path('Models/*.php')) as $archivo) {
            $clase = 'App\\Models\\'.basename($archivo, '.php');
            if (in_array($clase, $excepciones, true)) {
                continue;
            }
            $modelo = new $clase;
            if (Schema::hasColumn($modelo->getTable(), 'empresa_id')
                && ! in_array(PerteneceAEmpresa::class, class_uses_recursive($clase), true)) {
                $sinFiltro[] = $clase;
            }
        }

        $this->assertSame([], $sinFiltro, 'Modelos con empresa_id sin PerteneceAEmpresa');
    }
}
