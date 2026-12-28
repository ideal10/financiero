<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use App\Pdf\Issuer;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PHPUnit\Framework\TestCase;

final class CodigoNotaSpreadsheetTest extends TestCase
{
    use CodigoNotaTables;

    public function test_una_fila_por_codigo_con_lo_que_le_falta(): void
    {
        $this->codeDatabase();

        $sheet = (new CodigoNotaSpreadsheet(new Issuer('Municipio', '1'), new FiltroListado(), $this->codeRepository()->search(), '27/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame(['04', 'INTERESES', 'Ingreso (lo abona el banco)', 'Activo', '2026', '04 - RENDIMIENTOS', '4802', '1.1.01', '1.2.1', '1', null], $sheet->rangeToArray('A8:K8', null, false, false)[0]);
        $this->assertSame(['Inactivo', 'No tiene concepto contable: no se puede usar en una nota.'], [$sheet->getCell('D9')->getValue(), $sheet->getCell('K9')->getValue()]);
    }
}
