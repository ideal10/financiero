<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use App\Pdf\Issuer;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionFilters;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionPdf;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionSpreadsheet;
use Modules\Presupuesto\Modificaciones\FilaModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\ListadoModificaciones;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestal;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalSpreadsheet;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

final class ExportacionModificacionTest extends TestCase
{
    public function test_los_totales_del_listado_dejan_fuera_los_anulados(): void
    {
        $listado = $this->listado();

        $this->assertSame(['valor' => 350.0, 'credito' => 350.0, 'contracredito' => 300.0], $listado->totals());
        $this->assertSame('Vigencia 2026 · Buscar: acuerdo · 3 modificaciones · Los totales no incluyen los anulados', $listado->subtitle());
        $this->assertSame([], $listado->notes());
        $this->assertSame(['No se pudo leer la base de 21 - Concejo: los valores de los rubros quedan en blanco.'], (new ListadoModificaciones($listado->filters, [], ['21 - Concejo']))->notes());
    }

    public function test_el_excel_del_listado_tiene_sus_columnas_y_totales(): void
    {
        $sheet = (new BusquedaModificacionSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->listado(), '20/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame(
            ['Id', 'Número', 'Fecha', 'Descripción', 'Modificación', 'Valor del acto', 'Ingreso / crédito', 'Gasto / contracrédito', 'Estado'],
            $sheet->rangeToArray('A6:I6', null, false, false)[0],
        );
        $this->assertSame(['Adición', 300.0, 'Activo'], [$sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue(), $sheet->getCell('I7')->getValue()]);
        $this->assertSame(['TOTAL', 350.0, 350.0, 300.0], [$sheet->getCell('A10')->getValue(), $sheet->getCell('F10')->getValue(), $sheet->getCell('G10')->getValue(), $sheet->getCell('H10')->getValue()]);
    }

    public function test_el_pdf_del_listado_se_genera(): void
    {
        $pdf = (new BusquedaModificacionPdf(new Issuer('Municipio de Prueba', '800000000'), $this->listado(), null, 'jdoe', '10.0.0.1', '20/12/2026 09:00'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_el_certificado_se_arma_con_las_lineas_leidas(): void
    {
        $certificado = ModificacionPresupuestal::fromLineas($this->acto(3, 'S', traslado: 100.0), TipoModificacion::Traslado, [
            $this->linea('C', 100.0, '2.1.1.01'),
            $this->linea('R', 100.0, '2.1.2.02'),
        ]);

        $this->assertTrue($certificado->isTransfer());
        $this->assertSame([100.0, 100.0], [$certificado->totalIncome(), $certificado->totalExpense()]);

        $libro = new ModificacionPresupuestalSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $certificado, '20/12/2026 09:00');
        $this->assertSame('certificado_traslado_presupuestal_30.xlsx', $libro->fileName());
        $this->assertNotNull($libro->build()->getActiveSheet());
    }

    public function test_el_excel_del_certificado_muestra_el_motivo_de_las_fuentes_descuadradas(): void
    {
        $lineas = [$this->linea('C', 100.0, '2.1.1.01'), $this->linea('R', 100.0, '2.1.2.02', '1.3.2')];
        $textos = function (ModificacionPresupuestal $certificado): array {
            $hoja = (new ModificacionPresupuestalSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $certificado, '20/12/2026 09:00'))->build()->getActiveSheet();

            return array_merge(...$hoja->rangeToArray('A1:B'.$hoja->getHighestRow(), null, false, false));
        };

        $justificada = ModificacionPresupuestal::fromLineas($this->acto(3, 'S', traslado: 100.0), TipoModificacion::Traslado, $lineas, [], 'Lo ordena el acuerdo');
        $this->assertTrue($justificada->hasUnbalancedSources());
        $this->assertContains('Guardada con fuentes descuadradas', $textos($justificada));
        $this->assertContains('Lo ordena el acuerdo', $textos($justificada));

        $sinMotivo = ModificacionPresupuestal::fromLineas($this->acto(3, 'S', traslado: 100.0), TipoModificacion::Traslado, $lineas);
        $this->assertNotContains('Guardada con fuentes descuadradas', $textos($sinMotivo));
    }

    private function listado(): ListadoModificaciones
    {
        return new ListadoModificaciones(
            BusquedaModificacionFilters::fromInput(['texto' => 'acuerdo'], '2026'),
            [
                new FilaModificacion($this->acto(3, 'S', adicion: 300.0), TipoModificacion::Adicion, 300.0, 300.0),
                new FilaModificacion($this->acto(2, 'F', traslado: 50.0), TipoModificacion::Traslado, 50.0, 0.0),
                new FilaModificacion($this->acto(1, 'N', adicion: 999.0), TipoModificacion::Adicion, 999.0, 999.0),
            ],
        );
    }

    private function acto(int $id, string $estado, float $adicion = 0.0, float $traslado = 0.0): ActoModificable
    {
        return new ActoModificable($id, (string) ($id * 10), 'Acuerdo '.$id, '2026-03-10', '2026', 'M', $estado, $adicion, 0.0, $traslado);
    }

    private function linea(string $tipo, float $valor, string $cuenta, string $fuente = '1.2.1'): LineaModificacion
    {
        return (new LineaModificacion('16', $tipo, '1', '16', '1', 'CSF', $cuenta, $fuente, '', '', '', $valor))
            ->conNombres(['rubro' => $cuenta.'-'.$fuente, 'nombre_rubro' => 'Cuenta '.$cuenta, 'nombre_fuente' => 'Ingresos corrientes']);
    }
}
