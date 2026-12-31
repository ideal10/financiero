<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCalculator;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCriteria;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroLine;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-auxiliarcuentatercero.php, quirks included,
 * but for the third parties with only an opening balance, which it adds; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class AuxiliarCuentaTerceroCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_each_account_and_third_party_gets_its_opening_balance_movements_and_closing_balance(): void
    {
        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31'));

        $this->assertEqualsCanonicalizing([
            [self::BANK, 'BANCO UNO', '1001', 'ANA MARIA PEREZ', 1300.0, 250.0, 0.0, 1550.0],
            [self::BANK, 'BANCO UNO', '2002', 'EMPRESA SAS', 0.0, 0.0, 100.0, -100.0],
        ], $this->rows($result));
        $this->assertSame([1300.0, 250.0, 100.0, 1450.0], [$result->totalOpeningBalance, $result->totalDebits, $result->totalCredits, $result->totalClosingBalance]);
    }

    public function test_lines_come_in_account_order_across_the_range(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 20, '2026-03-05', [[self::SUPPLIERS, 0, 40, '01', '1001']]);

        $this->assertSame([self::BANK, self::BANK, self::SUPPLIERS], array_map(
            fn (AuxiliarCuentaTerceroLine $line): string => $line->account,
            $this->calculate(new AuxiliarCuentaTerceroCriteria('1', '3', '2026-03-01', '2026-03-31'), $con)->lines,
        ));
        $this->assertSame([], $this->calculate(new AuxiliarCuentaTerceroCriteria('3', '1', '2026-03-01', '2026-03-31'), $con)->lines);
        $this->assertCount(3, $this->calculate(new AuxiliarCuentaTerceroCriteria('', '3', '2026-03-01', '2026-03-31'), $con)->lines);
    }

    public function test_a_third_party_with_only_an_opening_balance_shows_after_the_others_and_counts_in_the_totals(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 21, '2026-02-01', [[self::BANK, 70, 0, '01', '0500'], [self::SUPPLIERS, 0, 40, '01', '3003']]);
        $this->voucher($con, 5, 22, '2026-03-05', [[self::SUPPLIERS, 0, 1, '01', '9009']]);

        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::SUPPLIERS, '2026-03-01', '2026-03-31'), $con);

        $this->assertSame([self::BANK, self::BANK, self::BANK, self::SUPPLIERS, self::SUPPLIERS], array_map(fn (AuxiliarCuentaTerceroLine $line): string => $line->account, $result->lines));
        $this->assertSame(['0500', '9009', '3003'], array_slice($this->thirdParties($result), 2));
        $this->assertSame([self::BANK, 'BANCO UNO', '0500', '', 70.0, 0.0, 0.0, 70.0], $this->rows($result)[2]);
        $this->assertSame([1330.0, 250.0, 101.0, 1479.0], [$result->totalOpeningBalance, $result->totalDebits, $result->totalCredits, $result->totalClosingBalance]);
    }

    public function test_an_account_stored_with_a_trailing_blank_keeps_its_place(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 22, '2026-03-01', [[self::BANK.' ', 7, 0, '01', '3003']]);

        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31'), $con);

        $this->assertSame(['3003', '1001', '2002'], $this->thirdParties($result));
    }

    public function test_a_third_party_with_only_the_years_opening_voucher_shows(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 21, '2026-01-01', [[self::BANK, 80, 0, '01', '3003']]);

        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-01-01', '2026-03-31', '3003'), $con);

        $this->assertSame([80.0, 80.0], [$result->lines[0]->openingBalance, $result->totalClosingBalance]);
    }

    public function test_a_third_party_whose_prior_movements_cancel_out_does_not_show(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 21, '2026-02-01', [[self::BANK, 0.1, 0, '01', '3003'], [self::BANK, 0.2, 0, '01', '3003'], [self::BANK, 0, 0.3, '01', '3003']]);

        $this->assertSame([], $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', '3003'), $con)->lines);
    }

    public function test_the_period_leaves_out_types_7_and_100_to_104_counts_13_and_negatives_and_19_only_when_consolidated(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 101, 102, 103, 104] as $type) {
            $this->voucher($con, $type, 30, '2026-03-15', [[self::BANK, $type, 0, '01', '3003']]);
        }
        $this->voucher($con, 5, 30, '2026-03-15', [[self::BANK, -5, 0, '01', '3003']]);
        $criteria = fn (bool $consolidated): AuxiliarCuentaTerceroCriteria => new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', '3003', consolidated: $consolidated);

        $this->assertSame(8.0, $this->calculate($criteria(false), $con)->lines[0]->debits);
        $this->assertSame(27.0, $this->calculate($criteria(true), $con)->lines[0]->debits);
    }

    public function test_the_opening_balance_takes_every_prior_movement_but_type_7_and_19_unless_consolidated(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 101, 102, 103, 104] as $type) {
            $this->voucher($con, $type, 31, '2015-02-15', [[self::BANK, $type, 0, '01', '3003']]);
        }
        $this->voucher($con, 5, 31, '2026-03-15', [[self::BANK, 1, 0, '01', '3003']]);
        $criteria = fn (bool $consolidated): AuxiliarCuentaTerceroCriteria => new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', '3003', consolidated: $consolidated);

        $this->assertSame(13.0 + 100 + 101 + 102 + 103 + 104, $this->calculate($criteria(false), $con)->lines[0]->openingBalance);
        $this->assertSame(13.0 + 19 + 100 + 101 + 102 + 103 + 104, $this->calculate($criteria(true), $con)->lines[0]->openingBalance);
    }

    public function test_a_period_from_january_1_adds_that_years_opening_vouchers_of_type_102_for_a_long_first_account(): void
    {
        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-01-01', '2026-03-31', '1001'));

        $this->assertSame([[self::BANK, 'BANCO UNO', '1001', 'ANA MARIA PEREZ', 300.0 + 1000, 250.0, 0.0, 1550.0]], $this->rows($result));
    }

    public function test_a_short_first_account_takes_the_opening_vouchers_of_type_7_instead_even_for_long_accounts(): void
    {
        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria('1', self::BANK, '2026-01-01', '2026-03-31', '1001'));

        $this->assertSame(300.0 + 50, $result->lines[0]->openingBalance);
    }

    public function test_a_period_from_another_day_counts_the_102_but_never_the_7(): void
    {
        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria('1', self::BANK, '2026-01-02', '2026-03-31', '1001'));

        $this->assertSame(300.0 + 1000, $result->lines[0]->openingBalance);
    }

    public function test_a_period_of_only_january_1_adds_no_opening_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 22, '2026-01-01', [[self::BANK, 10, 0, '01', '1001']]);

        $this->assertSame(300.0, $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-01-01', '2026-01-01'), $con)->lines[0]->openingBalance);
    }

    public function test_the_third_party_matches_anywhere_in_the_document_and_each_opening_balance_is_its_own(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 23, '2026-02-01', [[self::BANK, 5, 0, '01', '10011']]);

        $result = $this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', '00'), $con);

        $this->assertEqualsCanonicalizing(['1001', '2002', '10011'], $this->thirdParties($result));
        $this->assertSame(['1001', '10011'], $this->thirdParties($this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', '1001'), $con)));
        $this->assertSame(1300.0, $result->lines[array_search('1001', $this->thirdParties($result), true)]->openingBalance);
    }

    public function test_the_cost_center_matches_anywhere_in_the_code_and_other_entities_count(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 24, '2026-03-20', [[self::BANK, 6, 0, '05', '3003']]);

        $this->assertSame(['2002'], $this->thirdParties($this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', costCenter: '2'), $con)));
        $this->assertSame(['3003'], $this->thirdParties($this->calculate(new AuxiliarCuentaTerceroCriteria(self::BANK, self::BANK, '2026-03-01', '2026-03-31', costCenter: '05'), $con)));
    }

    public function test_the_exported_amounts_are_rounded_to_cents_and_the_totals_keep_14_significant_digits(): void
    {
        $result = new AuxiliarCuentaTerceroResult([], 45703413.38499999, 0.0, 0.0, 45703413.38499999);

        $this->assertSame(45703413.385, $result->exportedTotals()['opening_balance']);
        $this->assertSame(10.13, AuxiliarCuentaTerceroResult::exportedLineAmount(10.125000001));
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $criteria = new AuxiliarCuentaTerceroCriteria('1', '2', '2026-03-01', '2026-03-31');
        $this->assertSame(['2026-02-28', '2026-01-01'], [$criteria->dayBefore(), $criteria->yearStart()]);

        $this->expectException(InvalidArgumentException::class);
        new AuxiliarCuentaTerceroCriteria('1', '2', '01/03/2026', '2026-03-31');
    }

    private function calculate(AuxiliarCuentaTerceroCriteria $criteria, ?mysqli $con = null): AuxiliarCuentaTerceroResult
    {
        return (new AuxiliarCuentaTerceroCalculator($con ?? $this->database()))->calculate($criteria);
    }

    /**
     * @return list<list<float|string>>
     */
    private function rows(AuxiliarCuentaTerceroResult $result): array
    {
        return array_map(fn (AuxiliarCuentaTerceroLine $line): array => [
            $line->account, $line->accountName, $line->thirdParty, $line->thirdPartyName,
            $line->openingBalance, $line->debits, $line->credits, $line->closingBalance,
        ], $result->lines);
    }

    /**
     * @return list<string>
     */
    private function thirdParties(AuxiliarCuentaTerceroResult $result): array
    {
        return array_map(fn (AuxiliarCuentaTerceroLine $line): string => $line->thirdParty, $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string, 4?: string}>  $lines  account, debit, credit, cost center, third party
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[3] ?? '01';
            $thirdParty = $line[4] ?? '1001';
            $year = substr($date, 0, 4);
            $statement->bind_param('ssssddsii', $idComp, $line[0], $thirdParty, $costCenter, $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * For third party 1001 on the bank: a December receipt, the 2026
     * opening vouchers (102 and 7) and a March receipt; for 2002, a March
     * payment of cost center 02; and an annulled receipt.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'BANCO UNO', 'Auxiliar'), ('".self::SUPPLIERS."', 'PROVEEDORES', 'Auxiliar')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");

        $this->voucher($con, 5, 1, '2025-12-10', [[self::BANK, 300, 0]]);
        $this->voucher($con, 102, 1, '2026-01-01', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 7, 1, '2026-01-01', [[self::BANK, 50, 0]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0]]);
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100, '02', '2002']]);
        $this->voucher($con, 5, 3, '2026-03-12', [[self::BANK, 999, 0]], '0');

        return $con;
    }
}
