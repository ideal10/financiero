<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use App\Treasury\PropertyTax\Accounting\SettlementVoucherAccounting;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__ . '/ThrowawayDatabase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

/**
 * Write-off voucher lines (forgiveness 18, exoneration 32, exemption 33).
 *
 * The cases that read or write the chart need a database server (see
 * ThrowawayDatabase) and are skipped without one. They work on the write-off
 * concepts as the Cubarral chart configures them.
 */
final class SettlementVoucherAccountingTest extends TestCase
{
    use ThrowawayDatabase;

    private const CADASTRAL_CODE = '010001000009001';

    /**
     * Rows of `conceptoscontables_det` (modulo 4, tipo PR): concept => [[account, is_debit], ...].
     */
    private const CHART = [
        '01' => [['419510002', true], ['130507002', false]],
        '02' => [['419548001', true], ['130562002', false]],
        '03' => [['991590001', true], ['939015001', false]],
        '04' => [['419510002', true], ['130507001', false]],
        '05' => [['419548002', true], ['130562001', false]],
        '06' => [['939015001', true], ['991590001', false]],
        '07' => [['419510002', true], ['130507001', false]],
        '08' => [['419548002', true], ['130562001', false]],
        '09' => [['939015001', true], ['991590001', false]],
    ];

    /** How each amount reads in the voucher line descriptions. */
    private const DESCRIPTIONS = ['property' => 'PREDIAL', 'fire_department' => 'BOMBERIL', 'environmental' => 'AMBIENTAL'];

    /**
     * @return array<string, array{int, array{property: string, fire_department: string, environmental: string}}>
     */
    public static function conceptSets(): array
    {
        return [
            'forgiveness' => [18, ['property' => '01', 'fire_department' => '02', 'environmental' => '03']],
            'exoneration' => [32, ['property' => '04', 'fire_department' => '05', 'environmental' => '06']],
            'exemption' => [33, ['property' => '07', 'fire_department' => '08', 'environmental' => '09']],
        ];
    }

    /**
     * @param array{property: string, fire_department: string, environmental: string} $expected
     */
    #[DataProvider('conceptSets')]
    public function test_each_voucher_type_has_its_own_write_off_concepts(int $voucherType, array $expected): void
    {
        $this->assertSame($expected, SettlementVoucherAccounting::concepts($voucherType));
    }

    public function test_an_unknown_voucher_type_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('comprobante type 5');

        SettlementVoucherAccounting::concepts(5);
    }

    public function test_the_cadastral_code_falls_back_to_the_pre_rename_key(): void
    {
        $this->assertSame('A', SettlementVoucherAccounting::cadastralCode(['cadastral_code' => 'A', 'codigo_catastro' => 'B']));
        $this->assertSame('B', SettlementVoucherAccounting::cadastralCode(['codigo_catastro' => 'B']));
        $this->assertSame('', SettlementVoucherAccounting::cadastralCode([]));
    }

    /**
     * @param array{property: string, fire_department: string, environmental: string} $concepts
     */
    #[DataProvider('conceptSets')]
    public function test_lines_are_booked_on_the_voucher_types_concept_accounts(int $voucherType, array $concepts): void
    {
        $con = $this->seededConnection();

        $lines = SettlementVoucherAccounting::lines($con, $voucherType, [$this->year(2019, 1000.0, 100.0, 50.0)], 'Label', self::CADASTRAL_CODE);

        $expected = [];

        foreach (['property' => 1000.0, 'fire_department' => 100.0, 'environmental' => 50.0] as $amountName => $amount) {
            foreach (self::CHART[$concepts[$amountName]] as [$account, $isDebit]) {
                $expected[] = [
                    'account' => $account,
                    'debit' => $isDebit ? $amount : 0.0,
                    'credit' => $isDebit ? 0.0 : $amount,
                    'description' => 'LABEL ' . self::DESCRIPTIONS[$amountName] . ' COD CAT ' . self::CADASTRAL_CODE . ' - 2019',
                ];
            }
        }

        $actual = array_map(fn (array $line): array => [
            'account' => $line['account'],
            'debit' => $line['debit'],
            'credit' => $line['credit'],
            'description' => $line['description'],
        ], $lines);

        $this->assertEqualsCanonicalizing($expected, $actual);
        CashReceiptAccounting::assertBalanced($lines);
    }

    public function test_exoneration_does_not_fall_back_to_the_forgiveness_concepts(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '06'");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('concept 06');

        SettlementVoucherAccounting::lines($con, 32, [$this->year(2019, 0.0, 0.0, 50.0)], 'Exoneracion', self::CADASTRAL_CODE);
    }

    public function test_a_concept_without_an_amount_is_not_looked_up(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo IN ('08', '09')");

        $lines = SettlementVoucherAccounting::lines($con, 33, [$this->year(2019, 1000.0, 0.0, 0.0)], 'Exento', self::CADASTRAL_CODE);

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column($lines, 'account'));
    }

    public function test_the_latest_parametrization_of_a_concept_is_used_whatever_its_date(): void
    {
        $con = $this->seededConnection();
        $this->seedConceptAccount($con, '07', '419510000', true, '2020-01-01');
        // AMS v0.1 took the newest rows even when they start after the voucher's date.
        $this->seedConceptAccount($con, '07', '419510099', true, '2099-01-01');
        $this->seedConceptAccount($con, '07', '130507099', false, '2099-01-01');

        $lines = SettlementVoucherAccounting::lines($con, 33, [$this->year(2019, 1000.0, 0.0, 0.0)], 'Exento', self::CADASTRAL_CODE);

        $this->assertEqualsCanonicalizing(['419510099', '130507099'], array_column($lines, 'account'));
    }

    public function test_inactive_account_rows_are_ignored(): void
    {
        $con = $this->seededConnection();
        $this->seedConceptAccount($con, '07', '419510099', true, '2099-01-01', false);

        $lines = SettlementVoucherAccounting::lines($con, 33, [$this->year(2019, 1000.0, 0.0, 0.0)], 'Exento', self::CADASTRAL_CODE);

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column($lines, 'account'));
    }

    public function test_a_voucher_is_written_with_every_required_column_and_the_next_number_of_its_type(): void
    {
        $con = $this->seededConnection();
        $this->createVoucherTables($con);
        SettlementVoucherAccounting::ensureRegistry($con);
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
        // The legacy screen already numbered vouchers of this type.
        $con->query(
            "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (692, 18, '2026-09-09', 'PRESCRIPCION', 0, 0, 0, 0, '1')"
        );

        $lines = SettlementVoucherAccounting::lines($con, 18, [$this->year(2019, 1000.0, 0.0, 0.0)], 'Prescripcion', self::CADASTRAL_CODE);
        $voucherNumber = SettlementVoucherAccounting::record($con, 18, 7, $lines, 'PRESCRIPCION No. 7', '2026-11-04', '17300000', self::CADASTRAL_CODE);

        $this->assertSame(693, $voucherNumber);
        $this->assertSame(
            [
                ['419510002', '1000', '0', '1', '2026', '18', '693', self::CADASTRAL_CODE],
                ['130507002', '0', '1000', '1', '2026', '18', '693', self::CADASTRAL_CODE],
            ],
            $con->query(
                "SELECT cuenta, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, cedula_catastral
                 FROM comprobante_det WHERE id_comp = '18 693' ORDER BY id_det"
            )->fetch_all(MYSQLI_NUM)
        );
        $this->assertSame(
            ['1000', '1000', '0', '1'],
            $con->query('SELECT total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE tipo_comp = 18 AND numerotipo = 693')->fetch_row()
        );
        $this->assertSame(['voucher_number' => 693, 'reversed_at' => null], SettlementVoucherAccounting::registryEntry($con, 18, 7));
    }

    /**
     * @return array<string, int|float|bool>
     */
    private function year(int $fiscalYear, float $property, float $fireDepartment, float $environmental): array
    {
        return ['property' => $property, 'fire_department' => $fireDepartment, 'environmental' => $environmental]
            + CashReceiptAccounting::emptyYear($fiscalYear);
    }

    private function seededConnection(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);

        foreach (self::CHART as $concept => $accounts) {
            foreach ($accounts as [$account, $isDebit]) {
                $this->seedConceptAccount($con, (string) $concept, $account, $isDebit);
            }
        }

        return $con;
    }
}
