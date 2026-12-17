<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * What the "Modificar banco recaudo transferencia" view shows of a transfer
 * collection (`tesorecaudotransferencia`, movement 101): the bank account it
 * came into, the account its voucher posted it to, its income lines and the
 * bank changes it already had.
 */
final readonly class BancoRecaudoTransferenciaDetails
{
    /** The `estado` of a collection that is in force. */
    public const string ACTIVE = 'S';

    /**
     * The `mediopago` of a collection with funds (CSF), which comes into a
     * bank account; collections saved before the column existed have none.
     *
     * @var list<string>
     */
    public const array WITH_FUNDS = ['1', ''];

    /**
     * @param  string  $paymentMedium  `mediopago`: 1 with funds (CSF); 2 and on without funds (SSF)
     * @param  string  $bankAccountNumber  `ncuentaban`, the account's number at the bank
     * @param  CuentaBancaria|null  $bankAccount  the registered account with that number, if any
     * @param  list<string>  $voucherBankAccounts  the distinct bank accounts (1110…) of its voucher's lines
     * @param  list<array{code: string, name: string, value: float}>  $items  the income lines
     * @param  list<CambioBancoRecaudoTransferenciaRecord>  $changes  oldest first
     */
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $status,
        public int $settlement,
        public string $paymentMedium,
        public string $concept,
        public float $value,
        public string $bank,
        public string $bankAccountNumber,
        public ?CuentaBancaria $bankAccount,
        public array $voucherBankAccounts,
        public string $thirdParty,
        public string $thirdPartyName,
        public array $items,
        public array $changes,
    ) {
    }

    public static function paymentMediumLabel(string $medium): string
    {
        return in_array($medium, self::WITH_FUNDS, true) ? 'CSF' : 'SSF';
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * The accounting account its voucher posted the bank side to, when
     * there is exactly one.
     */
    public function voucherAccount(): ?string
    {
        return count($this->voucherBankAccounts) === 1 ? $this->voucherBankAccounts[0] : null;
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }

    /**
     * Why the bank of this collection cannot be changed, or null when it can.
     */
    public function changeBlocker(): ?string
    {
        if (! $this->isActive()) {
            return 'Solo se puede cambiar el banco de un recaudo activo.';
        }

        if (! in_array($this->paymentMedium, self::WITH_FUNDS, true)) {
            return 'Este recaudo es sin situación de fondos (SSF): no entró a un banco, así que no tiene banco que cambiar.';
        }

        if ($this->voucherBankAccounts === []) {
            return 'El recaudo no entró a un banco: su comprobante no tiene línea de banco (1110…), así que no hay banco que cambiar.';
        }

        if (count($this->voucherBankAccounts) > 1) {
            return 'El comprobante del recaudo tiene líneas en varias cuentas bancarias ('.implode(', ', $this->voucherBankAccounts).'): no se sabe cuál cambiar.';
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
            'settlement' => $this->settlement,
            'payment_medium' => self::paymentMediumLabel($this->paymentMedium),
            'concept' => $this->concept,
            'value' => $this->value,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_name' => $this->bankAccount->bank ?? '',
            'account' => $this->bankAccount->account ?? $this->voucherAccount() ?? '',
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'items' => $this->items,
            'items_total' => $this->itemsTotal(),
            'changes' => array_map(fn (CambioBancoRecaudoTransferenciaRecord $change): array => $change->toArray(), $this->changes),
            'change_blocker' => $this->changeBlocker(),
        ];
    }
}
