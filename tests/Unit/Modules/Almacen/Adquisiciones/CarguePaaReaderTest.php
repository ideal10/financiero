<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\CarguePaaReader;
use Modules\Almacen\Adquisiciones\InvalidCarguePaa;
use Modules\Almacen\Adquisiciones\PlantillaPaaSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class CarguePaaReaderTest extends TestCase
{
    private const array METHODS = [['code' => '11', 'name' => 'SELECCION_ABREVIADA'], ['code' => '12', 'name' => 'CONTRATACION_DIRECTA']];

    private const array SOURCES = [['code' => '1', 'name' => 'Recursos propios'], ['code' => '5', 'name' => 'Sistema General de Participaciones - SGP']];

    private const array LINE = ["80111701\n93141501 80111701", 'Contador   del municipio', 'Enero ', '345 dias', 'SELECCIÓN_ABREVIADA', 'recursos propios', '=5500000*12', '=+H22', 'NO', 'N/A', "Ana Ruiz /  Hacienda\n310"];

    public function test_it_reads_the_official_format_with_its_formulas_and_without_repeated_codes(): void
    {
        $book = $this->template()->official();
        $book->getSheet(0)->fromArray(self::LINE, null, 'B22', true);

        $result = $this->reader()->read($book);

        $this->assertSame(0, $result['additionalNeeds']);
        $this->assertCount(1, $result['lines']);
        $this->assertSame([
            'row' => 22, 'codes' => '80111701 93141501', 'description' => 'CONTADOR DEL MUNICIPIO', 'month' => '1', 'month_text' => 'Enero', 'months' => 0, 'days' => 345,
            'duration_text' => '345 dias', 'method' => '11', 'method_text' => 'SELECCIÓN_ABREVIADA', 'source' => '1', 'source_text' => 'recursos propios',
            'total' => 66000000.0, 'current_year' => 66000000.0, 'future_years' => 'No', 'future_status' => 'NA', 'responsible' => 'ANA RUIZ-HACIENDA 310',
            'excluded' => false, 'accepts_existing' => false,
        ], $result['lines'][0]->toArray());
    }

    public function test_it_reads_the_system_template(): void
    {
        $book = $this->template()->system();
        $line = self::LINE;
        $line[7] = '=G5';
        $book->getSheet(0)->fromArray($line, null, 'A5', true);

        $result = $this->reader()->read($book);

        $this->assertSame([5, 66000000.0], [$result['lines'][0]->row, $result['lines'][0]->currentYear]);
    }

    public function test_what_it_does_not_recognize_is_left_empty_with_its_text(): void
    {
        $book = $this->template()->system();
        $book->getSheet(0)->fromArray(['80111701', 'X', 'Abrl', 'pronto', 'CONTRATACION_ MENOR_CUANTIA', 'SGP Propósito General 2026', 'mucho', 5, 'tal vez', '', ''], null, 'A5', true);

        $line = $this->reader()->read($book)['lines'][0];

        $this->assertSame([0, 'Abrl'], [$line->month, $line->monthText]);
        $this->assertSame([0, 0, 'pronto'], [$line->months, $line->days, $line->durationText]);
        $this->assertSame(['', 'CONTRATACION_ MENOR_CUANTIA', '', 'SGP Propósito General 2026'], [$line->method, $line->methodText, $line->source, $line->sourceText]);
        $this->assertNull($line->total);
        $this->assertSame(['', ''], [$line->futureYears, $line->futureStatus]);
    }

    public function test_blank_rows_are_skipped_and_the_additional_needs_are_only_counted(): void
    {
        $book = $this->template()->official();
        $sheet = $book->getSheet(0);
        $sheet->fromArray(self::LINE, null, 'B22', true);
        $sheet->setCellValue('I30', '=+H30');
        $sheet->setCellValue('B325', 'Ampliar la cobertura del programa');

        $result = $this->reader()->read($book);

        $this->assertSame([1, 1], [count($result['lines']), $result['additionalNeeds']]);
    }

    public function test_the_example_sheet_is_never_loaded(): void
    {
        $book = $this->template()->official();
        $book->getSheet(0)->setTitle('Ejemplo')->fromArray(self::LINE, null, 'B22', true);

        $this->expectException(InvalidCarguePaa::class);
        $this->expectExceptionMessage('No se encontró la tabla');
        $this->reader()->read($book);
    }

    public function test_the_former_template_is_refused_because_of_its_column_order(): void
    {
        $book = new Spreadsheet();
        $book->getSheet(0)->fromArray(['Mes estimado inicio (En letra)', 'Códigos UNSPSC (separados por espacio)', 'Descripcion', 'Duracion estimada de contrato (meses)', 'Modalidad de selección'], null, 'A3');

        $this->expectException(InvalidCarguePaa::class);
        $this->expectExceptionMessage('orden del formato oficial (revise la celda D3)');
        $this->reader()->read($book);
    }

    public function test_an_empty_template_has_nothing_to_load(): void
    {
        $this->expectException(InvalidCarguePaa::class);
        $this->expectExceptionMessage('no tiene adquisiciones');
        $this->reader()->read($this->template()->system());
    }

    private function reader(): CarguePaaReader
    {
        return new CarguePaaReader(self::METHODS, self::SOURCES);
    }

    private function template(): PlantillaPaaSpreadsheet
    {
        return new PlantillaPaaSpreadsheet(self::METHODS, self::SOURCES);
    }
}
