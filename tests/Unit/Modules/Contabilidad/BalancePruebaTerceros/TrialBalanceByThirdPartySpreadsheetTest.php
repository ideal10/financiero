<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceCriteria;
use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalanceResult;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyEntry;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyResult;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartySpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class TrialBalanceByThirdPartySpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_filters(): void
    {
        $sheet = $this->sheet(new TrialBalanceCriteria(5, '2026-01-01', '2026-03-31', '1', '2', ['01', '02']));

        $this->assertSame(['MUNICIPIO', 'NIT 800123-1', 'BALANCE DE PRUEBA POR TERCERO'], [$sheet->getCell('B1')->getValue(), $sheet->getCell('B2')->getValue(), $sheet->getCell('B3')->getValue()]);
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Nivel 5   ·   Cuentas: 1 - 2   ·   Centros de costo: 01, 02   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Cuenta / tercero', 'Saldo anterior', 'Débitos', 'Créditos', 'Saldo final'], $sheet->rangeToArray('A6:F6')[0]);
    }

    public function test_without_filters_it_covers_every_account_and_cost_center(): void
    {
        $this->assertSame(
            'Del 01/01/2026 al 31/03/2026   ·   Nivel 5   ·   Cuentas: Todas   ·   Centros de costo: Todos',
            TrialBalanceByThirdPartySpreadsheet::filterLabel(new TrialBalanceCriteria(5, '2026-01-01', '2026-03-31')),
        );
    }

    public function test_the_mayor_accounts_are_bold_and_the_third_parties_go_under_their_account_s_band(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(['1110', 'DEPOSITOS', 100.0, 50.0, 20.0, 130.0], $sheet->rangeToArray('A7:F7', null, false, false)[0]);
        $this->assertTrue($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertSame('none', $sheet->getStyle('A7')->getFill()->getFillType());

        $this->assertSame(['111005001', 'BANCO UNO', 100.0, 50.0, 20.0, 130.0], $sheet->rangeToArray('A8:F8', null, false, false)[0]);
        $this->assertTrue($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertSame('solid', $sheet->getStyle('A8')->getFill()->getFillType());

        $this->assertSame(['01234', 'ANA PEREZ', null, 30.0, 20.0, null], $sheet->rangeToArray('A9:F9', null, false, false)[0]);
        $this->assertFalse($sheet->getStyle('A9')->getFont()->getBold());
        $this->assertSame(['2002', 'EMPRESA SAS', null, 20.0, 0.0, null], $sheet->rangeToArray('A10:F10', null, false, false)[0]);
    }

    public function test_an_account_at_the_level_without_third_parties_is_a_plain_row(): void
    {
        $this->assertFalse($this->sheet()->getStyle('A11')->getFont()->getBold());
        $this->assertSame('111005002', $this->sheet()->getCell('A11')->getValue());
    }

    public function test_the_totals_are_the_report_s_and_the_header_is_filterable(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(['TOTALES', null, 100.0, 50.0, 20.0, 130.0], $sheet->rangeToArray('A12:F12', null, false, false)[0]);
        $this->assertSame('3 cuentas', $sheet->getCell('A13')->getValue());
        $this->assertSame(['A7', 'A6:F11'], [$sheet->getFreezePane(), $sheet->getAutoFilter()->getRange()]);
    }

    private function sheet(?TrialBalanceCriteria $criteria = null): Worksheet
    {
        return (new TrialBalanceByThirdPartySpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            self::sample(),
            $criteria ?? new TrialBalanceCriteria(5, '2026-01-01', '2026-03-31'),
            '12/12/2026 10:30',
            '/nonexistent/logo.png',
        ))->build()->getActiveSheet();
    }

    private static function sample(): TrialBalanceByThirdPartyResult
    {
        $balance = new TrialBalanceResult([
            new TrialBalanceLine('1110', 'DEPOSITOS', 100.0, 50.0, 20.0, 130.0),
            new TrialBalanceLine('111005001', 'BANCO UNO', 100.0, 50.0, 20.0, 130.0, true),
            new TrialBalanceLine('111005002', 'BANCO DOS', 0.0, 0.0, 0.0, 0.0, true),
        ], 9, 100.0, 50.0, 20.0, 130.0);

        return new TrialBalanceByThirdPartyResult($balance, ['111005001' => [
            new TrialBalanceByThirdPartyEntry('01234', 'ANA PEREZ', 30.0, 20.0),
            new TrialBalanceByThirdPartyEntry('2002', 'EMPRESA SAS', 20.0, 0.0),
        ]]);
    }
}
