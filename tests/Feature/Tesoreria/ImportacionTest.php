<?php

namespace Tests\Feature\Tesoreria;

use App\Models\CartolaLinea;
use App\Models\Empresa;
use App\Tesoreria\ErrorTesoreria;
use App\Tesoreria\Importacion\ImportadorCartola;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportacionTest extends TestCase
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

    private function xlsx(array $filas): string
    {
        // Se escriben como texto, tal como vienen en las planillas de los bancos.
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        foreach ($filas as $i => $fila) {
            foreach (array_values($fila) as $j => $valor) {
                if ($valor !== null) {
                    $hoja->setCellValueExplicit([$j + 1, $i + 1], (string) $valor, DataType::TYPE_STRING);
                }
            }
        }
        $ruta = tempnam(sys_get_temp_dir(), 'cartola').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    private function importar(string $ruta, string $formato): array
    {
        return $this->enEmpresa($this->empresa, fn () => app(ImportadorCartola::class)->importar($this->t['cuenta'], $ruta, $formato, 'prueba.xlsx'));
    }

    public function test_santander_calcula_saldos_desde_la_ultima_cartola_y_omite_duplicados(): void
    {
        $ruta = $this->xlsx([
            ['Fecha', 'Sucursal', 'Descripción', 'N° Documento', 'Cargo ($)', 'Abono ($)'],
            ['02/02/2026', 'Internet', 'PAGO PROVEEDOR', '123', '$ 10.000', null],
            ['03/02/2026', 'Internet', 'DEPOSITO', '124', null, '25.500'],
            ['Saldo Diario ($)', null, null, null, null, null],
        ]);

        $r = $this->importar($ruta, 'santander');

        $this->assertSame(2, $r['importados']);
        $this->assertSame('1020000.00', $r['cartola']->saldo_inicial); // saldo final de la cartola anterior
        $this->assertSame('1035500.00', $r['cartola']->saldo_final);
        $this->assertTrue($r['cartola']->cuadra());

        // Cargar el mismo archivo de nuevo no duplica nada.
        $this->expectException(ErrorTesoreria::class);
        $this->expectExceptionMessageMatches('/ya estaban cargados/');
        $this->importar($ruta, 'santander');
    }

    public function test_bci_movimientos_con_signo(): void
    {
        $filas = array_fill(0, 9, ['', '', '', '']);
        $filas[] = ['05-02-2026', 'TRANSFERENCIA RECIBIDA', '1', '150.000'];
        $filas[] = ['04-02-2026', 'PAGO EN LINEA', '2', '-45.990'];

        $r = $this->importar($this->xlsx($filas), 'bci_movimientos');

        $lineas = $this->enEmpresa($this->empresa, fn () => CartolaLinea::where('cartola_id', $r['cartola']->id)->orderBy('fecha')->get());
        $this->assertSame('45990.00', $lineas[0]->cargo);
        $this->assertSame('150000.00', $lineas[1]->abono);
    }

    public function test_edenred_utilizacion_es_cargo(): void
    {
        $r = $this->importar($this->xlsx([
            ['Fecha', 'Tipo', 'Monto', 'Detalle'],
            ['10/02/2026', 'Utilización', '8.500', 'SUPERMERCADO'],
            ['01/02/2026', 'Carga', '100.000', 'CARGA MENSUAL'],
        ]), 'edenred');

        $this->assertSame('8500.00', $r['cartola']->total_cargos);
        $this->assertSame('100000.00', $r['cartola']->total_abonos);
    }

    public function test_bci_cartola_rechaza_un_resumen_que_no_cuadra(): void
    {
        $ruta = $this->xlsx([
            ['01/03/2026', 'Of. Central', 'CHEQUE', '10', null, '5.000', null, null, null, '995.000'],
            ['01/03/2026 al 31/03/2026', null, null, '1.000.000', null, '5.000', null, '0', null, '999.999'],
        ]);

        $this->expectException(ErrorTesoreria::class);
        $this->expectExceptionMessageMatches('/no cuadra/');
        $this->importar($ruta, 'bci_cartola');
    }

    public function test_bci_cartola_valida(): void
    {
        $r = $this->importar($this->xlsx([
            ['01/03/2026', 'Of. Central', 'CHEQUE', '10', null, '5.000', null, null, null, '995.000'],
            ['15/03/2026', 'Of. Central', 'DEPOSITO', '11', null, null, null, '20.000', null, '1.015.000'],
            ['01/03/2026 al 31/03/2026', null, null, '1.000.000', null, '5.000', null, '20.000', null, '1.015.000'],
        ]), 'bci_cartola');

        $this->assertSame('1000000.00', $r['cartola']->saldo_inicial);
        $this->assertSame('2026-03-31', $r['cartola']->fecha_fin->toDateString());
    }

    public function test_un_archivo_que_no_es_excel_se_rechaza_sin_guardar_nada(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($ruta, "\x00\x01basura");

        try {
            $this->importar($ruta, 'santander');
        } catch (ErrorTesoreria) {
        }

        $this->assertSame(0, $this->enEmpresa($this->empresa, fn () => CartolaLinea::count()));
    }
}
