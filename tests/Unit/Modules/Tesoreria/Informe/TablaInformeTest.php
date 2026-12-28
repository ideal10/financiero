<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\EncabezadoInforme;
use Modules\Tesoreria\Informe\TablaInforme;
use PHPUnit\Framework\TestCase;

final class TablaInformeTest extends TestCase
{
    public function test_the_excel_keeps_the_amounts_as_numbers_and_the_codes_as_text(): void
    {
        $sheet = $this->table()->spreadsheet(new Issuer('Municipio', '1'), $this->heading(), ['Un aviso'], '', '27/12/2026 10:00')->getActiveSheet();
        $first = ListingSpreadsheet::HEADER_ROW + 1;

        $this->assertSame('R-08 - SERVICIOS', $sheet->getCell("A{$first}")->getValue());
        $this->assertSame('0900', $sheet->getCell('A'.($first + 1))->getValue());
        $this->assertSame('=1+1', $sheet->getCell('B'.($first + 1))->getValue());
        $this->assertSame('s', $sheet->getCell('B'.($first + 1))->getDataType(), 'un concepto no se ejecuta como fórmula');
        $this->assertEquals(100.55, $sheet->getCell('D'.($first + 1))->getValue());
        $this->assertSame('Subtotal', $sheet->getCell('A'.($first + 2))->getValue());
        $this->assertEquals(100.55, $sheet->getCell('D'.($first + 2))->getValue());
        $this->assertEquals([1000, 100.55], [$sheet->getCell('C'.($first + 3))->getValue(), $sheet->getCell('D'.($first + 3))->getValue()]);
        $this->assertSame('Un aviso', $sheet->getCell('A'.($first + 5))->getValue());
    }

    public function test_the_pdf_renders_with_a_blank_signature(): void
    {
        foreach ([$this->heading(), new EncabezadoInforme('Saldos', '', '2026-03-31', 'Ninguno')] as $heading) {
            $pdf = $this->table()->pdf(new Issuer('Municipio', '1'), $heading, null, 'jdoe', '10.0.0.1', '27/12/2026 10:00')->render();
            $this->assertSame(1, $pdf->getNumPages());
            $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
        }
    }

    public function test_the_period_or_the_cut_off_date(): void
    {
        $this->assertSame('Del 01/03/2026 al 31/03/2026', $this->heading()->period());
        $this->assertSame('A 31/03/2026', (new EncabezadoInforme('Saldos', '', '2026-03-31', 'Ninguno'))->period());
    }

    public function test_it_sums_the_last_amounts_but_not_an_appraisal(): void
    {
        $table = TablaInforme::simple('detalle', 'Detalle', [ColumnaInforme::code('Predio'), ColumnaInforme::amount('Avalúo', false), ColumnaInforme::amount('Valor')], [
            ['cells' => ['01', 5000.0, 0.1], 'path' => ''],
            ['cells' => ['02', 7000.0, 0.2], 'path' => ''],
        ]);

        $this->assertSame([0.3], $table->totals);
        $this->assertSame(2, $table->count());
    }

    public function test_the_summary_groups_by_its_texts_and_sums_its_numbers(): void
    {
        $table = TablaInforme::resumen('bancos', 'Por banco', [ColumnaInforme::text('Banco'), ColumnaInforme::number('Pagos'), ColumnaInforme::amount('Valor')], [['Cuenta 10', 1, 5.0], ['Cuenta 9', 1, 1.1], ['Cuenta 10', 1, 2.2]]);

        $this->assertEquals([['Cuenta 9', 1, 1.1], ['Cuenta 10', 2, 7.2]], array_column($table->groups[0]['rows'], 'cells'));
        $this->assertSame([8.3], $table->totals);
    }

    private function table(): TablaInforme
    {
        return new TablaInforme('documentos', 'Documentos', [
            ['title' => 'NIT', 'type' => TablaInforme::CODE, 'pdf' => 20.0, 'excel' => 12],
            ['title' => 'Concepto', 'type' => TablaInforme::TEXT, 'excel' => 40],
            ['title' => 'Base', 'type' => TablaInforme::AMOUNT, 'pdf' => 28.0, 'excel' => 18],
            ['title' => 'Valor', 'type' => TablaInforme::AMOUNT, 'pdf' => 28.0, 'excel' => 18],
        ], [['title' => 'R-08 - SERVICIOS', 'rows' => [['cells' => ['0900', '=1+1', 1000.0, 100.55], 'path' => '']], 'totals' => [1000.0, 100.55]]], [1000.0, 100.55]);
    }

    private function heading(): EncabezadoInforme
    {
        return new EncabezadoInforme('Retenciones', '2026-03-01', '2026-03-31', 'Ninguno', 'CIEN PESOS M/CTE');
    }
}
