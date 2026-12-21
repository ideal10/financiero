<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use InvalidArgumentException;
use Modules\Presupuesto\EjecucionGastosDependencia\BaseEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\DependenciaEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaPdf;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaSpreadsheet;
use Modules\Presupuesto\EjecucionGastosDependencia\FilaDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\RubroDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\ValoresDependencia;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class EjecucionDependenciaExportTest extends TestCase
{
    private static function ejecucion(): EjecucionDependencia
    {
        $sueldo = ValoresDependencia::vacios()->con('inicial', 1000)->con('adicion', 50, ValoresDependencia::ANTERIOR)->con('adicion', 100)
            ->con('disponibilidad', 800)->con('compromisos', 600)->con('obligacion', 500)->con('pagos', 400);
        $primas = ValoresDependencia::vacios()->con('inicial', 100)->con('disponibilidad', 300);
        $filas = [
            new FilaDependencia(RubroDependencia::FUNCIONAMIENTO, FilaDependencia::MAYOR, FilaDependencia::CUENTA, 0, '2.1', 'Funcionamiento', $sueldo->mas($primas)),
            new FilaDependencia(RubroDependencia::FUNCIONAMIENTO, FilaDependencia::RUBRO, FilaDependencia::CUENTA, 1, '2.1.1.01-1.2.1-16-1-CSF', 'Sueldo', $sueldo, RubroDependencia::funcionamiento('2.1.1.01', '1.2.1', '16', '1', 'CSF'), 'ICLD'),
            new FilaDependencia(RubroDependencia::FUNCIONAMIENTO, FilaDependencia::RUBRO, FilaDependencia::CUENTA, 1, '2.1.1.02-1.2.1-16-1-SSF', 'Primas', $primas, RubroDependencia::funcionamiento('2.1.1.02', '1.2.1', '16', '1', 'SSF'), 'ICLD'),
        ];
        $filtros = FiltrosDependencia::desde(['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-12-31', 'dependencias' => ['16'], 'tipos' => ['2.1'], 'fuentes' => ['1.2.1']]);

        return new EjecucionDependencia($filtros, [new BaseEjecucion('16', 'Alcaldía', [new DependenciaEjecucion('16', 'Administración central', $filas)])], ['20 - Hospital']);
    }

    /**
     * @return list<list<mixed>>
     */
    private static function filas(Worksheet $hoja, string $hasta): array
    {
        return $hoja->rangeToArray('A'.ListingSpreadsheet::HEADER_ROW.':'.$hasta.$hoja->getHighestRow(), null, false, false);
    }

    public function test_los_filtros_como_los_encabezados_de_la_legacy(): void
    {
        $this->assertSame([
            'Fecha' => 'Desde 01/02/2025 hasta 31/12/2025',
            'Situación' => 'Todo',
            'Secciones' => 'Todo',
            'Dependencias' => '16 - Administración central',
            'Vigencias del gasto' => 'Todo',
            'Tipos' => '2.1',
            'Clasificadores' => 'Ninguno',
            'Fuentes' => '1.2.1',
        ], self::ejecucion()->descripcionFiltros());
    }

    public function test_el_excel_general_lleva_los_totales_y_luego_cada_seccion_y_dependencia(): void
    {
        $hoja = (new EjecucionDependenciaSpreadsheet(new Issuer('Municipio', '800'), self::ejecucion(), EjecucionDependenciaSpreadsheet::GENERAL, '21/12/2026 10:00'))->build()->getActiveSheet();
        $filas = self::filas($hoja, 'R');

        $this->assertSame(['Rubro', 'Descripción', 'Inicial', 'Adición'], array_slice($filas[0], 0, 4));
        $this->assertSame('Cuentas por pagar', $filas[0][17]);
        $this->assertSame([
            'Total general', 'Total gastos', 'Total gastos funcionamiento', 'Total gastos inversión',
            'Sección: 16 - Alcaldía', 'Total gastos', 'Total gastos funcionamiento', 'Total gastos inversión',
            'Dependencia: 16 - Administración central', 'Total gastos', 'Total gastos funcionamiento', 'Total gastos inversión',
            'Funcionamiento', 'Sueldo', 'Primas',
        ], array_map(fn (array $fila): string => (string) ($fila[1] ?? $fila[0]), array_slice($filas, 1, 15)));
        $sueldo = $filas[14];
        $this->assertSame('2.1.1.01-1.2.1-16-1-CSF', $sueldo[0]);
        $this->assertEquals([1000, 100, 0, 0, 0, 1100, 800, 600, 0.55, 500, 400, 0.36, 300, 500, 100, 100], array_slice($sueldo, 2));
        $this->assertSame(1200.0, (float) $filas[2][7]);
        $this->assertStringContainsString('Dependencias: 16 - Administración central', (string) $hoja->getCell('B4')->getValue());
        $this->assertSame('No se pudo leer la sección presupuestal 20 - Hospital: su ejecución no está incluida.', $hoja->getCell('A'.($hoja->getHighestRow()))->getValue());
    }

    /**
     * Primas tiene más disponibilidad que definitivo: va en amarillo.
     */
    public function test_los_rubros_en_alerta_van_en_amarillo(): void
    {
        $hoja = (new EjecucionDependenciaSpreadsheet(new Issuer('Municipio', '800'), self::ejecucion(), EjecucionDependenciaSpreadsheet::GENERAL, '21/12/2026 10:00'))->build()->getActiveSheet();
        $primas = ListingSpreadsheet::HEADER_ROW + 15;

        $this->assertSame('Primas', $hoja->getCell('B'.$primas)->getValue());
        $this->assertSame('F8BA00', $hoja->getStyle('A'.$primas)->getFill()->getStartColor()->getRGB());
        $this->assertNotSame('F8BA00', $hoja->getStyle('A'.($primas - 1))->getFill()->getStartColor()->getRGB());
    }

    public function test_el_excel_detallado_separa_el_periodo_anterior(): void
    {
        $hoja = (new EjecucionDependenciaSpreadsheet(new Issuer('Municipio', '800'), self::ejecucion(), EjecucionDependenciaSpreadsheet::DETALLADO, '21/12/2026 10:00'))->build()->getActiveSheet();
        $filas = self::filas($hoja, 'AM');

        $this->assertCount(39, $filas[0]);
        $this->assertSame(['Rubro', 'Descripción', 'Situación', 'Inicial', 'Adición anterior', 'Adición actual'], array_slice($filas[0], 0, 6));
        $this->assertSame('Cuentas por pagar', $filas[0][38]);
        $sueldo = $filas[14];
        $this->assertSame('CSF', $sueldo[2]);
        $this->assertEquals([1000, 50, 100], array_slice($sueldo, 3, 3));
        $this->assertEquals(1150, $sueldo[12]);
        $this->assertEquals(0.70, $sueldo[20]);
        $this->assertEquals(0.52, $sueldo[29]);
    }

    public function test_un_tipo_de_excel_desconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new EjecucionDependenciaSpreadsheet(new Issuer('Municipio', '800'), self::ejecucion(), 'otro', '');
    }

    public function test_el_pdf_se_arma(): void
    {
        $pdf = (new EjecucionDependenciaPdf(new Issuer('Municipio', '800'), self::ejecucion()))->build()->render()->Output('', 'S');

        $this->assertStringStartsWith('%PDF', $pdf);
    }
}
