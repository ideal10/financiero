<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * A disbursement as Ver shows it: its movement 201 row, how it was paid,
 * the reversal (movement 401) when it has one, the order's budget lines and
 * withholdings, the budget withholdings it recorded and its voucher's
 * entries.
 */
final readonly class EgresoDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado', 'P' => 'Pagado'];

    /**
     * @param  array{account: string, name: string, number: string, type: string}  $bank
     * @param  array{date: string, concept: string}|null  $reversal
     * @param  list<array{account: string, name: string, source: string, source_name: string, value: float}>  $lines
     * @param  list<array{code: string, name: string, percentage: float, value: float}>  $withholdings
     * @param  list<array{account: string, name: string, value: float}>  $budgetWithholdings
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $entries
     */
    public function __construct(
        public int $number,
        public string $order,
        public string $date,
        public string $fiscalYear,
        public string $orderFiscalYear,
        public string $rp,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $concept,
        public float $orderValue,
        public float $withholdingsValue,
        public float $paidValue,
        public string $paymentType,
        public string $document,
        public string $mediumId,
        public string $mediumName,
        public array $bank,
        public string $status,
        public string $login,
        public ?array $reversal,
        public array $lines,
        public array $withholdings,
        public array $budgetWithholdings,
        public array $entries,
    ) {
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'Desconocido';
    }

    public function paymentLabel(): string
    {
        return FormaPago::label($this->paymentType, $this->mediumId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'order' => $this->order,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'concept' => $this->concept,
            'order_value' => $this->orderValue,
            'withholdings_value' => $this->withholdingsValue,
            'paid_value' => $this->paidValue,
            'payment_label' => $this->paymentLabel(),
            'payment_type' => $this->paymentType,
            'document' => $this->document,
            'medium' => $this->mediumId === '' ? '' : $this->mediumId.' - '.$this->mediumName,
            'bank' => $this->bank,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'reversal' => $this->reversal,
            'lines' => $this->lines,
            'lines_total' => array_sum(array_column($this->lines, 'value')),
            'withholdings' => $this->withholdings,
            'budget_withholdings' => $this->budgetWithholdings,
            'entries' => $this->entries,
            'debit_total' => array_sum(array_column($this->entries, 'debit')),
            'credit_total' => array_sum(array_column($this->entries, 'credit')),
        ];
    }
}
