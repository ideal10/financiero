<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\RazonabilidadSaldos;

use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessCriteria;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessLine;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessResult;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class BalanceReasonablenessSpreadsheetTest extends TestCase
{
    public function test_it_lists_the_screen_columns_with_the_parent_accounts_in_bold(): void
    {
        $result = new BalanceReasonablenessResult([
            new BalanceReasonablenessLine('1110', 'Depósitos', 1500.4, 900.25, false, false),
            new BalanceReasonablenessLine('111005001', 'Banco uno', 1500.5, -900.25, true, true),
        ]);

        $sheet = (new BalanceReasonablenessSpreadsheet(new Issuer('Municipio', '800'), $result, new BalanceReasonablenessCriteria('2026-01-01', '2026-03-31', '01'), '01 - Central', '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('RAZONABILIDAD SALDOS FINALES', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Centro de costo: 01 - Central   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Cuenta', 'Nombre', 'Saldo final', 'Estado saldo'], $sheet->rangeToArray('A6:D6', null, false, false)[0]);
        $this->assertSame([
            ['1110', 'Depósitos', 900.25, null],
            ['111005001', 'Banco uno', -900.25, 'Revisar saldo o naturaleza de la cuenta'],
        ], $sheet->rangeToArray('A7:D8', null, false, false));
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertTrue($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertSame('2 cuentas', $sheet->getCell('A9')->getValue());
        $this->assertSame('1 cuenta para revisar', $sheet->getCell('A10')->getValue());
    }

    public function test_every_cost_center_is_named_in_the_filters(): void
    {
        $criteria = new BalanceReasonablenessCriteria('2026-01-01', '2026-12-31');

        $this->assertSame('Del 01/01/2026 al 31/12/2026   ·   Centro de costo: Todos', BalanceReasonablenessSpreadsheet::filterLabel($criteria, ''));
        $this->assertSame('Del 01/01/2026 al 31/12/2026   ·   Centro de costo: 07', BalanceReasonablenessSpreadsheet::filterLabel(new BalanceReasonablenessCriteria('2026-01-01', '2026-12-31', '07'), ''));
    }
}
