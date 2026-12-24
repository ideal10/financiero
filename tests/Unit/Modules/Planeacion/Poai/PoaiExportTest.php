<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Poai;

use App\Pdf\Issuer;
use Modules\Planeacion\Poai\FiltrosPoai;
use Modules\Planeacion\Poai\InvalidPoai;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\Poai\PoaiPdf;
use Modules\Planeacion\Poai\PoaiSpreadsheet;
use Modules\Planeacion\Poai\RenglonPoai;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PoaiExportTest extends TestCase
{
    private static function issuer(): Issuer
    {
        return new Issuer('MUNICIPIO DE PRUEBA', '800000000-1');
    }

    private static function poai(): Poai
    {
        $renglon = static fn (int $proyecto, string $meta, ?float $programado, float $valor): RenglonPoai => new RenglonPoai(
            $proyecto,
            "202600{$proyecto}",
            "PROYECTO {$proyecto}",
            1,
            'SALUD',
            [1 => 'SOCIAL'],
            '19',
            'Salud',
            '1905',
            'Salud pública',
            '0301',
            'Intersubsectorial',
            '1905021',
            'Campañas',
            '190502100',
            'Campañas realizadas',
            'Número',
            $meta,
            "Meta {$meta}",
            1.0,
            20.0,
            $programado,
            ['Vacunar', 'Visitar'],
            '1.2.4.2.02',
            'SGP salud',
            'CSF',
            $valor,
        );

        return new Poai(new FiltrosPoai(1, 2026), 'PLAN UNO', [$renglon(1, '19.1', 2.5, 700.25), $renglon(1, '19.2', null, 300.0), $renglon(2, '19.1', 5.0, 500.0)], ['Un aviso.'], ['lineas' => [], 'sectores' => [], 'dependencias' => [], 'fuentes' => []]);
    }

    public function test_the_detailed_spreadsheet_has_one_row_per_resource_with_its_classification(): void
    {
        $hoja = (new PoaiSpreadsheet(self::issuer(), self::poai(), true, '24/12/2026 10:00'))->build()->getActiveSheet();

        $this->assertSame(['Línea estratégica', 'Meta 2026', 'Valor'], array_map(static fn (string $columna): mixed => $hoja->getCell($columna.'6')->getValue(), ['A', 'N', 'R']));
        $this->assertSame(['SOCIAL', '1905 - Salud pública', "Vacunar\nVisitar", '2026001', 2.5, 'SALUD', 700.25], array_map(static fn (string $columna): mixed => $hoja->getCell($columna.'7')->getValue(), ['A', 'C', 'F', 'I', 'N', 'O', 'R']));
        $this->assertNull($hoja->getCell('N8')->getValue());
        $this->assertSame(['TOTAL', 1500.25, 'Un aviso.'], [$hoja->getCell('A10')->getValue(), $hoja->getCell('R10')->getValue(), $hoja->getCell('A11')->getValue()]);
    }

    public function test_the_summarized_spreadsheet_groups_by_project_with_subtotals(): void
    {
        $hoja = (new PoaiSpreadsheet(self::issuer(), self::poai(), false, '24/12/2026 10:00'))->build()->getActiveSheet();

        $this->assertSame('2026001 - PROYECTO 1   ·   SALUD   ·   SOCIAL   ·   19 - Salud   ·   1905 - Salud pública', $hoja->getCell('A7')->getValue());
        $this->assertSame(['19.1 - Meta 19.1', 2.5, 700.25], [$hoja->getCell('A8')->getValue(), $hoja->getCell('F8')->getValue(), $hoja->getCell('I8')->getValue()]);
        $this->assertSame(['Subtotal del proyecto', 1000.25], [$hoja->getCell('A10')->getValue(), $hoja->getCell('I10')->getValue()]);
        $this->assertSame(['TOTAL', 1500.25], [$hoja->getCell('A14')->getValue(), $hoja->getCell('I14')->getValue()]);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_the_pdf_is_generated_in_both_modes(bool $detallado): void
    {
        $pdf = (new PoaiPdf(self::issuer(), self::poai(), $detallado, printedBy: 'ana', printedAt: '24/12/2026 10:00'))->build()->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF', $pdf->Output('', 'S'));
        $this->assertSame('poai_2026.pdf', self::poai()->nombreArchivo('pdf'));
    }

    public function test_a_quantity_has_no_trailing_zeros(): void
    {
        $this->assertSame(['5', '2.5', '1,200', '0', ''], array_map(Poai::cantidad(...), [5.0, 2.5, 1200.0, 0.0, null]));
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    #[DataProvider('incompletos')]
    public function test_the_plan_and_the_year_are_required(array $entrada, string $mensaje): void
    {
        $this->expectException(InvalidPoai::class);
        $this->expectExceptionMessage($mensaje);
        FiltrosPoai::fromInput($entrada);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function incompletos(): iterable
    {
        yield 'sin plan' => [['vigencia' => '2026'], 'Elija el plan de desarrollo.'];
        yield 'sin vigencia' => [['plan' => '1'], 'Elija la vigencia.'];
        yield 'con SQL en el plan' => [['plan' => '1 OR 1=1', 'vigencia' => '2026'], 'Elija el plan de desarrollo.'];
        yield 'con un arreglo' => [['plan' => '1', 'vigencia' => ['2026']], 'Elija la vigencia.'];
    }
}
