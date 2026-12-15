<?php

namespace Tests\Feature\Aislamiento;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Tercero;
use App\Tesoreria\Tesoreria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Tesoreria\CreaDatosTesoreria;
use Tests\TestCase;

/**
 * Tesorería: la empresa A no puede ver, conciliar ni imputar datos de la B.
 */
class AislamientoTesoreriaTest extends TestCase
{
    use CreaDatosTesoreria, RefreshDatabase;

    private Empresa $a;

    private Empresa $b;

    private array $ta;

    private array $tb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Empresa::factory()->create();
        $this->b = Empresa::factory()->create();
        $this->ta = $this->tesoreriaDe($this->a);
        $this->tb = $this->tesoreriaDe($this->b);
    }

    public function test_el_panel_de_inicio_solo_resume_datos_de_la_empresa_activa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->enEmpresa($this->a, fn () => $this->ta['cuenta']->update(['nombre' => 'Cuenta de A']));
        $this->enEmpresa($this->b, fn () => $this->tb['cuenta']->update(['nombre' => 'Cuenta de B']));
        $this->linea($this->a, $this->ta['cartola'], cargo: 1000);
        $this->linea($this->b, $this->tb['cartola'], cargo: 2000);
        $this->linea($this->b, $this->tb['cartola'], abono: 3000);

        $respuesta = $this->entrarComo($usuario, $this->a)->get(route('inicio'))->assertOk();

        $respuesta->assertSee('Cuenta de A')->assertDontSee('Cuenta de B');
        $this->assertSame(1, $respuesta->viewData('tesoreria')['pendientes']);
        $this->assertSame('1020000.00', $respuesta->viewData('tesoreria')['saldo']);
    }

    public function test_no_se_puede_abrir_ni_conciliar_una_linea_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $lineaB = $this->linea($this->b, $this->tb['cartola'], cargo: 1000);

        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.conciliacion.linea', $lineaB->id))->assertNotFound();
        $this->entrarComo($usuario, $this->a)->post(route('tesoreria.conciliacion.registrar', $lineaB->id), [
            'detalle' => [['cuenta_flujo_id' => $this->ta['flujo']->id, 'monto' => 1000]],
        ])->assertNotFound();

        $this->assertSame(0, Comprobante::withoutGlobalScopes()->count());
    }

    public function test_no_se_puede_imputar_a_una_cuenta_de_flujo_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $lineaA = $this->linea($this->a, $this->ta['cartola'], cargo: 1000);

        $this->entrarComo($usuario, $this->a)->post(route('tesoreria.conciliacion.registrar', $lineaA->id), [
            'detalle' => [['cuenta_flujo_id' => $this->tb['flujo']->id, 'monto' => 1000]],
        ])->assertNotFound();

        $this->assertSame(0, Comprobante::withoutGlobalScopes()->count());
    }

    public function test_no_se_puede_asignar_un_cliente_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $lineaA = $this->linea($this->a, $this->ta['cartola'], cargo: 1000);
        $terceroB = $this->enEmpresa($this->b, fn () => Tercero::create(['nombre' => 'Cliente de B']));

        $this->entrarComo($usuario, $this->a)->post(route('tesoreria.conciliacion.registrar', $lineaA->id), [
            'tercero_id' => $terceroB->id,
            'detalle' => [['cuenta_flujo_id' => $this->ta['flujo']->id, 'monto' => 1000]],
        ])->assertNotFound();
    }

    public function test_no_se_puede_enlazar_un_comprobante_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $lineaA = $this->linea($this->a, $this->ta['cartola'], cargo: 1000);
        $pagoB = $this->enEmpresa($this->b, fn () => app(Tesoreria::class)->crearComprobante(
            ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->tb['cuenta']->id],
            [['cuenta_flujo_id' => $this->tb['flujo']->id, 'monto' => 1000]]));

        $this->entrarComo($usuario, $this->a)
            ->post(route('tesoreria.conciliacion.enlazar', $lineaA->id), ['comprobante_id' => $pagoB->id])
            ->assertNotFound();
    }

    public function test_no_se_puede_importar_en_una_cuenta_bancaria_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);

        $this->entrarComo($usuario, $this->a)->post(route('tesoreria.cartolas.importar.store'), [
            'cuenta_bancaria_id' => $this->tb['cuenta']->id,
            'formato' => 'santander',
            'archivo' => UploadedFile::fake()->create('cartola.xlsx', 10),
        ])->assertNotFound();
    }

    public function test_no_se_pueden_ver_ni_anular_comprobantes_de_otra_empresa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $pagoB = $this->enEmpresa($this->b, fn () => app(Tesoreria::class)->crearComprobante(
            ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->tb['cuenta']->id],
            [['cuenta_flujo_id' => $this->tb['flujo']->id, 'monto' => 1000]]));

        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.comprobantes.show', $pagoB->id))->assertNotFound();
        $this->entrarComo($usuario, $this->a)->post(route('tesoreria.comprobantes.anular', $pagoB->id), ['motivo' => 'x'])->assertNotFound();
        $this->assertFalse($this->enEmpresa($this->b, fn () => $pagoB->fresh()->anulado));
    }

    public function test_el_flujo_de_caja_y_los_listados_solo_muestran_la_empresa_activa(): void
    {
        $usuario = $this->usuarioEn($this->a);
        $this->enEmpresa($this->b, fn () => app(Tesoreria::class)->crearComprobante(
            ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->tb['cuenta']->id, 'glosa' => 'SECRETO-B'],
            [['cuenta_flujo_id' => $this->tb['flujo']->id, 'monto' => 777777]]));

        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.flujo-caja', ['anio' => 2026]))->assertOk()->assertDontSee('777.777');
        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.comprobantes.index', ['anio' => 2026]))->assertOk()->assertDontSee('777.777');
        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.cartolas.show', $this->tb['cartola']->id))->assertNotFound();
    }

    public function test_un_rol_de_consulta_no_puede_conciliar(): void
    {
        $usuario = $this->usuarioEn($this->a, 'consulta');
        $lineaA = $this->linea($this->a, $this->ta['cartola'], cargo: 1000);

        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.conciliacion.linea', $lineaA->id))->assertForbidden();
        $this->entrarComo($usuario, $this->a)->get(route('tesoreria.cartolas.index'))->assertOk();
    }
}
