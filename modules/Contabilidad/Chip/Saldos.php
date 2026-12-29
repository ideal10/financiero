<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

/**
 * The amounts of a report by account, kept and rolled up as the legacy screens
 * did with their `$pctasb` array: in the order the accounts first appear, with
 * the numeric codes as integer keys.
 */
final class Saldos
{
    /** @var array<array-key, array{account: string, amounts: array<string, int|float>}> */
    private array $rows = [];

    /**
     * @param  list<string>  $columns
     */
    public function __construct(private readonly array $columns)
    {
    }

    /**
     * The empty first element the legacy arrays started with (`$pctasb[] = []`),
     * which shows as a row without account where nothing filters zeros.
     */
    public function seedEmptyRow(): void
    {
        $this->rows[0] ??= $this->empty('');
    }

    /** Lists the account at zero, or puts it back to zero. */
    public function seed(string $account): void
    {
        $this->rows[$account] = $this->empty($account);
    }

    public function add(string $account, string $column, mixed $amount): void
    {
        $this->rows[$account] ??= $this->empty($account);
        $this->rows[$account]['amounts'][$column] += $amount;
    }

    /**
     * For each length, every account there at the start of the pass is added
     * into its code cut to it. The amounts are read as they change, so an
     * account exactly as long as a level is added into itself (the legacy
     * quirk: a voucher account of 1, 2 or 4 digits counts twice there).
     *
     * @param  list<int>  $lengths
     */
    public function rollUp(array $lengths): void
    {
        foreach ($lengths as $length) {
            foreach (array_keys($this->rows) as $key) {
                $account = $this->rows[$key]['account'];
                if (strlen($account) < $length) {
                    continue;
                }
                $parent = substr($account, 0, $length);
                if ($parent === '') {
                    continue;
                }
                $this->rows[$parent] ??= $this->empty($parent);
                foreach ($this->columns as $column) {
                    $this->rows[$parent]['amounts'][$column] += $this->rows[$key]['amounts'][$column];
                }
            }
        }
    }

    /**
     * @return list<array{account: string, amounts: array<string, int|float>}>
     */
    public function rows(): array
    {
        return array_values($this->rows);
    }

    /**
     * @return array{account: string, amounts: array<string, int|float>}
     */
    private function empty(string $account): array
    {
        return ['account' => $account, 'amounts' => array_fill_keys($this->columns, 0)];
    }
}
