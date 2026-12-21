<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaFilters;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaListed;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaSpreadsheetTest extends TestCase
{
    public function test_each_collection_is_a_row_in_the_legacy_columns_and_the_active_ones_are_totaled(): void
    {
        $sheet = $this->sheet(new RecaudoTransferenciaFilters('2026-03-01', '2026-03-31', '', '', '', 'predial'), [
            $this->listed(10, 4, 'INGRESO PREDIAL', '05/03/2026', '900', 'ANA PEREZ', 600.0, 'S', false),
            $this->listed(11, 5, 'INGRESO SGP', '06/03/2026', '800', 'BANCO UNO', 80.5, 'S', true),
            $this->listed(12, 6, 'ANULADO', '07/03/2026', '700', 'LUIS RUIZ', 1000.0, 'N', false),
        ]);

        $this->assertSame('RECAUDO DE TRANSFERENCIA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Buscar: predial   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Liquidación', 'Concepto', 'Fecha', 'Contribuyente', 'Valor', 'Estado', 'Medio de pago'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['10', '4', 'INGRESO PREDIAL', '05/03/2026', 'ANA PEREZ', '600.00', 'ACTIVO', 'CSF'], $sheet->rangeToArray('A7:H7', null, false, true)[0]);
        $this->assertSame(['11', '5', 'INGRESO SGP', '06/03/2026', 'BANCO UNO', '80.50', 'ACTIVO', 'SSF'], $sheet->rangeToArray('A8:H8', null, false, true)[0]);
        $this->assertSame('ANULADO', $sheet->getCell('G9')->getValue());
        $this->assertSame('TOTAL 3 RECAUDOS (ACTIVOS)', $sheet->getCell('A10')->getValue());
        $this->assertSame(680.5, (float) $sheet->getCell('F10')->getValue());
    }

    public function test_the_heading_says_when_there_are_no_filters(): void
    {
        $sheet = $this->sheet(new RecaudoTransferenciaFilters(), []);

        $this->assertSame('Sin filtros   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
    }

    public function test_the_filters_are_read_from_the_posted_values(): void
    {
        $filters = RecaudoTransferenciaFilters::fromInput([
            'fecha_inicial' => '2026-01-01', 'fecha_final' => 'mañana', 'codigo' => ' 15 ', 'liquidacion' => '7', 'documento' => '900123', 'buscar' => '',
        ]);

        $this->assertSame('Código: 15   ·   Liquidación: 7   ·   CC/NIT: 900123', $filters->label());
    }

    public function test_a_listed_collection_is_read_from_a_row_of_the_search(): void
    {
        $listed = RecaudoTransferenciaListed::fromRow([
            'id_recibos' => '2597', 'id_recaudo' => '2601', 'fecha' => '05/03/2026', 'concepto' => 'X', 'valor' => '1250.5',
            'tercero' => '900', 'estado' => 'S', 'nombre' => 'ANA', 'medio_pago' => '2',
        ]);

        $this->assertEquals(new RecaudoTransferenciaListed(2597, 2601, 'X', '05/03/2026', '900', 'ANA', 1250.5, 'S', true), $listed);
    }

    /**
     * @param  list<RecaudoTransferenciaListed>  $rows
     */
    private function sheet(RecaudoTransferenciaFilters $filters, array $rows): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        return (new RecaudoTransferenciaSpreadsheet(new Issuer('Municipio', '1'), $filters, $rows, '12/12/2026 10:30'))->build()->getActiveSheet();
    }

    private function listed(int $number, int $settlement, string $concept, string $date, string $document, string $name, float $value, string $status, bool $withoutFinancing): RecaudoTransferenciaListed
    {
        return new RecaudoTransferenciaListed($number, $settlement, $concept, $date, $document, $name, $value, $status, $withoutFinancing);
    }
}
