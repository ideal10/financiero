<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\TrasladoBancario;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\TrasladoBancario\TrasladoDetail;
use Modules\Tesoreria\TrasladoBancario\TrasladoPdf;
use Modules\Tesoreria\TrasladoBancario\TrasladoSearch;
use Modules\Tesoreria\TrasladoBancario\TrasladoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class TrasladoPrintTest extends TestCase
{
    public function test_the_pdf_fits_one_page_and_grows_with_its_lines(): void
    {
        $short = $this->pdf(2)->render();
        $long = $this->pdf(60)->render();

        $this->assertSame(1, $short->getNumPages());
        $this->assertStringStartsWith('%PDF-', $short->Output('', 'S'));
        $this->assertGreaterThan(1, $long->getNumPages());
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(strlen($this->pdf(2)->render()->Output('', 'S')), strlen($this->pdf(2, 'anulado.png')->render()->Output('', 'S')));
    }

    public function test_the_sheet_totals_only_the_active_ones(): void
    {
        $row = ['number' => 6, 'date' => '2026-03-20', 'concept' => 'NOMINA', 'movement' => 'Interno', 'transactions' => '01', 'origin' => '123-45', 'destination' => '0678', 'value' => 1500.5, 'status' => 'S', 'status_label' => 'Activo', 'is_pending_return' => false];
        $sheet = (new TrasladoSpreadsheet(
            new Issuer('MUNICIPIO', '1'),
            new TrasladoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'),
            [[...$row, 'is_pending_return' => true], [...$row, 'number' => 5, 'status' => 'N', 'status_label' => 'Anulado']],
            '25/12/2026 10:30',
        ))->build()->getActiveSheet();

        $this->assertSame(['Número', 'Fecha', 'Concepto', 'Movimiento', 'Transacción', 'Cuenta de origen', 'Cuenta de destino', 'Valor', 'Estado'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame(['6', '20/03/2026', 'NOMINA', 'Interno', '01', '123-45', '0678', '1,500.50', 'SSF por devolver'], $sheet->rangeToArray('A7:I7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 TRASLADO', $sheet->getCell('A9')->getValue());
        $this->assertSame(1500.5, $sheet->getCell('H9')->getValue());
        $this->assertSame('1 traslado anulado o reversado, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('123-45', (new TrasladoSearch(account: '123-45'))->label());
        $this->assertStringContainsString('SSF por devolver', (new TrasladoSearch(kind: 'pendiente'))->label());
        $this->assertStringContainsString('Reversado', (new TrasladoSearch(status: 'R'))->label());
        $this->assertStringNotContainsString('123-45', (new TrasladoSearch(number: 7, account: '123-45'))->label());
    }

    private function pdf(int $lines, string $watermark = ''): TrasladoPdf
    {
        $side = ['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'account' => '111005', 'number' => '123-45', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO'];
        $line = ['transaction' => '00012', 'origin' => $side, 'destination' => $side, 'funds' => 'CSF', 'funds_label' => 'CSF', 'returns' => null, 'value' => 1000.0];
        $entry = ['account' => '111005', 'name' => 'BANCO', 'detail' => 'Traslado 00012 BANCO AGRARIO', 'debit' => 1000.0, 'credit' => 0.0];

        return new TrasladoPdf(
            new Issuer('Municipio', '1'),
            new TrasladoDetail(5, '2026-03-10', '2026', $watermark === '' ? 'S' : 'N', 'NOMINA', 'Interno', true, '', 'JDOE', array_fill(0, $lines, $line), accountingEntries: [$entry, [...$entry, 'account' => '111006', 'debit' => 0.0, 'credit' => 1000.0]]),
            'mil PESOS M/CTE',
            'JUANA DOE',
            [new Signatory('ANA', 'TESORERA')],
            null,
            'jdoe',
            '10.0.0.1',
            $watermark === '' ? '' : dirname(__DIR__, 5).'/assets/img/'.$watermark,
        );
    }
}
