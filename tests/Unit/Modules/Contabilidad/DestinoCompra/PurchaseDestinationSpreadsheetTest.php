<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\PurchaseDestinationSearch;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class PurchaseDestinationSpreadsheetTest extends TestCase
{
    public function test_the_sheet_lists_the_filings_under_the_entity_and_the_filters(): void
    {
        $rows = [
            self::filing('4', 'S', '980000', contract: '0045'),
            self::filing('3', 'N', '125000.5'),
            self::filing('2', 'S', '20000'),
        ];
        $search = new PurchaseDestinationSearch(dateFrom: '2026-01-01', dateTo: '2026-12-12');

        $sheet = (new PurchaseDestinationSpreadsheet(new Issuer('Municipio', '800'), $search, $rows, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('Municipio', $sheet->getCell('B1')->getValue());
        $this->assertSame('RADICAR DESTINO DE COMPRA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 12/12/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Código radicado', 'Fecha', 'RP', 'Vigencia', 'Número contrato', 'Cédula / Nit', 'Tercero', 'Objeto', 'Valor', 'Estado'],
            $sheet->rangeToArray('A6:J6', null, false, false)[0],
        );
        $this->assertSame(['4', '15/03/2026', '17', '2026', '0045', '900123', 'SUMINISTROS SAS', 'INSUMOS', '980,000.00', 'Activo'], $sheet->rangeToArray('A7:J7', null, true, true)[0]);
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('F7')->getDataType());
        $this->assertSame('Anulado', $sheet->getCell('J8')->getValue());
        $this->assertSame('64748B', $sheet->getStyle('J8')->getFont()->getColor()->getRGB());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('B7')->getDataType());
        $this->assertSame('TOTAL 2 RADICADOS', $sheet->getCell('A10')->getValue());
        $this->assertSame(1000000.0, $sheet->getCell('I10')->getValue());
        $this->assertSame('1 radicado anulado o reversado, fuera del total', $sheet->getCell('A11')->getValue());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:J9', $sheet->getAutoFilter()->getRange());
    }

    public function test_an_empty_search_still_has_its_heading_and_total(): void
    {
        $sheet = (new PurchaseDestinationSpreadsheet(new Issuer('Municipio', '800'), new PurchaseDestinationSearch(), [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('Sin filtros   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL 0 RADICADOS', $sheet->getCell('A7')->getValue());
        $this->assertSame('', $sheet->getAutoFilter()->getRange());
    }

    /**
     * @return array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}
     */
    private static function filing(string $id, string $status, string $value, string $contract = 'CT-1'): array
    {
        return [
            'id' => $id,
            'date' => '2026-03-15',
            'budget_commitment' => '17',
            'fiscal_year' => '2026',
            'contract' => $contract,
            'third_party' => '900123',
            'third_party_name' => 'SUMINISTROS SAS',
            'purpose' => 'INSUMOS',
            'value' => $value,
            'status' => $status,
        ];
    }
}
