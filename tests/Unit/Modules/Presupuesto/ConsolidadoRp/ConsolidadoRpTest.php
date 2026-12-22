<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoRp;

use App\Pdf\Issuer;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpPdf;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpSpreadsheet;
use Modules\Presupuesto\ConsolidadoRp\FilaConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\InvalidConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros, las filas y los archivos del reporte de compromisos, sin base.
 */
final class ConsolidadoRpTest extends TestCase
{
    public function test_lee_los_filtros_del_formulario(): void
    {
        $filtros = FiltrosConsolidadoRp::desde(['fecha_inicial' => ' 2025-01-01 ', 'fecha_final' => '2025-12-31', 'dependencia' => '16', 'vigencia' => '1', 'tipo' => '2.1', 'filtro_saldo' => '1', 'filtro_pagar' => '9', 'area' => 'x']);

        $this->assertSame(['2025-01-01', ['16'], ['1'], '2.1', '1', ''], [$filtros->fechaInicial, $filtros->dependencias, $filtros->vigenciasGasto, $filtros->tipo, $filtros->saldo, $filtros->porPagar]);
        $this->assertEquals($filtros, FiltrosConsolidadoRp::desde($filtros->toQuery()));
        $this->assertSame('Del 01/01/2025 al 31/12/2025', $filtros->rango());
    }

    /**
     * @param  list<string>  $campos
     */
    #[DataProvider('fechasInvalidas')]
    public function test_rechaza_unas_fechas_que_no_sirven(string $inicial, string $final, array $campos): void
    {
        try {
            FiltrosConsolidadoRp::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final]);
            $this->fail('Debió rechazar las fechas.');
        } catch (InvalidConsolidadoRp $error) {
            $this->assertSame($campos, array_keys($error->errors));
        }
    }

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function fechasInvalidas(): array
    {
        return [
            'vacías' => ['', '', ['fecha_inicial', 'fecha_final']],
            'no existe' => ['2025-02-31', '2025-03-01', ['fecha_inicial']],
            'al revés' => ['2025-03-01', '2025-02-01', ['fecha_final']],
        ];
    }

    /**
     * Como en la legacy, un saldo negativo no es "con saldo" ni "sin saldo".
     */
    public function test_un_saldo_negativo_solo_sale_con_todo(): void
    {
        $fila = self::fila(100.0, 150.0, 150.0);
        $admite = fn (string $saldo): bool => FiltrosConsolidadoRp::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'filtro_saldo' => $saldo])->admite($fila);

        $this->assertSame([-50.0, 0.0], [$fila->saldo(), $fila->porPagar()]);
        $this->assertSame([true, false, false], [$admite(''), $admite('1'), $admite('2')]);
    }

    /**
     * 0,3 - 0,1 - 0,2 no es cero en coma flotante; el saldo sí.
     */
    public function test_el_saldo_se_redondea_a_dos_decimales(): void
    {
        $this->assertSame(0.0, self::fila(0.3, 0.1 + 0.2, 0.0)->saldo());
    }

    public function test_el_pdf_y_el_excel_se_arman_con_los_totales(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $consolidado = new ConsolidadoRp(
            FiltrosConsolidadoRp::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'filtro_saldo' => '1']),
            [self::fila(1000.0, 600.0, 500.5), self::fila(200.0, 0.0, 0.0)],
            pagosSinRp: [new PagoSinRp(true, '32', '2025-08-01', 'Nómina', PagoSinRp::SIN_APROBACION, 80.0)],
        );

        $this->assertSame(['compromiso' => 1200.0, 'obligacion' => 600.0, 'saldo' => 600.0, 'pago' => 500.5, 'por_pagar' => 99.5], $consolidado->totales());
        $this->assertStringEndsWith('Tipo de gasto: todos · Compromiso con saldo', $consolidado->clasificadores());
        $this->assertSame('reporte-compromisos-2025-01-01-2025-12-31.xlsx', $consolidado->nombreArchivo('xlsx'));
        $this->assertStringStartsWith('%PDF', (new ConsolidadoRpPdf($issuer, $consolidado))->build()->render()->Output('', 'S'));

        $hoja = (new ConsolidadoRpSpreadsheet($issuer, $consolidado, '21/12/2026 10:00'))->build()->getActiveSheet();
        $fila = fn (int $numero): array => array_map(fn (string $columna): mixed => $hoja->getCell($columna.$numero)->getValue(), ['J', 'K', 'L', 'M', 'N']);
        $this->assertSame('Sueldo', $hoja->getCell('C7')->getValue());
        $this->assertEquals([1000.0, 600.0, 400.0, 500.5, 99.5], $fila(7));
        $this->assertEquals([1200.0, 600.0, 600.0, 500.5, 99.5], $fila(9));
    }

    private static function fila(float $compromiso, float $obligacion, float $pago): FilaConsolidadoRp
    {
        return new FilaConsolidadoRp('1', '2025', '11', '2025-02-01', '2.1.1.01-1.2.1', 'Sueldo', '123', 'JUAN PEREZ', 'Objeto', 'C-1', $compromiso, $compromiso, $obligacion, $pago);
    }
}
