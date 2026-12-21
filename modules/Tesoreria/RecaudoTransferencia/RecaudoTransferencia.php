<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * A transfer collection as Ver and the PDF show it: its header, the
 * settlement it collects (concept, contributor, total and income lines), where
 * it was collected, the budget rows it affected and its voucher summed per
 * account.
 *
 * `total` is the settlement's total, which is what the legacy screens showed
 * as the collection's value.
 */
final readonly class RecaudoTransferencia
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'P' => 'Pago', 'R' => 'Reversado'];

    /**
     * @param  string  $paymentMedium  the collection's own `mediopago` (1 prints as a bank collection on the PDF, anything else as SSF)
     * @param  list<array{account: string, name: string, value: string}>  $budget
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $voucher
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $status,
        public Liquidacion $settlement,
        public ?CuentaRecaudo $collectedIn,
        public string $paymentMedium,
        public array $budget,
        public array $voucher,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Whether the PDF prints the bank (a CSF collection) and not "SSF".
     */
    public function isCollectedInBank(): bool
    {
        return $this->paymentMedium === '1';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'settlement' => $this->settlement->toArray(),
            'collected_in' => $this->collectedIn?->toArray(),
            'total' => (float) $this->settlement->total,
            'budget' => array_map(fn (array $row): array => ['account' => $row['account'], 'name' => $row['name'], 'value' => (float) $row['value']], $this->budget),
            'voucher' => $this->voucher,
        ];
    }
}
