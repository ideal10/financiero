<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\Reporte\ColumnaReporte;
use Modules\Contabilidad\Exogena\Reporte\CuentaReporte;
use Modules\Contabilidad\Exogena\Reporte\ExogenaCalculator;
use Modules\Contabilidad\Exogena\Reporte\ExogenaReport;
use Modules\Contabilidad\Exogena\Reporte\ExogenaSource;
use Modules\Contabilidad\Exogena\Reporte\ExogenaSpreadsheet;
use Modules\Contabilidad\Exogena\Reporte\MovimientoReporte;
use Modules\Contabilidad\Exogena\Reporte\TerceroReporte;
use Modules\Contabilidad\Exogena\TipoValor;
use PHPUnit\Framework\TestCase;

/**
 * Columns: the 13 fixed ones, of which only Concepto (1) and Documento (3)
 * show; 14 Pagos (main) and 15 Retención. The quirks of the legacy report
 * each have their test.
 */
final class ExogenaCalculatorTest extends TestCase
{
    public function test_a_format_without_settings_cannot_be_reported(): void
    {
        $this->expectException(InvalidExogena::class);
        $this->expectExceptionMessage('El formato 1009 no está configurado.');

        (new ExogenaCalculator(self::source([], [], columns: [])))->calculate('1009', 2026);
    }

    public function test_one_row_per_third_party_and_concept_by_document(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, main: true), self::account('5004', '5112', 14, main: true), self::account('5002', '2436', 15, TipoValor::Credito)],
            [
                '5111' => [['511101', '900', 100, 0, '1'], ['511102', '900', 50, 0, '2'], ['511101', '800', 10, 0, '3']],
                '5112' => [['511201', '900', 7, 0, '4']],
                '2436' => [['243601', '900', 0, 5, '2'], ['243601', '900', 0, 99, '77']],
            ],
        );

        $this->assertSame(['Fija 1', 'Fija 3', 'Pagos', 'Retención'], array_column($report->columns, 'name'));
        // The withholding of voucher 77 does not count: no main account moved in it.
        $this->assertSame([['5002', '800', 10.0, 0.0], ['5002', '900', 150.0, 5.0], ['5004', '900', 7.0, 0.0]], $report->rows);
        $this->assertSame([null, null, 167.0, 5.0], $report->totals());
    }

    public function test_what_each_type_takes(): void
    {
        $this->assertSame([30.0, 70.0, -40.0, 40.0, 40.0], array_map(static fn (TipoValor $type): float => $type->of(30, 70), TipoValor::cases()));
    }

    public function test_an_unknown_third_party_is_left_out(): void
    {
        $this->assertSame([], $this->report([self::account('5002', '5111', 14, main: true)], ['5111' => [['511101', '111', 100, 0, '1']]])->rows);
    }

    public function test_a_row_whose_main_columns_add_up_to_zero_is_left_out(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, TipoValor::Debito, main: true), self::account('5002', '2436', 15, TipoValor::Credito)],
            ['5111' => [['511101', '900', 0, 100, '1']], '2436' => [['243601', '900', 0, 5, '1']]],
        );

        $this->assertSame([], $report->rows);
    }

    public function test_a_balance_adds_what_there_was_before_the_year(): void
    {
        $report = $this->report([self::account('1315', '1305', 14, TipoValor::Saldo, main: true)], ['1305' => [['130505', '900', 100, 30, '1']]], ['130505|900' => 1000.0]);

        $this->assertSame([['1315', '900', 1070.0, 0.0]], $report->rows);
    }

    public function test_quirk_of_several_accounts_only_the_last_prior_balance_counts(): void
    {
        $report = $this->report(
            [self::account('1315', '1305', 14, TipoValor::Saldo, main: true)],
            ['1305' => [['130505', '900', 10, 0, '1'], ['130510', '900', 20, 0, '2']]],
            ['130505|900' => 1000.0, '130510|900' => 500.0],
        );

        $this->assertSame([['1315', '900', 530.0, 0.0]], $report->rows);
    }

    public function test_quirk_the_voucher_that_opens_a_row_can_add_again(): void
    {
        $accounts = [self::account('5002', '5111', 14, main: true)];

        // Voucher 1 opens the row and adds again; voucher 2 only adds once.
        $this->assertSame([['5002', '900', 175.0, 0.0]], $this->report($accounts, ['5111' => [
            ['511101', '900', 100, 0, '1'], ['511102', '900', 50, 0, '1'], ['511103', '900', 25, 0, '2'], ['511104', '900', 12, 0, '2'],
        ]])->rows);
    }

    public function test_quirk_a_voucher_does_not_add_to_the_column_in_a_second_concept(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, main: true), self::account('5004', '5112', 14, main: true)],
            ['5111' => [['511101', '900', 100, 0, '1'], ['511101', '900', 50, 0, '2']], '5112' => [['511201', '900', 7, 0, '3'], ['511201', '900', 9, 0, '2']]],
        );

        $this->assertSame([['5002', '900', 150.0, 0.0], ['5004', '900', 7.0, 0.0]], $report->rows);
    }

    public function test_quirk_of_the_other_accounts_only_the_first_movement_of_a_voucher_counts(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, main: true), self::account('5002', '2436', 15, TipoValor::Credito)],
            ['5111' => [['511101', '900', 100, 0, '1'], ['511101', '900', 50, 0, '2']], '2436' => [['243601', '900', 0, 5, '2'], ['243602', '900', 0, 8, '2']]],
        );

        $this->assertSame([['5002', '900', 150.0, 5.0]], $report->rows);
    }

    public function test_quirk_the_other_accounts_of_the_voucher_that_opens_a_row_are_lost(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, main: true), self::account('5002', '2436', 15, TipoValor::Credito)],
            ['5111' => [['511101', '900', 100, 0, '1']], '2436' => [['243601', '900', 0, 5, '1']]],
        );

        $this->assertSame([['5002', '900', 100.0, 0.0]], $report->rows);
    }

    public function test_quirk_codes_that_are_the_same_number_are_the_same_concept(): void
    {
        $report = $this->report(
            [self::account('01', '5111', 14, main: true), self::account('1', '5112', 14, main: true)],
            ['5111' => [['511101', '900', 100, 0, '1']], '5112' => [['511201', '900', 7, 0, '2']]],
        );

        $this->assertSame([['01', '900', 107.0, 0.0]], $report->rows);
    }

    public function test_quirk_hidden_columns_still_keep_a_row(): void
    {
        $columns = [...self::columns(), new ColumnaReporte(16, 'Oculta', true, 100, false)];
        $report = (new ExogenaCalculator(self::source([self::account('5002', '5111', 16, main: true)], ['5111' => [['511101', '900', 100, 0, '1']]], columns: $columns)))->calculate('1001', 2026);

        $this->assertSame([['5002', '900', 0.0, 0.0]], $report->rows);
    }

    public function test_a_third_party_that_only_moved_in_the_other_accounts_has_no_row(): void
    {
        $report = $this->report(
            [self::account('5002', '5111', 14, main: true), self::account('5002', '2436', 15, TipoValor::Credito)],
            ['5111' => [['511101', '900', 100, 0, '1']], '2436' => [['243601', '800', 0, 5, '1']]],
        );

        $this->assertSame([['5002', '900', 100.0, 0.0]], $report->rows);
    }

    public function test_what_moved_under_another_concept_goes_to_the_row_of_its_main_account(): void
    {
        $report = $this->report(
            [self::account('5002', '2436', 15, TipoValor::Credito), self::account('5004', '5111', 14, main: true)],
            ['5111' => [['511101', '900', 100, 0, '1'], ['511101', '900', 50, 0, '2']], '2436' => [['243601', '900', 0, 5, '2']]],
        );

        $this->assertSame([['5004', '900', 150.0, 5.0]], $report->rows);
    }

    public function test_the_fixed_columns_are_filled_by_position_with_colombia_as_country(): void
    {
        $columns = array_map(static fn (ColumnaReporte $column): ColumnaReporte => new ColumnaReporte($column->id, $column->name, $column->isCalculated, $column->limit, true), self::columns());
        $report = (new ExogenaCalculator(self::source([self::account('5002', '5111', 14, main: true)], ['5111' => [['511101', '900', 100, 0, '1']]], columns: $columns)))->calculate('1001', 2026);

        $this->assertSame([['5002', '31', '900', '7', 'PEREZ', 'DIAZ', 'ANA', 'LUZ', 'EMPRESA 900', 'CALLE 1', '05', '001', '169', 100.0, 0.0]], $report->rows);
    }

    public function test_the_spreadsheet_keeps_the_legacy_cells(): void
    {
        $spreadsheet = new ExogenaSpreadsheet($this->report([self::account('01', '5111', 14, main: true)], ['5111' => [['511101', '900', 100.5, 0, '1']]]));
        $sheet = $spreadsheet->build()->getActiveSheet();

        $this->assertSame('exogena_formato_1001_2026.xlsx', $spreadsheet->fileName());
        $this->assertSame('Exogena', $sheet->getTitle());
        $this->assertSame([
            ['CONTABILIDAD', null, null, null],
            ['EXÓGENA FORMATO 1001 AÑO 2026', null, null, null],
            ['Fija 1', 'Fija 3', 'Pagos', 'Retención'],
            ['01', 900, 100.5, 0.0],
        ], $sheet->toArray(formatData: false));
        $this->assertSame(['A1:D1', 'A2:D2'], array_values($sheet->getMergeCells()));
    }

    /**
     * @param  list<CuentaReporte>  $accounts
     * @param  array<array-key, list<array{string, string, float|int, float|int, string}>>  $movements
     * @param  array<string, float>  $openings
     */
    private function report(array $accounts, array $movements, array $openings = []): ExogenaReport
    {
        return (new ExogenaCalculator(self::source($accounts, $movements, $openings)))->calculate('1001', 2026);
    }

    private static function account(string $concept, string $account, int $column, TipoValor $type = TipoValor::DebitoCredito, bool $main = false): CuentaReporte
    {
        return new CuentaReporte($concept, $account, $column, $type, $main);
    }

    /**
     * @return list<ColumnaReporte>
     */
    private static function columns(): array
    {
        return [
            ...array_map(static fn (int $n): ColumnaReporte => new ColumnaReporte($n, "Fija {$n}", false, 0, in_array($n, [1, 3], true)), range(1, 13)),
            new ColumnaReporte(14, 'Pagos', true, 100, true),
            new ColumnaReporte(15, 'Retención', true, 0, true),
        ];
    }

    /**
     * @param  list<CuentaReporte>  $accounts
     * @param  array<array-key, list<array{string, string, float|int, float|int, string}>>  $movements  account => [account, document, debit, credit, voucher]
     * @param  array<string, float>  $openings  "account|document" => balance
     * @param  list<ColumnaReporte>|null  $columns
     */
    private static function source(array $accounts, array $movements, array $openings = [], ?array $columns = null): ExogenaSource
    {
        return new readonly class ($accounts, $movements, $openings, $columns ?? self::columns()) implements ExogenaSource {
            public function __construct(private array $accounts, private array $movements, private array $openings, private array $columns)
            {
            }

            public function columns(string $format): array
            {
                return $this->columns;
            }

            public function accounts(string $format): array
            {
                return $this->accounts;
            }

            public function movements(string $account, int $year): array
            {
                return array_map(static fn (array $row): MovimientoReporte => new MovimientoReporte($row[0], $row[1], (float) $row[2], (float) $row[3], $row[4]), $this->movements[$account] ?? []);
            }

            public function openingBalance(string $account, string $thirdParty, int $year): float
            {
                return $this->openings["{$account}|{$thirdParty}"] ?? 0.0;
            }

            public function thirdParties(): array
            {
                $person = static fn (string $document): TerceroReporte => new TerceroReporte('31', $document, '7', 'PEREZ', 'DIAZ', 'ANA', 'LUZ', "EMPRESA {$document}", 'CALLE 1', '05', '001');

                return ['900' => $person('900'), '800' => $person('800')];
            }
        };
    }
}
