<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaStatus;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionWorksheet;
use PHPUnit\Framework\TestCase;

/**
 * The line takes the balances and the difference of the account's
 * reconciliation as the Conciliación bancaria screen works them out, and the
 * status as cont-buscaconciliacion.php did; each kept quirk has its own test
 * so a later fix is a deliberate change.
 */
final class ConciliacionBancariaLineTest extends TestCase
{
    public function test_no_reconciliation_is_not_reconciled_with_zero_balances(): void
    {
        $line = ConciliacionBancariaLine::compute('111005001', 'Banco', null, 500.0, 'extracto.pdf');

        $this->assertSame(ConciliacionBancariaStatus::NotReconciled, $line->status);
        $this->assertSame([0.0, 0.0, 0.0, 500.0, 'extracto.pdf'], [$line->statementBalance, $line->calculatedBalance, $line->difference, $line->bookBalance, $line->statementFile]);
    }

    public function test_the_balances_and_the_difference_are_the_reconciliations(): void
    {
        $line = ConciliacionBancariaLine::compute('111005001', 'Banco', $this->worksheet(1500.0, 1498.5, 1.5), 1500.0);

        $this->assertSame([1500.0, 1498.5, 1.5], [$line->statementBalance, $line->calculatedBalance, $line->difference]);
        $this->assertSame(ConciliacionBancariaStatus::InProgress, $line->status);
    }

    public function test_the_difference_keeps_its_sign_like_on_the_reconciliation(): void
    {
        $line = ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(1000.0, 1300.0, -300.0), 0.0);

        $this->assertSame(-300.0, $line->difference);
        $this->assertSame(ConciliacionBancariaStatus::InProgress, $line->status);
    }

    public function test_a_negative_difference_under_one_peso_is_still_in_progress(): void
    {
        $this->assertSame(ConciliacionBancariaStatus::InProgress, ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(499.5, 500.0, -0.5), 500.0)->status);
    }

    public function test_no_difference_is_reconciled(): void
    {
        $line = ConciliacionBancariaLine::compute('111005001', 'Banco', $this->worksheet(1500.0, 1499.25, 0.0), 1500.0);

        $this->assertSame(ConciliacionBancariaStatus::Reconciled, $line->status);
        $this->assertSame(0.0, $line->difference);
    }

    public function test_the_calculated_balance_and_the_difference_are_rounded_to_cents(): void
    {
        $line = ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(10.01, 7.004, 3.006), 10.0);

        $this->assertSame([7.0, 3.01], [$line->calculatedBalance, $line->difference]);
    }

    public function test_zero_balances_are_reconciled_only_with_zero_book_balance(): void
    {
        $this->assertSame(ConciliacionBancariaStatus::Reconciled, ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(0.0, 0.0, 0.0), 0.0)->status);
        $this->assertSame(ConciliacionBancariaStatus::NotReconciled, ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(0.0, 0.0, 0.0), 800.0)->status);
    }

    public function test_a_zero_statement_with_a_small_calculated_balance_is_not_reconciled(): void
    {
        $this->assertSame(ConciliacionBancariaStatus::NotReconciled, ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(0.0, -0.5, 0.0), 0.0)->status);
    }

    public function test_the_book_balance_does_not_take_part_when_the_statement_balance_is_not_zero(): void
    {
        $this->assertSame(ConciliacionBancariaStatus::Reconciled, ConciliacionBancariaLine::compute('1', 'B', $this->worksheet(700.0, 700.0, 0.0), -9_999.0)->status);
    }

    public function test_the_status_labels_are_the_legacy_texts(): void
    {
        $this->assertSame(
            ['Conciliado', 'En Proceso', 'Sin Conciliar'],
            array_map(fn (ConciliacionBancariaStatus $status): string => $status->label(), ConciliacionBancariaStatus::cases()),
        );
    }

    public function test_money_prints_the_legacy_format(): void
    {
        $this->assertSame('$1.234.567,89', ConciliacionBancariaLine::money(1234567.891));
        $this->assertSame('$-1.500,00', ConciliacionBancariaLine::money(-1500));
        $this->assertSame('$0,00', ConciliacionBancariaLine::money(0));
    }

    public function test_a_screen_row_round_trips(): void
    {
        $line = ConciliacionBancariaLine::compute('111005001', 'Banco', $this->worksheet(1500.0, 1498.5, 1.5), 1500.0, 'extracto.pdf');

        $posted = ConciliacionBancariaLine::fromInput(json_decode((string) json_encode($line->toArray()), true));

        $this->assertEquals(new ConciliacionBancariaLine('111005001', 'Banco', 1500.0, 1498.5, 1.5, 1500.0, ConciliacionBancariaStatus::InProgress), $posted);
    }

    public function test_a_screen_row_with_bad_values_takes_zero_and_not_reconciled(): void
    {
        $line = ConciliacionBancariaLine::fromInput(['account' => ['x'], 'statement_balance' => 'abc', 'status' => 'otro']);

        $this->assertSame(['', '', 0.0, 0.0, ConciliacionBancariaStatus::NotReconciled], [$line->account, $line->bankName, $line->statementBalance, $line->bookBalance, $line->status]);
    }

    private function worksheet(float $statementBalance, float $calculatedBalance, float $difference): ConciliacionWorksheet
    {
        return new ConciliacionWorksheet($statementBalance, $difference, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, $calculatedBalance, []);
    }
}
