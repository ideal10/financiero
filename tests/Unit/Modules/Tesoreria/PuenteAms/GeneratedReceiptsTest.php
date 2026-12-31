<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\SaldoAcuerdo;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use PHPUnit\Framework\TestCase;

/**
 * Property tax receipts of generated documents: electronic payments with their
 * charge, and agreements paid in parts until the last payment. What each
 * account must end with is worked out here from what AMS sends, apart from
 * the code that builds the entries.
 */
final class GeneratedReceiptsTest extends TestCase
{
    use GeneratesCases;

    private const string BANK = '111006097';

    private const string BRIDGE = '290590001';

    private const int YEAR = 2026;

    public function test_an_electronic_payment_books_every_peso_in_its_account(): void
    {
        $this->eachCase(3000, function (): array {
            $assessments = $this->assessments($this->chance(70) ? self::YEAR : self::YEAR - 1);
            $charge = $this->chance(50) ? $this->pesos() : 0;

            return ['cadastral_code' => $this->cadastralCode(), 'assessments' => $assessments, 'charge' => $charge, 'amount' => $this->totalOf($assessments) + $charge];
        }, function (array $payment): void {
            if ($payment['amount'] === 0) {
                return;
            }
            $entries = $this->receipt($payment['cadastral_code'], $payment['assessments'], self::BANK, $payment['charge']);

            $this->assertSame($this->expected($payment['cadastral_code'], $payment['assessments'], self::BANK, $payment['charge']), $this->balances($entries['lines']));
            $this->assertSame($payment['amount'] * 100, array_sum(array_column($entries['receipt_details'], 'amount')));
            $this->assertSame($this->expectedBudget($payment['assessments'], $payment['charge']), array_sum(array_column($entries['budget'], 'amount')));
        });
    }

    public function test_an_agreement_paid_in_parts_leaves_nothing_in_the_bridge_account(): void
    {
        $this->eachCase(3000, function (): array {
            do {
                $assessments = $this->assessments($this->chance(70) ? self::YEAR : self::YEAR - 1);
            } while ($this->totalOf($assessments) === 0);

            return ['cadastral_code' => $this->cadastralCode(), 'payments' => $this->agreementPayments($assessments)];
        }, function (array $agreement): void {
            $inBridge = 0;
            foreach ($agreement['payments'] as $payment) {
                SaldoAcuerdo::assertSettled(new AmsRequest(['agreement' => $payment['agreement']], contract: 1));
                $inBridge += (int) $payment['amount'] * 100;

                if ($this->totalOf($payment['settled_assessments']) > 0) {
                    $entries = $this->receipt($agreement['cadastral_code'], $payment['settled_assessments'], self::BRIDGE);
                    $this->assertSame($this->expected($agreement['cadastral_code'], $payment['settled_assessments'], self::BRIDGE), $this->balances($entries['lines']));
                    $inBridge -= $this->balances($entries['lines'])[self::BRIDGE];
                }

                $this->assertSame(((int) $payment['agreement']['paid_to_date'] - (int) $payment['agreement']['settled_to_date']) * 100, $inBridge);
            }
            $this->assertTrue($payment['agreement']['is_final']);
            $this->assertSame(0, $inBridge);
        });
    }

    public function test_a_peso_of_difference_in_any_part_is_refused(): void
    {
        $this->eachCase(1000, fn (): array => ['assessments' => $this->aPesoOff($this->assessments(self::YEAR))], function (array $payment): void {
            try {
                ContabilizacionReciboCaja::summarizeAssessments(new AmsRequest([], contract: 1), $payment['assessments']);
            } catch (AmountMismatch) {
                $this->addToAssertionCount(1);

                return;
            }
            $this->fail('A document a peso off was taken.');
        });
    }

    private function cadastralCode(): string
    {
        return $this->chance(50) ? CubarralChart::URBAN : CubarralChart::RURAL;
    }

    /**
     * The agreement paid in up to 12 payments of any size. A payment settles
     * the years, oldest first, that what was paid so far covers.
     *
     * @param  list<array<string, mixed>>  $assessments
     * @return list<array<string, mixed>>
     */
    private function agreementPayments(array $assessments): array
    {
        $total = $this->totalOf($assessments);
        $marks = [$total];
        for ($i = $this->random->getInt(0, 11); $i > 0; $i--) {
            $marks[] = $this->random->getInt(1, $total);
        }
        $marks = array_unique($marks);
        sort($marks);

        $payments = [];
        $before = $settledToDate = 0;
        foreach ($marks as $paidToDate) {
            $settled = [];
            while ($assessments !== [] && $settledToDate + $this->totalOf([$assessments[0]]) <= $paidToDate) {
                $settledToDate += $this->totalOf([$assessments[0]]);
                $settled[] = array_shift($assessments);
            }
            $payments[] = [
                'amount' => (string) ($paidToDate - $before),
                'settled_assessments' => $settled,
                'agreement' => ['total' => (string) $total, 'paid_to_date' => (string) $paidToDate, 'settled_to_date' => (string) $settledToDate, 'is_final' => $paidToDate === $total],
            ];
            $before = $paidToDate;
        }

        return $payments;
    }

    /**
     * @param  list<array<string, mixed>>  $assessments
     * @return array<string, list<array<string, mixed>>>
     */
    private function receipt(string $cadastralCode, array $assessments, string $debitAccount, int $charge = 0): array
    {
        $years = ContabilizacionReciboCaja::summarizeAssessments(new AmsRequest([], contract: 1), $assessments);

        return ContabilizacionReciboCaja::buildEntriesWith(
            CubarralChart::incomeConcepts(...),
            CubarralChart::conceptAccounts(...),
            $cadastralCode,
            ContabilizacionReciboCaja::assignAdministrativeCharge($years, Cents::fromString((string) $charge)),
            $debitAccount,
            self::YEAR
        );
    }

    /**
     * The property tax is collected from its receivable, whole, and its
     * discount is a cost; the environmental surcharge is owed to somebody
     * else; everything else is an income. The money is in the debit account.
     *
     * @param  list<array<string, mixed>>  $assessments
     * @return array<string, int>
     */
    private function expected(string $cadastralCode, array $assessments, string $debitAccount, int $charge = 0): array
    {
        $isRural = $cadastralCode === CubarralChart::RURAL;
        $lines = [['account' => '411090001', 'debit' => 0, 'credit' => $charge], ['account' => $debitAccount, 'debit' => $charge, 'credit' => 0]];
        foreach ($assessments as $assessment) {
            $receivable = match (true) {
                $assessment['fiscal_year'] === self::YEAR => $isRural ? '130507002' : '130507001',
                default => $isRural ? '130507004' : '130507003',
            };
            foreach ($assessment['details'] as $detail) {
                [$account, $interestAccount] = match ($detail['type']) {
                    'property' => [$receivable, '410507002'],
                    'environmental' => [$isRural ? '240719003' : '240719001', '240719002'],
                    'fire_department' => [$isRural ? '410562002' : '410562001', '411003002'],
                    'street_lighting' => ['410545001', ''],
                };
                $lines[] = ['account' => $account, 'debit' => 0, 'credit' => (int) $detail['net_value'] + (int) $detail['incentive_discount']];
                $lines[] = ['account' => '419510001', 'debit' => (int) $detail['incentive_discount'], 'credit' => 0];
                $lines[] = ['account' => $interestAccount, 'debit' => 0, 'credit' => (int) $detail['interest'] - (int) $detail['interest_discount']];
                $lines[] = ['account' => $debitAccount, 'debit' => (int) $detail['total'], 'credit' => 0];
            }
        }

        return array_map(static fn (int $pesos): int => $pesos * 100, $this->balances($lines));
    }

    /**
     * The rubros take what was collected, but for the property tax, which is
     * reported less that year's environmental surcharge (as v0.1 did).
     *
     * @param  list<array<string, mixed>>  $assessments
     */
    private function expectedBudget(array $assessments, int $charge): int
    {
        $budget = $charge;
        foreach ($assessments as $assessment) {
            $net = array_column($assessment['details'], 'net_value', 'type');
            $budget += $this->totalOf([$assessment]) - min((int) $net['property'], (int) ($net['environmental'] ?? 0));
        }

        return $budget * 100;
    }
}
