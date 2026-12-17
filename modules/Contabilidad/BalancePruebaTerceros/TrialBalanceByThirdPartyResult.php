<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalanceResult;

/**
 * A computed trial balance by third party: the trial balance (its lines,
 * which accounts are at the report's level, and its totals, which leave the
 * third parties out) and, under each account at the report's level, its
 * third parties.
 */
final readonly class TrialBalanceByThirdPartyResult
{
    /**
     * @param  array<array-key, list<TrialBalanceByThirdPartyEntry>>  $thirdParties  by account code
     */
    public function __construct(
        public TrialBalanceResult $balance,
        public array $thirdParties,
    ) {
    }

    /**
     * @return list<TrialBalanceByThirdPartyEntry>
     */
    public function thirdPartiesOf(TrialBalanceLine $line): array
    {
        return $this->thirdParties[$line->accountCode] ?? [];
    }

    /**
     * Every row as the legacy screen listed it and posted it to its PDF and
     * Excel: each account, and right after it its third parties, with the
     * third party's document as the code, zero opening and closing balances,
     * and its debits and credits.
     *
     * @return list<TrialBalanceLine>
     */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->balance->lines as $line) {
            $rows[] = $line;
            foreach ($this->thirdPartiesOf($line) as $entry) {
                $rows[] = new TrialBalanceLine($entry->thirdParty, $entry->thirdPartyName, 0.0, $entry->debits, $entry->credits, 0.0);
            }
        }

        return $rows;
    }

    /**
     * The rows of the CSV the legacy screen wrote: each account, and the same
     * account once more for each of its third parties (it wrote the account's
     * row where it meant the third party's).
     *
     * @return list<TrialBalanceLine>
     */
    public function csvRows(): array
    {
        $rows = [];
        foreach ($this->balance->lines as $line) {
            $rows[] = $line;
            foreach ($this->thirdPartiesOf($line) as $entry) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    /**
     * @return array{lines: list<array{code: string, name: string, opening_balance: float, debits: float, credits: float, closing_balance: float, detail: bool, auxiliary: bool, third_parties: list<array{code: string, name: string, debits: float, credits: float}>}>, totals: array{opening_balance: float, debits: float, credits: float, closing_balance: float}}
     */
    public function toArray(): array
    {
        $balance = $this->balance->toArray();
        foreach ($balance['lines'] as $index => $line) {
            $balance['lines'][$index]['third_parties'] = array_map(
                fn (TrialBalanceByThirdPartyEntry $entry): array => [
                    'code' => $entry->thirdParty,
                    'name' => $entry->thirdPartyName,
                    'debits' => $entry->debits,
                    'credits' => $entry->credits,
                ],
                $this->thirdPartiesOf($this->balance->lines[$index]),
            );
        }

        return $balance;
    }
}
