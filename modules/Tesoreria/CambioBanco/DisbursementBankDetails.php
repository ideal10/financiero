<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * What the "Modificar banco egreso" views show of a disbursement or a
 * payroll disbursement: how it is paid now, its payment order (or payroll)
 * and items, and its bank change if it already has one.
 */
final readonly class DisbursementBankDetails
{
    /** The `tesoegresos.estado` of a disbursement that is in force. */
    public const string ACTIVE = 'S';

    /**
     * @param  int  $paymentOrder  the payment order, or the payroll of a payroll disbursement
     * @param  string  $method  `pago` as stored
     * @param  list<array<string, string|float>>  $items  each with a float `value`: the order's budget items
     *                                                    (account, name, source, source_name) or the payroll
     *                                                    lines (type, third_party, third_party_name, account, name, cost_center)
     */
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $status,
        public int $paymentOrder,
        public string $method,
        public string $account,
        public string $reference,
        public string $bankAccountNumber,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $thirdPartyBankAccount,
        public float $orderValue,
        public float $withholdings,
        public array $items,
        public ?BankChangeRecord $change,
    ) {
    }

    public function paymentMethod(): ?PaymentMethod
    {
        return PaymentMethod::tryFrom($this->method);
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * The order value less its withholdings.
     */
    public function payable(): float
    {
        return $this->orderValue - $this->withholdings;
    }

    public function itemsTotal(): float
    {
        return array_sum(array_column($this->items, 'value'));
    }

    /**
     * Why the bank of this disbursement cannot be changed, or null when it
     * can.
     */
    public function changeBlocker(): ?string
    {
        if ($this->change !== null) {
            return 'Ya existe un comprobante de cambio para este egreso.';
        }

        if (! $this->isActive()) {
            return 'Solo se puede cambiar el banco de un egreso activo.';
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
            'payment_order' => $this->paymentOrder,
            'method' => $this->paymentMethod()?->value ?? PaymentMethod::Cheque->value,
            'stored_method' => PaymentMethod::labelOf($this->method),
            'account' => $this->account,
            'reference' => $this->reference,
            'bank_account_number' => $this->bankAccountNumber,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'third_party_bank_account' => $this->thirdPartyBankAccount,
            'order_value' => $this->orderValue,
            'withholdings' => $this->withholdings,
            'payable' => $this->payable(),
            'items' => $this->items,
            'items_total' => $this->itemsTotal(),
            'change' => $this->change?->toArray(),
            'change_blocker' => $this->changeBlocker(),
        ];
    }
}
