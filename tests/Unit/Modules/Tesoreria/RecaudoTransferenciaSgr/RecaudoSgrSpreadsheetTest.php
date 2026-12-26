<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSpreadsheet;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrSpreadsheetTest extends TestCase
{
    public function test_it_lists_the_collections_and_leaves_the_annulled_ones_out_of_the_totals(): void
    {
        $row = ['number' => 2, 'date' => '2026-03-20', 'concept' => 'ABRIL', 'third_party' => '892', 'third_party_name' => 'META', 'bank_account_number' => '45050', 'destination_label' => 'Municipal', 'value' => 1500.5, 'withheld' => 1500.0, 'status' => 'S', 'status_label' => 'Activo'];
        $sheet = (new RecaudoSgrSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new RecaudoSgrSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'),
            [$row, ['number' => 1, 'status' => 'N', 'status_label' => 'Anulado'] + $row],
            '12/12/2026 10:30',
        ))->build()->getActiveSheet();

        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Número', 'Fecha', 'Concepto', 'Documento', 'Contribuyente', 'Destino', 'Cuenta bancaria', 'Retenciones', 'Valor', 'Estado'], $sheet->rangeToArray('A6:J6', null, false, false)[0]);
        $this->assertSame(['2', '20/03/2026', 'ABRIL', '892', 'META', 'Municipal', '45050', '1,500.00', '1,500.50', 'Activo'], $sheet->rangeToArray('A7:J7', null, false, true)[0]);
        $this->assertSame('64748B', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
        $this->assertSame(['TOTAL 1 RECAUDO', 1500.0, 1500.5], [$sheet->getCell('A9')->getValue(), $sheet->getCell('H9')->getValue(), $sheet->getCell('I9')->getValue()]);
        $this->assertSame('1 recaudo anulado, fuera del total', $sheet->getCell('A10')->getValue());
    }
}
