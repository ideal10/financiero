<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * What the "Modificar banco ingresos internos" view shows of an internal
 * income receipt (`tesosinreciboscaja`, movement 101): the bank account it
 * was deposited in, whether its voucher posts to it, its income lines and
 * the bank changes it already had.
 */
final readonly class ReciboIngresoInternoDetails
{
    /**
     * @param  string  $collectedBy  `recaudado`: banco or caja
     * @param  string  $account  `cuentabanco`, the accounting account of the bank
     * @param  CuentaBancaria|null  $bankAccount  the registered account posting to it, if any
     * @param  bool  $voucherPostsToAccount  whether its voucher (type 25) has lines on $account
     * @param  list<array{code: string, name: string, value: float}>  $items  the income lines
     * @param  list<CambioBancoReciboRecord>  $changes  oldest first
     */
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $status,
        public string $collectedBy,
        public int $settlement,
        public string $concept,
        public float $value,
        public string $account,
        public ?CuentaBancaria $bankAccount,
        public bool $voucherPostsToAccount,
        public string $thirdParty,
        public string $thirdPartyName,
        public array $items,
        public array $changes,
    ) {
    }

    /**
     * The receipt's number at the bank, as the change log keeps it; the
     * accounting account when the account is not registered.
     */
    public function bankAccountNumber(): string
    {
        return $this->bankAccount->number ?? $this->account;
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
        if ($this->status !== BancoReciboDetails::ACTIVE) {
            return 'Solo se puede cambiar el banco de un recibo activo.';
        }

        if ($this->collectedBy === BancoReciboDetails::COLLECTED_IN_CASH) {
            return 'El recibo se recaudó por caja: no tiene banco que cambiar.';
        }

        if ($this->account === '') {
            return 'El recibo no tiene cuenta bancaria registrada.';
        }

        if (! $this->voucherPostsToAccount) {
            return "El comprobante del recibo no tiene líneas en su cuenta bancaria ({$this->account}): no se sabe qué líneas cambiar.";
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
            'status_label' => BancoReciboDetails::statusLabel($this->status),
            'collected_by' => $this->collectedBy,
            'settlement' => $this->settlement,
            'concept' => $this->concept,
            'value' => $this->value,
            'account' => $this->account,
            'bank_account_number' => $this->bankAccount->number ?? '',
            'bank_name' => $this->bankAccount->bank ?? '',
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'items' => $this->items,
            'items_total' => $this->itemsTotal(),
            'changes' => array_map(fn (CambioBancoReciboRecord $change): array => $change->toArray(), $this->changes),
            'change_blocker' => $this->changeBlocker(),
        ];
    }
}
