<?php

namespace Tests\Feature\Seguridad;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Autenticación y protección general.
 */
class AccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_ninguna_ruta_de_la_aplicacion_es_accesible_sin_sesion(): void
    {
        // Equivalente a los endpoints ajax/*.php abiertos del sistema anterior.
        $publicas = ['login', 'logout', 'password', 'forgot-password', 'reset-password', 'two-factor-challenge', 'up', 'storage'];
        $abiertas = [];

        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            $primerTramo = explode('/', $uri)[0];
            if ($uri === '/' || in_array($primerTramo, $publicas, true)) {
                continue;
            }
            if (! in_array('auth', $ruta->gatherMiddleware(), true)
                && ! collect($ruta->gatherMiddleware())->contains(fn ($m) => str_starts_with($m, 'auth:'))) {
                $abiertas[] = implode('|', $ruta->methods()).' '.$uri;
            }
        }

        $this->assertSame([], $abiertas, 'Rutas sin el middleware auth');
    }

    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get('/inicio')->assertRedirect(route('login'));
        $this->get('/maestros/grupos-flujo')->assertRedirect(route('login'));
    }

    public function test_login_correcto(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])
            ->assertRedirect('/inicio');

        $this->assertAuthenticatedAs($usuario);
        $this->assertNotNull($usuario->fresh()->ultimo_acceso_at);
    }

    public function test_el_login_resiste_inyeccion_sql(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (["' OR '1'='1", "ana@example.com' -- ", '" OR 1=1 #'] as $ataque) {
            $this->post('/login', ['email' => $ataque, 'password' => $ataque]);
            $this->assertGuest();
        }
    }

    public function test_un_usuario_desactivado_no_puede_entrar(): void
    {
        User::factory()->inactivo()->create(['email' => 'ex@example.com']);

        $this->post('/login', ['email' => 'ex@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_usuario_desactivado_con_sesion_abierta_es_expulsado(): void
    {
        $empresa = Empresa::factory()->create();
        $usuario = $this->usuarioEn($empresa);
        $usuario->update(['activo' => false]);

        $this->entrarComo($usuario, $empresa)->get('/inicio')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_el_login_se_bloquea_tras_5_intentos_fallidos(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'mala']);
        }

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_no_existe_registro_publico_de_usuarios(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_los_formularios_exigen_token_csrf(): void
    {
        $empresa = Empresa::factory()->create();
        $usuario = $this->usuarioEn($empresa);

        // Laravel omite la verificación CSRF durante las pruebas; aquí se
        // reemplaza por una versión que sí verifica, para probar la protección real.
        $this->app->singleton(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->entrarComo($usuario, $empresa)
            ->post(route('maestros.grupos-flujo.store'), ['codigo' => 'G', 'nombre' => 'G', 'tipo' => 'ingreso'])
            ->assertStatus(419);
    }

    public function test_respuestas_con_cabeceras_de_seguridad(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_un_rol_sin_permiso_de_edicion_no_puede_crear(): void
    {
        $empresa = Empresa::factory()->create();
        $usuario = $this->usuarioEn($empresa, 'consulta');

        $this->entrarComo($usuario, $empresa)
            ->post(route('maestros.grupos-flujo.store'), ['codigo' => 'G', 'nombre' => 'G', 'tipo' => 'ingreso'])
            ->assertForbidden();
    }

    public function test_con_una_sola_empresa_entra_directo(): void
    {
        $empresa = Empresa::factory()->create();
        $usuario = $this->usuarioEn($empresa);

        $this->actingAs($usuario)->get(route('empresas.seleccionar'))->assertRedirect(route('inicio'));
        $this->assertSame($empresa->id, session('empresa_id'));
    }
}
