<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\BankReconciliationLine;
use Modules\Contabilidad\ConciliacionBancaria\BankReconciliationStatus;
use PHPUnit\Framework\TestCase;

/**
 * The line works the status out as cont-buscaconciliacion.php did, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 */
final class BankReconciliationLineTest extends TestCase
{
    public function test_no_reconciliation_is_not_reconciled_with_zero_calculated_balance(): void
    {
        $line = BankReconciliationLine::compute('111005001', 'Banco', null, null, 500.0, 'extracto.pdf');

        $this->assertSame(BankReconciliationStatus::NotReconciled, $line->status);
        $this->assertSame([0.0, 0.0, 0.0, 500.0, 'extracto.pdf'], [$line->statementBalance, $line->calculatedBalance, $line->difference, $line->bookBalance, $line->statementFile]);
    }

    public function test_matching_balances_are_reconciled(): void
    {
        $line = BankReconciliationLine::compute('111005001', 'Banco', 1500.0, 1500.0, 1500.0);

        $this->assertSame(BankReconciliationStatus::Reconciled, $line->status);
        $this->assertSame(0.0, $line->difference);
    }

    public function test_a_difference_over_one_peso_is_in_progress(): void
    {
        $line = BankReconciliationLine::compute('111005001', 'Banco', 1500.0, 1498.5, 1500.0);

        $this->assertSame(BankReconciliationStatus::InProgress, $line->status);
        $this->assertSame(1.5, $line->difference);
    }

    public function test_a_large_difference_is_still_in_progress(): void
    {
        $this->assertSame(BankReconciliationStatus::InProgress, BankReconciliationLine::compute('1', 'B', 0.0, 25_000_000.0, 0.0)->status);
    }

    public function test_a_difference_up_to_one_peso_counts_as_none_and_shows_zero(): void
    {
        $line = BankReconciliationLine::compute('111005001', 'Banco', 1500.0, 1499.0, 1500.0);

        $this->assertSame(BankReconciliationStatus::Reconciled, $line->status);
        $this->assertSame(0.0, $line->difference);
    }

    public function test_the_difference_is_absolute(): void
    {
        $this->assertSame(300.0, BankReconciliationLine::compute('1', 'B', 1000.0, 1300.0, 0.0)->difference);
    }

    public function test_the_statement_balance_is_rounded_to_cents_and_the_calculated_one_is_not(): void
    {
        $line = BankReconciliationLine::compute('1', 'B', 10.005, 10.004, 10.0);

        $this->assertSame([10.01, 10.004], [$line->statementBalance, $line->calculatedBalance]);
    }

    public function test_zero_balances_are_reconciled_only_with_zero_book_balance(): void
    {
        $this->assertSame(BankReconciliationStatus::Reconciled, BankReconciliationLine::compute('1', 'B', 0.0, 0.0, 0.0)->status);
        $this->assertSame(BankReconciliationStatus::NotReconciled, BankReconciliationLine::compute('1', 'B', 0.0, 0.0, 800.0)->status);
    }

    public function test_a_zero_statement_with_a_small_calculated_balance_is_not_reconciled(): void
    {
        $line = BankReconciliationLine::compute('1', 'B', 0.0, 0.5, 0.0);

        $this->assertSame(BankReconciliationStatus::NotReconciled, $line->status);
        $this->assertSame(0.0, $line->difference);
    }

    public function test_the_book_balance_does_not_take_part_when_the_statement_balance_is_not_zero(): void
    {
        $this->assertSame(BankReconciliationStatus::Reconciled, BankReconciliationLine::compute('1', 'B', 700.0, 700.0, -9_999.0)->status);
    }

    public function test_the_saved_difference_is_ignored(): void
    {
        $this->assertSame(BankReconciliationStatus::Reconciled, BankReconciliationLine::compute('1', 'B', 50.0, 50.0, 0.0)->status);
    }

    public function test_the_status_labels_are_the_legacy_texts(): void
    {
        $this->assertSame(
            ['Conciliado', 'En Proceso', 'Sin Conciliar'],
            array_map(fn (BankReconciliationStatus $status): string => $status->label(), BankReconciliationStatus::cases()),
        );
    }

    public function test_money_prints_the_legacy_format(): void
    {
        $this->assertSame('$1.234.567,89', BankReconciliationLine::money(1234567.891));
        $this->assertSame('$-1.500,00', BankReconciliationLine::money(-1500));
        $this->assertSame('$0,00', BankReconciliationLine::money(0));
    }

    public function test_a_screen_row_round_trips(): void
    {
        $line = BankReconciliationLine::compute('111005001', 'Banco', 1500.0, 1498.5, 1500.0, 'extracto.pdf');

        $posted = BankReconciliationLine::fromInput(json_decode((string) json_encode($line->toArray()), true));

        $this->assertEquals(new BankReconciliationLine('111005001', 'Banco', 1500.0, 1498.5, 1.5, 1500.0, BankReconciliationStatus::InProgress), $posted);
    }

    public function test_a_screen_row_with_bad_values_takes_zero_and_not_reconciled(): void
    {
        $line = BankReconciliationLine::fromInput(['account' => ['x'], 'statement_balance' => 'abc', 'status' => 'otro']);

        $this->assertSame(['', '', 0.0, 0.0, BankReconciliationStatus::NotReconciled], [$line->account, $line->bankName, $line->statementBalance, $line->bookBalance, $line->status]);
    }
}
