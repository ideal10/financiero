<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * A bank charge or income (`tesogastosbancarios`) with the accounting
 * account its concept carries for one cost center and date: type G is an
 * expense (the bank is credited), any other type an income (the bank is
 * debited).
 */
final readonly class GastoBancario
{
    public const string EXPENSE = 'G';

    /**
     * @param  string  $concept  the accounting concept in force in the note's year (`tesogastosbancarios_det`)
     * @param  string  $account  the concept's account for the cost center and date, '' when it has none
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public string $concept,
        public string $account,
    ) {
    }

    public function isExpense(): bool
    {
        return $this->type === self::EXPENSE;
    }

    /**
     * "G - 01", as the legacy screen wrote it in the voucher lines' detail.
     */
    public function label(): string
    {
        return "{$this->type} - {$this->code}";
    }

    /**
     * @return array{code: string, name: string, type: string, label: string, account: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'type' => $this->type, 'label' => $this->label(), 'account' => $this->account];
    }
}
