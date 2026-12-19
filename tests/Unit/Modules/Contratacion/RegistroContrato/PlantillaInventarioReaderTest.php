<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\PlantillaInventarioReader;
use Modules\Contratacion\RegistroContrato\PlantillaInventarioSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class PlantillaInventarioReaderTest extends TestCase
{
    private const array ARTICLES = [
        ['code' => '0100001', 'name' => 'Resma de papel', 'unit' => 'UND'],
        ['code' => '0100002', 'name' => 'Tóner', 'unit' => 'CAJA'],
    ];

    public function test_the_template_lists_the_articles_and_looks_them_up(): void
    {
        $spreadsheet = (new PlantillaInventarioSpreadsheet(self::ARTICLES))->build();

        $this->assertSame(['Cargue inventario', 'Inventario existente'], $spreadsheet->getSheetNames());
        $this->assertSame('0100002', $spreadsheet->getSheet(1)->getCell('A6')->getValue());
        $this->assertSame('=codigos_inventario', $spreadsheet->getSheet(0)->getCell('A50')->getDataValidation()->getFormula1());
        $this->assertStringContainsString('VLOOKUP($A5', (string) $spreadsheet->getSheet(0)->getCell('B5')->getValue());
    }

    public function test_it_reads_the_filled_rows_with_the_article_names_and_skips_empty_ones(): void
    {
        $spreadsheet = $this->filled([
            5 => ['0100001', 3, 1500.5],
            6 => ['', '', ''],
            7 => ['0100002', '2', '1.234,56'],
        ]);

        $result = $this->reader()->read($spreadsheet);

        $this->assertSame([], $result['errors']);
        $this->assertSame([
            ['article_code' => '0100001', 'description' => 'Resma de papel', 'unit' => 'UND', 'quantity' => 3.0, 'unit_value' => 1500.5, 'total' => 4501.5],
            ['article_code' => '0100002', 'description' => 'Tóner', 'unit' => 'CAJA', 'quantity' => 2.0, 'unit_value' => 1234.56, 'total' => 2469.12],
        ], $result['items']);
    }

    public function test_one_wrong_row_rejects_the_sheet_with_every_error(): void
    {
        $spreadsheet = $this->filled([
            5 => ['0100001', 1.234, '1-2'],
            6 => ['', 2, 3],
            7 => ['9999', 1, 1],
            8 => ['0100002', 1, 1],
        ]);

        $result = $this->reader()->read($spreadsheet);

        $this->assertSame([], $result['items']);
        $this->assertSame([
            ['row' => 5, 'errors' => ['La cantidad solo puede tener máximo dos decimales.', 'El valor unitario debe ser numérico.']],
            ['row' => 6, 'errors' => ['El código de inventario es obligatorio.']],
            ['row' => 7, 'errors' => ['El código de inventario 9999 no existe.']],
        ], $result['errors']);
    }

    public function test_a_row_without_quantity_says_so(): void
    {
        $result = $this->reader()->read($this->filled([5 => ['0100001', '', '']]));

        $this->assertSame([['row' => 5, 'errors' => ['La cantidad es obligatoria.', 'El valor unitario es obligatorio.']]], $result['errors']);
    }

    /**
     * @param  array<int, array{0: string, 1: mixed, 2: mixed}>  $rows
     */
    private function filled(array $rows): Spreadsheet
    {
        $spreadsheet = (new PlantillaInventarioSpreadsheet(self::ARTICLES))->build();
        $sheet = $spreadsheet->getSheet(0);
        foreach ($rows as $row => [$code, $quantity, $unitValue]) {
            $sheet->setCellValueExplicit('A'.$row, $code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('D'.$row, $quantity);
            $sheet->setCellValue('E'.$row, $unitValue);
        }

        return $spreadsheet;
    }

    private function reader(): PlantillaInventarioReader
    {
        $articles = array_column(self::ARTICLES, null, 'code');

        return new PlantillaInventarioReader(static fn (string $code): ?array => $articles[$code] ?? null);
    }
}
