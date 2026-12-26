<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierrePredial;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CierrePredial\SaldoCierrePredial;
use Modules\Contabilidad\CierrePredial\CierrePredialCalculator;
use Modules\Contabilidad\CierrePredial\CierrePredialCriteria;
use Modules\Contabilidad\CierrePredial\CierrePredialLine;
use Modules\Contabilidad\CierrePredial\CierrePredialResult;
use Modules\Contabilidad\CierrePredial\SeccionCierrePredial;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-cierrepredial.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class CierrePredialCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string URBAN_ISSUING = '13050701';

    private const string URBAN_RECEIVING = '13100701';

    private const string RURAL_ISSUING = '13050702';

    private const string RURAL_RECEIVING = '13100702';

    private const string FIRE_ISSUING = '13056201';

    private const string FIRE_RECEIVING = '13105901';

    private const string BANK = '111005001';

    public function test_a_debit_balance_moves_from_the_issuing_to_the_receiving_account_with_its_third_party(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 1000, 0, '01', '1001'], [self::URBAN_ISSUING, 0, 300, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame([[self::URBAN_ISSUING, 'Predial urbano', '1001', 1000.0, 300.0, 700.0]], $this->balances($result->sections[0]));
        $this->assertSame([
            [self::URBAN_RECEIVING, '1001', '01', 700.0, 0.0],
            [self::URBAN_ISSUING, '1001', '01', 0.0, 700.0],
        ], $this->lines($result));
    }

    public function test_a_credit_balance_is_debited_to_the_issuing_account_and_credited_to_the_receiving_one(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 0, 40, '01', '1001']]);

        $this->assertSame([
            [self::URBAN_ISSUING, '1001', '01', 40.0, 0.0],
            [self::URBAN_RECEIVING, '1001', '01', 0.0, 40.0],
        ], $this->lines($this->transfer($con)));
    }

    public function test_the_three_transfers_come_in_order_with_their_totals(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [
            [self::FIRE_ISSUING, 30, 0, '01', '1001'],
            [self::RURAL_ISSUING, 20, 5, '01', '1001'],
            [self::URBAN_ISSUING, 10, 0, '01', '1001'],
            [self::BANK, 0, 60, '01', '1001'],
        ]);

        $result = $this->transfer($con);

        $this->assertSame(
            [[self::URBAN_ISSUING, 'Predial urbano'], [self::RURAL_ISSUING, 'Predial rural'], [self::FIRE_ISSUING, 'Sobretasa bomberil']],
            array_map(fn (SeccionCierrePredial $section): array => [$section->account, $section->accountName], $result->sections),
        );
        $this->assertSame([self::URBAN_RECEIVING, self::URBAN_ISSUING, self::RURAL_RECEIVING, self::RURAL_ISSUING, self::FIRE_RECEIVING, self::FIRE_ISSUING], array_map(fn (CierrePredialLine $line): string => $line->account, $result->lines));
        $this->assertSame(['debits' => 30.0, 'credits' => 5.0, 'balance' => 25.0], $result->propertyTaxTotals);
        $this->assertSame(['debits' => 30.0, 'credits' => 0.0, 'balance' => 30.0], $result->fireLevyTotals);
    }

    public function test_it_groups_by_third_party(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 100, 0, '01', '1001'], [self::URBAN_ISSUING, 50, 0, '01', '1001'], [self::URBAN_ISSUING, 20, 0, '01', '3003']]);

        $this->assertSame([
            [self::URBAN_ISSUING, 'Predial urbano', '1001', 150.0, 0.0, 150.0],
            [self::URBAN_ISSUING, 'Predial urbano', '3003', 20.0, 0.0, 20.0],
        ], $this->balances($this->transfer($con)->sections[0]));
    }

    public function test_it_takes_only_the_movements_of_the_year_leaving_out_annulled_and_aggregation_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2024-12-31', [[self::URBAN_ISSUING, 80, 0, '01', '1001']]);
        $this->voucher($con, 5, 2, '2025-03-10', [[self::URBAN_ISSUING, 70, 0, '01', '1001']], '0');
        $this->voucher($con, 19, 1, '2025-03-10', [[self::URBAN_ISSUING, 60, 0, '01', '1001']]);
        $this->voucher($con, 5, 3, '2026-01-01', [[self::URBAN_ISSUING, 90, 0, '01', '1001']]);

        $this->assertSame([], $this->transfer($con)->sections[0]->balances);
    }

    public function test_a_transfer_already_saved_leaves_a_zero_balance_that_is_listed_but_gives_no_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 500, 0, '01', '1001']]);
        $this->voucher($con, 13, 1, '2025-12-31', [[self::URBAN_RECEIVING, 500, 0, '01', '1001'], [self::URBAN_ISSUING, 0, 500, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame([[self::URBAN_ISSUING, 'Predial urbano', '1001', 500.0, 500.0, 0.0]], $this->balances($result->sections[0]));
        $this->assertSame([], $result->lines);
        $this->assertSame(['debits' => 500.0, 'credits' => 500.0, 'balance' => 0.0], $result->propertyTaxTotals);
    }

    public function test_the_cost_center_is_matched_with_like_and_every_line_goes_to_cost_center_01(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [
            [self::URBAN_ISSUING, 1, 0, '1', '1001'],
            [self::URBAN_ISSUING, 2, 0, '01', '1002'],
            [self::URBAN_ISSUING, 4, 0, '10', '1003'],
            [self::URBAN_ISSUING, 8, 0, '02', '1004'],
        ]);

        $result = $this->transfer($con, '1');

        $this->assertSame(['1001', '1002', '1003'], array_map(fn (SaldoCierrePredial $balance): string => $balance->thirdParty, $result->sections[0]->balances));
        $this->assertSame(['01'], array_values(array_unique(array_map(fn (CierrePredialLine $line): string => $line->costCenter, $result->lines))));
    }

    public function test_the_lines_of_another_cost_center_still_go_to_cost_center_01(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 5, 0, '02', '1001']]);

        $this->assertSame([
            [self::URBAN_RECEIVING, '1001', '01', 5.0, 0.0],
            [self::URBAN_ISSUING, '1001', '01', 0.0, 5.0],
        ], $this->lines($this->transfer($con, '02')));
    }

    public function test_an_account_that_is_not_configured_picks_up_the_lines_with_a_blank_account(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_inicial = '' WHERE nombre_dominio IN ('CUENTA_EMISORA_PREDIAL_RURAL', 'CUENTA_RECEPTORA_PREDIAL_RURAL')");
        $this->voucher($con, 5, 1, '2025-03-10', [['', 9, 0, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame([['', '', '1001', 9.0, 0.0, 9.0]], $this->balances($result->sections[1]));
        $this->assertSame([['', '1001', '01', 9.0, 0.0], ['', '1001', '01', 0.0, 9.0]], $this->lines($result));
    }

    public function test_the_amounts_go_to_the_lines_with_14_significant_digits(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 0.1, 0, '01', '1001'], [self::URBAN_ISSUING, 0.2, 0, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame(0.1 + 0.2, $result->sections[0]->balances[0]->balance);
        $this->assertSame([0.3, 0.3], [$result->lines[0]->debit, $result->lines[1]->credit]);
    }

    public function test_the_third_party_of_a_line_is_cut_to_30_characters(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 10, 0, '01', str_repeat('9', 35)]]);

        $result = $this->transfer($con);

        $this->assertSame(str_repeat('9', 35), $result->sections[0]->balances[0]->thirdParty);
        $this->assertSame(str_repeat('9', 30), $result->lines[0]->thirdParty);
    }

    public function test_the_settings_take_the_last_row_and_are_blank_when_missing(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES ('CUENTA_EMISORA_PREDIAL', '13050799')");
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_RECEPTORA_BOMBERIL'");

        $settings = (new CierrePredialCalculator($this->throwawayConnection(), new LegacyNames($con)))->settings();

        $this->assertSame(
            ['13050799', self::URBAN_RECEIVING, self::RURAL_ISSUING, self::RURAL_RECEIVING, self::FIRE_ISSUING, ''],
            [
                $settings->urbanPropertyTax->issuingAccount, $settings->urbanPropertyTax->receivingAccount,
                $settings->ruralPropertyTax->issuingAccount, $settings->ruralPropertyTax->receivingAccount,
                $settings->fireLevy->issuingAccount, $settings->fireLevy->receivingAccount,
            ],
        );
    }

    public function test_each_balance_carries_the_third_party_name(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::URBAN_ISSUING, 10, 0, '01', '1001'], [self::URBAN_ISSUING, 5, 0, '01', '9999']]);

        $this->assertSame(['Ana Gómez', ''], array_map(fn (SaldoCierrePredial $balance): string => $balance->thirdPartyName, $this->transfer($con)->sections[0]->balances));
    }

    public function test_the_result_serializes_its_sections_lines_and_totals(): void
    {
        $result = new CierrePredialResult(
            [new SeccionCierrePredial('13050701', 'Predial urbano', [new SaldoCierrePredial('13050701', 'Predial urbano', '1001', 'Ana Gómez', 5.0, 0.0, 5.0)])],
            [new CierrePredialLine('13100701', '1001', '01', 5.0, 0.0)],
            ['debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0],
            ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0],
        );

        $this->assertSame([
            'sections' => [[
                'account' => '13050701',
                'account_name' => 'Predial urbano',
                'balances' => [['account' => '13050701', 'account_name' => 'Predial urbano', 'third_party' => '1001', 'third_party_name' => 'Ana Gómez', 'debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0]],
            ]],
            'lines' => [['account' => '13100701', 'third_party' => '1001', 'cost_center' => '01', 'debit' => 5.0, 'credit' => 0.0]],
            'property_tax_totals' => ['debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0],
            'fire_levy_totals' => ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0],
        ], $result->toArray());
    }

    private function transfer(mysqli $con, string $costCenter = '01'): CierrePredialResult
    {
        return (new CierrePredialCalculator($this->throwawayConnection(), new LegacyNames($con)))->transfer(new CierrePredialCriteria('2025', $costCenter));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float}>
     */
    private function balances(SeccionCierrePredial $section): array
    {
        return array_map(fn (SaldoCierrePredial $balance): array => [
            $balance->account, $balance->accountName, $balance->thirdParty, $balance->debits, $balance->credits, $balance->balance,
        ], $section->balances);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float}>
     */
    private function lines(CierrePredialResult $result): array
    {
        return array_map(fn (CierrePredialLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->debit, $line->credit], $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3: string, 4: string}>  $lines  account, debit, credit, cost center, third party
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssssddsii', $idComp, $line[0], $line[4], $line[3], $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * The transfer accounts, two third parties and the names of the issuing
     * accounts.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100), tipo VARCHAR(100))');
        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES
            ('CUENTA_EMISORA_PREDIAL', '".self::URBAN_ISSUING."'), ('CUENTA_RECEPTORA_PREDIAL', '".self::URBAN_RECEIVING."'),
            ('CUENTA_EMISORA_PREDIAL_RURAL', '".self::RURAL_ISSUING."'), ('CUENTA_RECEPTORA_PREDIAL_RURAL', '".self::RURAL_RECEIVING."'),
            ('CUENTA_EMISORA_BOMBERIL', '".self::FIRE_ISSUING."'), ('CUENTA_RECEPTORA_BOMBERIL', '".self::FIRE_RECEIVING."')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(40), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'Ana', '', 'Gómez', '', '')");
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::URBAN_ISSUING."', 'Predial urbano', 'Auxiliar'), ('".self::RURAL_ISSUING."', 'Predial rural', 'Auxiliar'), ('".self::FIRE_ISSUING."', 'Sobretasa bomberil', 'Auxiliar')");

        return $con;
    }
}
