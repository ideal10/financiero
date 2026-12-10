<?php

declare(strict_types=1);

namespace App\Treasury\BankChange;

/**
 * What the "Modificar banco recibo de caja" view shows of a cash receipt:
 * the bank account it was deposited in, its settlement, third party and
 * income lines, and the bank changes it already had.
 */
final readonly class ReceiptBankDetails
{
    /** The `tesoreciboscaja.estado` of a receipt that is in force. */
    public const string ACTIVE = 'S';

    /** The `tesoreciboscaja.recaudado` of a receipt deposited in a bank. */
    public const string COLLECTED_BY_BANK = 'banco';

    /**
     * @param  string  $collectedBy  `recaudado`: banco or caja
     * @param  string  $account  the accounting account of its bank (`cuentabanco`)
     * @param  string  $bankAccountNumber  that account's number at the bank, or '' when it is no longer registered
     * @param  list<array{code: string, name: string, value: float}>  $items  the income lines
     * @param  list<ReceiptBankChangeRecord>  $changes  oldest first
     */
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $status,
        public string $collectedBy,
        public int $settlement,
        public string $type,
        public string $concept,
        public float $value,
        public string $account,
        public string $bankAccountNumber,
        public string $thirdParty,
        public string $thirdPartyName,
        public array $items,
        public array $changes,
    ) {
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::ACTIVE => 'Activo',
            'R' => 'Reversado',
            default => 'Anulado',
        };
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }

    /**
     * Why the bank of this receipt cannot be changed, or null when it can.
     */
    public function changeBlocker(): ?string
    {
        if (! $this->isActive()) {
            return 'Solo se puede cambiar el banco de un recibo activo.';
        }

        if ($this->collectedBy !== self::COLLECTED_BY_BANK) {
            return 'Este recibo se recaudó por caja: solo se cambia el banco de los recibos recaudados por banco.';
        }

        if ($this->account === '') {
            return 'El recibo no tiene cuenta bancaria registrada.';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'fiscal_year' => $this->fiscalYear,
            'date' => $this->date,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status),
            'collected_by' => $this->collectedBy,
            'settlement' => $this->settlement,
            'type' => ReceiptType::labelOf($this->type),
            'concept' => $this->concept,
            'value' => $this->value,
            'account' => $this->account,
            'bank_account_number' => $this->bankAccountNumber,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'items' => $this->items,
            'items_total' => $this->itemsTotal(),
            'changes' => array_map(fn (ReceiptBankChangeRecord $change): array => $change->toArray(), $this->changes),
            'change_blocker' => $this->changeBlocker(),
        ];
    }
}
