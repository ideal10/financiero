<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

/**
 * Generated property tax receipts and what each account must end with, worked
 * out from what AMS sends, apart from the code that builds the entries.
 */
trait ReceiptCases
{
    use GeneratesCases;

    private const int YEAR = 2026;

    private function cadastralCode(): string
    {
        return $this->chance(50) ? CubarralChart::URBAN : CubarralChart::RURAL;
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
}
