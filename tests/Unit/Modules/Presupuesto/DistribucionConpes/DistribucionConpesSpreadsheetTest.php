<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use App\Pdf\Issuer;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesSearch;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesSpreadsheet;
use PHPUnit\Framework\TestCase;

final class DistribucionConpesSpreadsheetTest extends TestCase
{
    public function test_each_document_is_a_row_and_the_total_counts_the_active_ones(): void
    {
        $sheet = (new DistribucionConpesSpreadsheet(new Issuer('Municipio', '1'), new DistribucionConpesSearch(from: '2026-03-01', to: '2026-03-31', status: 'S'), [
            ['number' => 3, 'date' => '2026-03-06', 'concept' => 'CONPES MARZO', 'value' => 80.5, 'status' => 'S', 'status_label' => 'Activo'],
            ['number' => 2, 'date' => '2026-03-05', 'concept' => 'DUPLICADO', 'value' => 600.0, 'status' => 'N', 'status_label' => 'Anulado'],
        ], '21/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('DISTRIBUCIÓN CONPES', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Estado: Activo   ·   Generado el 21/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Documento', 'Fecha', 'Detalle', 'Valor', 'Estado'], $sheet->rangeToArray('A6:E6', null, false, false)[0]);
        $this->assertSame(['3', '06/03/2026', 'CONPES MARZO', '80.50', 'ACTIVO'], $sheet->rangeToArray('A7:E7', null, false, true)[0]);
        $this->assertSame('ANULADO', $sheet->getCell('E8')->getValue());
        $this->assertSame('TOTAL 2 DOCUMENTOS (ACTIVOS)', $sheet->getCell('A9')->getValue());
        $this->assertSame(80.5, (float) $sheet->getCell('D9')->getValue());
    }
}
