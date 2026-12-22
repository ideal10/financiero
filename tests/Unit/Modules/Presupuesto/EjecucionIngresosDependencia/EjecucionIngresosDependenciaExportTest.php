<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresosDependencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use InvalidArgumentException;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use Modules\Presupuesto\EjecucionIngresosDependencia\BaseIngresos;
use Modules\Presupuesto\EjecucionIngresosDependencia\DependenciaIngresos;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependencia;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependenciaPdf;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependenciaSpreadsheet;
use Modules\Presupuesto\EjecucionIngresosDependencia\FilaDependencia;
use Modules\Presupuesto\EjecucionIngresosDependencia\ValoresPeriodo;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class EjecucionIngresosDependenciaExportTest extends TestCase
{
    private static function ejecucion(): EjecucionIngresosDependencia
    {
        $predial = new ValoresPeriodo(new ValoresIngresos(1000, 200, 100, 550), new ValoresIngresos(0, 40, 10, 30));
        $ica = new ValoresPeriodo(new ValoresIngresos(0, 0, 100));
        $filas = [
            new FilaDependencia(FilaDependencia::MAYOR, '1.1', 'Tributarios', $predial->mas($ica), '1.1'),
            new FilaDependencia(FilaDependencia::RUBRO, '1.1.01-1.2.1-16-1-CSF', 'Predial', $predial, '1.1.01', '16', '1', '1.2.1', 'ICLD', 'CSF'),
            new FilaDependencia(FilaDependencia::RUBRO, '1.1.02-1.2.1-16-1-CSF', 'Industria', $ica, '1.1.02', '16', '1', '1.2.1', 'ICLD', 'CSF'),
        ];
        $filtros = FiltrosDependencia::desde(['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-12-31', 'dependencias' => ['16'], 'fuentes' => ['1.2.1']]);

        return new EjecucionIngresosDependencia($filtros, [new BaseIngresos('16', 'Alcaldía', [new DependenciaIngresos('16', 'Administración central', $filas)])], ['20 - Hospital']);
    }

    private static function hoja(string $tipo): Worksheet
    {
        return (new EjecucionIngresosDependenciaSpreadsheet(new Issuer('Entidad', '1'), self::ejecucion(), $tipo, '01/01/2026 08:00'))->build()->getActiveSheet();
    }

    /**
     * @return list<list<mixed>>
     */
    private static function filas(Worksheet $hoja): array
    {
        return $hoja->rangeToArray('A'.ListingSpreadsheet::HEADER_ROW.':'.$hoja->getHighestColumn().$hoja->getHighestRow(), null, false, false);
    }

    public function test_el_general_lleva_el_orden_de_la_pantalla(): void
    {
        $filas = self::filas(self::hoja(EjecucionIngresosDependenciaSpreadsheet::GENERAL));

        $this->assertSame(['Rubro', 'Descripción', 'Fuente', 'Inicial', 'Adición', 'Reducción', 'Definitivo', 'Recaudo', 'Saldo por recaudar', 'En ejecución %'], $filas[0]);
        $this->assertSame(['Total general', 'Sección: 16 - Alcaldía', 'Dependencia: 16 - Administración central', '1.1', '1.1.01-1.2.1-16-1-CSF', '1.1.02-1.2.1-16-1-CSF'], array_values(array_filter(array_slice(array_column($filas, 0), 1, 9))));
        $this->assertEquals(['1.1.01-1.2.1-16-1-CSF', 'Predial', '1.2.1 - ICLD', 1000, 200, 100, 1100, 550, 550, 0.5], $filas[8]);
        $this->assertEquals([1000, 200, 200, 1000, 550, 450, 0.55], array_slice($filas[2], 3));
    }

    public function test_el_detallado_separa_lo_anterior_tambien_en_el_total_general(): void
    {
        $filas = self::filas(self::hoja(EjecucionIngresosDependenciaSpreadsheet::DETALLADO));

        $this->assertSame(['Adición anterior', 'Adición actual', 'Reducción anterior', 'Reducción actual', 'Definitivo', 'Recaudo anterior', 'Recaudo actual', 'Saldo por recaudar', 'En ejecución %'], array_slice($filas[0], 4));
        $this->assertEquals([1000, 40, 200, 10, 200, 1000, 30, 550, 450, 0.55], array_slice($filas[2], 3));
        $this->assertEquals([1000, 40, 200, 10, 100, 1100, 30, 550, 550, 0.5], array_slice($filas[8], 3));
    }

    public function test_el_rubro_en_alerta_va_en_amarillo(): void
    {
        $hoja = self::hoja(EjecucionIngresosDependenciaSpreadsheet::GENERAL);
        $color = static fn (int $indice): string => $hoja->getStyle('A'.(ListingSpreadsheet::HEADER_ROW + $indice))->getFill()->getStartColor()->getRGB();

        $this->assertSame('F8BA00', $color(9));
        $this->assertNotSame('F8BA00', $color(8));
    }

    public function test_un_tipo_de_excel_desconocido_falla(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::hoja('otro');
    }

    public function test_el_pdf_y_los_filtros(): void
    {
        $ejecucion = self::ejecucion();

        $this->assertStringStartsWith('%PDF', (new EjecucionIngresosDependenciaPdf(new Issuer('Entidad', '1'), $ejecucion))->build()->render()->Output('', 'S'));
        $this->assertSame([
            'Fecha' => 'Desde 01/02/2025 hasta 31/12/2025',
            'Situación' => 'Todo',
            'Secciones' => 'Todo',
            'Dependencias' => '16 - Administración central',
            'Vigencias del gasto' => 'Todo',
            'Clasificadores' => 'Ninguno',
            'Fuentes' => '1.2.1',
        ], $ejecucion->descripcionFiltros());
        $this->assertSame('ejecucion_ingresos_dependencia_general_2025-02-01_2025-12-31.xlsx', $ejecucion->nombreArchivo('xlsx', 'general'));
        $datos = $ejecucion->toArray();
        $this->assertSame([1, ['20 - Hospital']], [$datos['alertas'], $datos['sin_leer']]);
        $this->assertTrue($datos['bases'][0]['dependencias'][0]['filas'][2]['alerta']);
    }
}
