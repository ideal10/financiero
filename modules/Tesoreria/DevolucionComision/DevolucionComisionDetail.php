<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

/**
 * A stored commission refund as Ver, the PDF and Buscar show it, with the
 * obligation's purpose and beneficiary, the bank's name and the lines of its
 * voucher (type 49).
 */
final readonly class DevolucionComisionDetail
{
    /** Status => label, as the legacy screens painted them (any other status read "Reversado"). */
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  float  $settled  lo legalizado de la obligación, hoy
     * @param  float  $refunded  lo devuelto de la obligación entre todas sus devoluciones activas, hoy
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $obligation,
        public string $purpose,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $obligationValue,
        public float $value,
        public string $bankAccountNumber,
        public string $bankName,
        public string $detail,
        public string $status,
        public array $accountingEntries = [],
        public float $settled = 0.0,
        public float $refunded = 0.0,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Reversado';
    }

    /**
     * Lo que falta por legalizar o devolver; negativo si se pasaron de lo pagado.
     */
    public function pending(): float
    {
        return round($this->obligationValue - $this->settled - $this->refunded, 2);
    }

    public function debitTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'debit'));
    }

    public function creditTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'credit'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'obligation' => $this->obligation,
            'purpose' => $this->purpose,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'obligation_value' => $this->obligationValue,
            'settled' => $this->settled,
            'refunded' => $this->refunded,
            'pending' => $this->pending(),
            'value' => $this->value,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_name' => $this->bankName,
            'detail' => $this->detail,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => $this->debitTotal(),
            'credit_total' => $this->creditTotal(),
        ];
    }
}
