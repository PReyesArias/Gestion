<?php

namespace Tests\Feature\Tesoreria;

use App\Models\CartolaLinea;
use App\Models\Comprobante;
use App\Models\Conciliacion;
use App\Models\CuentaBancaria;
use App\Models\Empresa;
use App\Tesoreria\ErrorTesoreria;
use App\Tesoreria\Tesoreria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Reglas de la conciliación y de los comprobantes.
 */
class ConciliacionTest extends TestCase
{
    use CreaDatosTesoreria, RefreshDatabase;

    private Empresa $empresa;

    private array $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->create();
        $this->t = $this->tesoreriaDe($this->empresa);
    }

    private function pago(int $monto, ?int $cuentaId = null): Comprobante
    {
        return $this->enEmpresa($this->empresa, fn () => app(Tesoreria::class)->crearComprobante(
            ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $cuentaId ?? $this->t['cuenta']->id],
            [['cuenta_flujo_id' => $this->t['flujo']->id, 'monto' => $monto]],
        ));
    }

    public function test_el_monto_del_comprobante_es_la_suma_del_detalle(): void
    {
        $c = $this->enEmpresa($this->empresa, fn () => app(Tesoreria::class)->crearComprobante(
            ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->t['cuenta']->id],
            [['cuenta_flujo_id' => $this->t['flujo']->id, 'monto' => '1000.50'], ['cuenta_flujo_id' => $this->t['flujo']->id, 'monto' => 2000]],
        ));

        $this->assertSame('3000.50', $c->monto);
        $this->assertCount(2, $c->detalles);
    }

    public function test_concilia_un_cargo_con_un_pago_del_mismo_monto(): void
    {
        $linea = $this->linea($this->empresa, $this->t['cartola'], cargo: 30000);
        $pago = $this->pago(30000);

        $this->enEmpresa($this->empresa, fn () => app(Tesoreria::class)->conciliar($linea, $pago));

        $this->assertSame(1, $this->enEmpresa($this->empresa, fn () => Conciliacion::count()));
    }

    public function test_registrar_y_conciliar_es_todo_o_nada(): void
    {
        $linea = $this->linea($this->empresa, $this->t['cartola'], cargo: 30000);

        try {
            // Un pago de 25.000 no puede conciliarse con un cargo de 30.000.
            $this->enEmpresa($this->empresa, fn () => app(Tesoreria::class)->crearComprobante(
                ['tipo' => 'pago', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->t['cuenta']->id],
                [['cuenta_flujo_id' => $this->t['flujo']->id, 'monto' => 25000]], $linea));
            $this->fail('Debió rechazarse');
        } catch (ErrorTesoreria) {
        }

        // No quedó un comprobante huérfano.
        $this->assertSame(0, $this->enEmpresa($this->empresa, fn () => Comprobante::count()));
    }

    #[DataProvider('casosInvalidos')]
    public function test_rechaza_conciliaciones_invalidas(string $caso, string $mensaje): void
    {
        $t = app(Tesoreria::class);
        $linea = $this->linea($this->empresa, $this->t['cartola'], cargo: 30000);

        $comprobante = match ($caso) {
            'monto' => $this->pago(29999),
            'tipo' => $this->enEmpresa($this->empresa, fn () => $t->crearComprobante(
                ['tipo' => 'cobro', 'fecha' => '2026-01-15', 'cuenta_bancaria_id' => $this->t['cuenta']->id],
                [['cuenta_flujo_id' => $this->t['flujo']->id, 'monto' => 30000]])),
            'cuenta' => $this->pago(30000, $this->enEmpresa($this->empresa, fn () => CuentaBancaria::create(['banco_id' => $this->t['cuenta']->banco_id, 'numero' => 'OTRA']))->id),
            'doble' => tap($this->pago(30000), fn ($p) => $this->enEmpresa($this->empresa, fn () => $t->conciliar($linea, $p))),
            'anulado' => tap($this->pago(30000), fn ($p) => $this->enEmpresa($this->empresa, fn () => $t->anularComprobante($p, 'error'))),
        };

        if ($caso === 'doble') {
            $comprobante = $this->pago(30000); // otro pago para la misma línea ya conciliada
        }

        $this->expectException(ErrorTesoreria::class);
        $this->expectExceptionMessageMatches($mensaje);
        $this->enEmpresa($this->empresa, fn () => $t->conciliar($linea, $comprobante));
    }

    public static function casosInvalidos(): array
    {
        return [
            'monto distinto' => ['monto', '/no coincide/'],
            'cargo con cobro' => ['tipo', '/cargo/'],
            'otra cuenta bancaria' => ['cuenta', '/cuentas bancarias distintas/'],
            'línea ya conciliada' => ['doble', '/ya está conciliada/'],
            'comprobante anulado' => ['anulado', '/anulado/'],
        ];
    }

    public function test_desconciliar_deja_ambos_pendientes(): void
    {
        $t = app(Tesoreria::class);
        $linea = $this->linea($this->empresa, $this->t['cartola'], cargo: 30000);
        $pago = $this->pago(30000);
        $conciliacion = $this->enEmpresa($this->empresa, fn () => $t->conciliar($linea, $pago));

        $this->enEmpresa($this->empresa, fn () => $t->desconciliar($conciliacion));

        $this->assertSame(1, $this->enEmpresa($this->empresa, fn () => CartolaLinea::pendientes()->count()));
        $this->assertFalse($this->enEmpresa($this->empresa, fn () => $pago->fresh()->anulado));
    }

    public function test_anular_un_comprobante_conciliado_lo_desconcilia_y_registra_el_motivo(): void
    {
        $t = app(Tesoreria::class);
        $linea = $this->linea($this->empresa, $this->t['cartola'], cargo: 30000);
        $pago = $this->pago(30000);
        $this->enEmpresa($this->empresa, fn () => $t->conciliar($linea, $pago));

        $this->enEmpresa($this->empresa, fn () => $t->anularComprobante($pago, 'Duplicado'));

        $pago = $this->enEmpresa($this->empresa, fn () => $pago->fresh());
        $this->assertTrue($pago->anulado);
        $this->assertSame('Duplicado', $pago->motivo_anulacion);
        $this->assertSame(0, $this->enEmpresa($this->empresa, fn () => Conciliacion::count()));
    }
}
