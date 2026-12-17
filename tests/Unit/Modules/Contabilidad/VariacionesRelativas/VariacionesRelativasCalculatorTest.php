<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasCalculator;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasCriteria;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasLine;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasResult;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-variacionesRelativas.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class VariacionesRelativasCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string CASH = '110505001';

    /** The second quarter of 2026, against that of 2025. */
    private const string QUARTER = '10406';

    /**
     * 2025: its quarter (40) and the opening (500). 2026: its quarter
     * (100), the opening (500) and everything from 2018 to March 31 (40 of
     * 2025 and -30 of 2026).
     */
    public function test_each_year_adds_its_period_the_openings_and_the_movements_since_2018_and_rolls_up(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-05-10', [[self::BANK, 100, 0]]);
        $this->voucher($con, 6, 2, '2026-02-10', [[self::BANK, 0, 30]]);
        $this->voucher($con, 6, 3, '2025-05-10', [[self::BANK, 40, 0]]);
        $this->voucher($con, 102, 1, '2024-01-01', [[self::BANK, 500, 0]]);
        $this->voucher($con, 6, 4, '2017-12-31', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 6, 5, '2026-07-01', [[self::BANK, 1000, 0]]);

        $result = $this->calculate($con);

        $this->assertSame([
            ['1', 540.0, 610.0], ['11', 540.0, 610.0], ['1110', 540.0, 610.0], ['111005', 540.0, 610.0], [self::BANK, 540.0, 610.0],
        ], $this->rows($result));
        $line = $result->lines[4];
        $this->assertTrue($line->isDetail);
        $this->assertFalse($result->lines[0]->isDetail);
        $this->assertSame(70.0, $line->relativeVariation);
        $this->assertEqualsWithDelta(12.962962962963, $line->percentVariation, 1e-9);
        $this->assertSame([540.0, 610.0], [$result->previousTotal, $result->currentTotal]);
    }

    public function test_the_opening_is_type_7_when_the_entity_has_no_type_102(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante WHERE codigo = 102');
        $this->voucher($con, 102, 1, '2024-01-01', [[self::BANK, 500, 0]]);
        $this->voucher($con, 7, 1, '2010-01-01', [[self::BANK, 50, 0]]);

        $this->assertSame([self::BANK, 50.0, 50.0], $this->rows($this->calculate($con))[4]);
    }

    public function test_the_period_leaves_out_the_closing_and_adjustment_types_and_the_earlier_movements_keep_type_13(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 101, 102, 103, 104] as $number => $type) {
            $this->voucher($con, $type, $number + 10, '2026-05-10', [[self::BANK, 1, 0]]);
        }
        $this->voucher($con, 6, 1, '2026-05-10', [[self::BANK, 1, 0]], status: '0');
        $this->voucher($con, 13, 2, '2026-02-10', [[self::BANK, 7, 0]]);
        $this->voucher($con, 19, 3, '2026-02-10', [[self::BANK, 70, 0]]);

        $this->assertSame([self::BANK, 1.0, 8.0], $this->rows($this->calculate($con))[4]);
    }

    public function test_the_opening_and_earlier_movements_leave_out_the_other_cost_centers_and_lines_without_one(): void
    {
        $con = $this->database();
        $con->query('ALTER TABLE comprobante_det MODIFY centrocosto VARCHAR(2) NULL');
        $this->voucher($con, 102, 1, '2024-01-01', [[self::BANK, 1, 0, '02'], [self::BANK, 10, 0, null], [self::BANK, 100, 0]]);
        $this->voucher($con, 6, 1, '2026-02-01', [[self::BANK, 1000, 0, '02']]);
        $this->voucher($con, 6, 2, '2026-05-01', [[self::BANK, 10000, 0, '02'], [self::BANK, 100000, 0, null]]);

        $this->assertSame([self::BANK, 100.0, 110100.0], $this->rows($this->calculate($con))[4]);
    }

    public function test_an_account_out_of_the_chart_with_amounts_in_only_one_year_is_lost(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-05-10', [['111005002', 5, 0], ['240101001', 0, 5]]);
        $this->voucher($con, 6, 2, '2025-05-10', [['240101001', 0, 2]]);

        $accounts = array_map(fn (array $row): string => $row[0], $this->rows($this->calculate($con)));

        $this->assertNotContains('111005002', $accounts);
        $this->assertContains('111005', $accounts);
        $this->assertContains('240101001', $accounts);
    }

    public function test_a_chart_account_with_amounts_in_one_year_shows_and_has_no_percentage(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-05-10', [[self::CASH, 5, 0]]);

        $line = $this->calculate($con)->lines[4];

        $this->assertSame([self::CASH, 0.0, 5.0, null], [$line->account, $line->previousBalance, $line->currentBalance, $line->percentVariation]);
        $this->assertFalse($line->isUnchanged());
    }

    public function test_an_unchanged_account_is_marked(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 1, '2024-01-01', [[self::BANK, 0, 5.5]]);

        $line = $this->calculate($con)->lines[4];

        $this->assertSame(0.0, $line->percentVariation);
        $this->assertSame('0.00 %', $line->toArray()['percent_variation_formato']);
        $this->assertTrue($line->isUnchanged());
    }

    /**
     * The account is 1 and 6 (5 plus the 2025 movement before the 2026
     * quarter); its parents take it before the four digit pass doubles it.
     */
    public function test_a_code_as_long_as_a_level_is_added_into_itself(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-05-10', [['1110', 5, 0]]);
        $this->voucher($con, 6, 2, '2025-05-10', [['1110', 1, 0]]);

        $this->assertSame([['1', 1.0, 6.0], ['11', 1.0, 6.0], ['1110', 2.0, 12.0]], $this->rows($this->calculate($con)));
    }

    public function test_a_name_that_breaks_the_legacy_quoting_loses_the_row_and_long_names_are_cut(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET nombre = 'Caja d''Or' WHERE cuenta = '".self::CASH."'");
        $con->query("UPDATE cuentasnicsp SET nombre = '".str_repeat('x', 120)."' WHERE cuenta = '".self::BANK."'");
        $this->voucher($con, 6, 1, '2026-05-10', [[self::CASH, 5, 0], [self::BANK, 5, 0]]);
        $this->voucher($con, 6, 2, '2025-05-10', [[self::CASH, 5, 0], [self::BANK, 5, 0]]);

        $result = $this->calculate($con);

        $this->assertNotContains(self::CASH, array_map(fn (VariacionesRelativasLine $line): string => $line->account, $result->lines));
        $this->assertSame(100, strlen($result->lines[count($result->lines) - 1]->name));
    }

    public function test_the_amounts_are_cut_to_14_significant_digits(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-05-10', [[self::BANK, 0.1, 0], [self::BANK, 0.2, 0]]);

        $this->assertSame(0.3, $this->calculate($con)->lines[4]->currentBalance);
    }

    public function test_without_five_active_levels_nothing_is_listed(): void
    {
        $con = $this->database();
        $con->query('UPDATE nivelesctas SET estado = \'N\' WHERE id_nivel = 5');
        $this->voucher($con, 6, 1, '2026-05-10', [[self::BANK, 5, 0]]);

        $this->assertSame([], $this->calculate($con)->lines);
    }

    public function test_the_detail_accounts_with_a_note_of_the_year_and_period_are_marked(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO conta_notas VALUES ('9:5', '2026-07-01', 'u', 'conta', 2026, '".self::QUARTER."', ".self::BANK.", 'Nota', 0), ('9:5', '2026-07-01', 'u', 'conta', 2025, '".self::QUARTER."', ".self::CASH.", 'Nota', 0)");
        $this->voucher($con, 6, 1, '2026-05-10', [[self::BANK, 5, 0], [self::CASH, 5, 0]]);

        $marked = array_map(fn (VariacionesRelativasLine $line): array => [$line->account, $line->hasNote], $this->calculate($con)->lines);

        $this->assertContains([self::BANK, true], $marked);
        $this->assertContains([self::CASH, false], $marked);
    }

    public function test_the_criteria_dates_end_on_the_months_last_day(): void
    {
        $criteria = new VariacionesRelativasCriteria(2024, new PeriodoChip(9, '10102', 'Ene-Feb'));

        $this->assertSame(['2024-01-01', '2024-02-29', '2023-01-01', '2023-02-28'], [$criteria->dateFrom(), $criteria->dateTo(), $criteria->previousDateFrom(), $criteria->previousDateTo()]);
    }

    public function test_a_period_with_impossible_months_is_refused(): void
    {
        $this->expectExceptionMessage('El periodo no es válido.');

        new VariacionesRelativasCriteria(2024, new PeriodoChip(9, '11301', 'Mal'));
    }

    private function calculate(mysqli $con): VariacionesRelativasResult
    {
        return (new VariacionesRelativasCalculator($this->throwawayConnection()))->calculate(new VariacionesRelativasCriteria(2026, new PeriodoChip(2, self::QUARTER, 'Abr-Jun')));
    }

    /**
     * @return list<array{string, float, float}>
     */
    private function rows(VariacionesRelativasResult $result): array
    {
        return array_map(fn (VariacionesRelativasLine $line): array => [$line->account, $line->previousBalance, $line->currentBalance], $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string|null}>  $lines  account, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, 'Concepto', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $costCenter = array_key_exists(3, $line) ? $line[3] : '01';
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES ('1', ?, '1001', ?, '', '', ?, ?, '1', '2026', ?, ?, 0, 0, '')");
            $statement->bind_param('ssddii', $line[0], $costCenter, $line[1], $line[2], $type, $number);
            $statement->execute();
        }
    }

    /**
     * Levels of 1, 2, 4, 6 and 9 positions, the NICSP chart with two
     * auxiliary accounts and their parents, the opening type 102, cost
     * center 02 outside the entity and the notes table.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE nivelesctas (id_nivel INT, digitos INT, estado VARCHAR(1), nombre INT, posiciones INT)');
        $con->query("INSERT INTO nivelesctas VALUES (1, 1, 'S', 0, 1), (2, 1, 'S', 0, 2), (3, 2, 'S', 0, 4), (4, 2, 'S', 0, 6), (5, 3, 'S', 0, 9)");
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('1', 'Activos', 'Mayor', 'S'), ('11', 'Efectivo', 'Mayor', 'S'), ('1110', 'Depositos', 'Mayor', 'S'), ('111005', 'Cuenta corriente', 'Mayor', 'S'),
            ('".self::BANK."', 'Banco', 'Auxiliar', 'S'), ('1105', 'Caja', 'Mayor', 'S'), ('110505', 'Caja general', 'Mayor', 'S'), ('".self::CASH."', 'Caja principal', 'Auxiliar', 'S'),
            ('2', 'Pasivos', 'Mayor', 'S'), ('240101001', 'Proveedores', 'Auxiliar', 'N')");
        $con->query('CREATE TABLE tipo_comprobante (codigo VARCHAR(4))');
        $con->query("INSERT INTO tipo_comprobante VALUES ('6'), ('102')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'S'), ('02', 'N')");
        $con->query('CREATE TABLE conta_notas (hora VARCHAR(5) NOT NULL, fecha DATE NOT NULL, usuario VARCHAR(10) NOT NULL, modulo VARCHAR(10) NOT NULL, vigencia INT NOT NULL, periodo VARCHAR(10) NOT NULL, cuenta INT NOT NULL, notas VARCHAR(900) NOT NULL, saldofinal DOUBLE NOT NULL, PRIMARY KEY (modulo, vigencia, periodo, cuenta))');

        return $con;
    }
}
