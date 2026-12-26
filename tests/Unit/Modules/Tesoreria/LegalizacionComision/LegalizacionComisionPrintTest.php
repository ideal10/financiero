<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionDetail;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionPdf;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionSearch;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionSpreadsheet;
use PHPUnit\Framework\TestCase;

final class LegalizacionComisionPrintTest extends TestCase
{
    public function test_the_pdf_fits_one_page_with_and_without_voucher(): void
    {
        $this->assertSame(1, $this->pdf()->render()->getNumPages());
        $this->assertSame(1, $this->pdf(entries: 0)->render()->getNumPages());
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(
            10000 + strlen($this->pdf()->render()->Output('', 'S')),
            strlen($this->pdf('N')->render()->Output('', 'S')),
        );
    }

    public function test_the_spreadsheet_leaves_the_annulled_ones_out_of_the_total(): void
    {
        $row = ['number' => 2, 'date' => '2026-03-05', 'obligation' => '12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'settleable' => 300.0, 'value' => 50.0, 'detail' => 'X', 'attachments' => 1, 'status' => 'N'];
        $search = LegalizacionComisionSearch::fromInput(['concepto' => '01', 'estado' => 'S', 'fecha_inicial' => '2026-03-01']);
        $sheet = (new LegalizacionComisionSpreadsheet(new Issuer('Municipio', '1'), $search, [$row, ['number' => 1, 'settleable' => 900.0, 'value' => 200.0, 'status' => 'S'] + $row], '25/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('LEGALIZACIONES DE COMISIÓN', $sheet->getCell('B3')->getValue());
        $this->assertStringContainsString('Concepto: 01', (string) $sheet->getCell('B4')->getValue());
        $this->assertStringContainsString('Estado: Activo', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame(['Consecutivo', 'Fecha', 'Obligación', 'Documento', 'Beneficiario', 'Detalle', 'Por legalizar', 'Legalizado', 'Anexos', 'Estado'], $sheet->rangeToArray('A6:J6', null, false, false)[0]);
        $this->assertSame(['2', '05/03/2026', '12', '900', 'ANA PEREZ', 'X', '300.00', '50.00', '1', 'Anulado'], $sheet->rangeToArray('A7:J7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 LEGALIZACIÓN', $sheet->getCell('A9')->getValue());
        $this->assertSame([900.0, 200.0], [(float) $sheet->getCell('G9')->getValue(), (float) $sheet->getCell('H9')->getValue()]);
        $this->assertSame('Legalización: 7', LegalizacionComisionSearch::fromInput(['numero' => '7', 'texto' => 'x'])->label());
    }

    private function pdf(string $status = 'S', int $entries = 2): LegalizacionComisionPdf
    {
        $settlement = new LegalizacionComisionDetail(7, '2026-03-10', '10', '2026-02-01', 'VIATICOS COMISION BOGOTA', '900', 'ANA PEREZ', 900.0, 200.0, 700.0, 600.5, 'Comisión a Bogotá', $status, [
            ['third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'concept' => '01', 'concept_name' => 'VIATICOS', 'account' => '511101', 'value' => 600.5],
        ], [['id' => 1, 'name' => 'Factura', 'path' => 'a.pdf']], array_slice([
            ['account' => '511101', 'name' => 'VIATICOS', 'third_party' => '900', 'detail' => 'Legalizacion', 'debit' => 600.5, 'credit' => 0.0],
            ['account' => '5101', 'name' => 'ANTICIPOS', 'third_party' => '900', 'detail' => 'Legalizacion', 'debit' => 0.0, 'credit' => 600.5],
        ], 0, $entries));

        return new LegalizacionComisionPdf(new Issuer('Municipio', '1'), $settlement, 'jdoe', 'seiscientos pesos con cincuenta centavos', null, 'jdoe', '10.0.0.1', dirname(__DIR__, 5).'/assets/img/anulado.png', [new Signatory('ANA', 'TESORERA')]);
    }
}
