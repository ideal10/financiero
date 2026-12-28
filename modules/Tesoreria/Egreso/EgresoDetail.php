<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * Un egreso como lo muestra Ver: su fila del movimiento 201, cómo se pagó, su
 * reversión (401) si la tiene, lo que pagó de cada rubro y retuvo, la afectación
 * presupuestal de las retenciones, el comprobante y cómo queda la obligación.
 */
final readonly class EgresoDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /**
     * @param  float  $grossValue  lo que paga, sin descontar las retenciones
     * @param  float  $withheldValue  lo que retiene
     * @param  float  $paidValue  lo que sale del banco
     * @param  array{account: string, name: string, number: string, type: string}  $bank
     * @param  array{date: string, concept: string}|null  $reversal
     * @param  list<array{code: string, project: string, account: string, name: string, source: string, source_name: string, value: float, withheld: float, net: float}>  $lines  los rubros que paga
     * @param  list<array{code: string, name: string, percentage: float, value: float}>  $withholdings
     * @param  list<array{code: string, name: string, source: string, source_name: string, value: float}>  $budgetWithholdings
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $entries
     * @param  float  $orderValue  lo que vale la obligación
     * @param  float  $orderBalance  lo que le falta por pagar hoy, sin descontar retenciones
     * @param  list<array{number: int, date: string, gross: float, net: float}>  $orderPayments  los egresos vigentes de la obligación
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
        public float $grossValue,
        public float $withheldValue,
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
        public float $orderValue = 0.0,
        public float $orderBalance = 0.0,
        public array $orderPayments = [],
        public string $orderDate = '',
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

    /** Si pagó solo una parte de la obligación. */
    public function isPartial(): bool
    {
        return round($this->orderValue - $this->grossValue, 2) > 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'order' => $this->order,
            'order_value' => $this->orderValue,
            'order_balance' => $this->orderBalance,
            'order_payments' => $this->orderPayments,
            'order_date' => $this->orderDate,
            'is_partial' => $this->isPartial(),
            'rp' => $this->rp,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'concept' => $this->concept,
            'gross' => $this->grossValue,
            'withheld' => $this->withheldValue,
            'value' => $this->paidValue,
            'payment_label' => $this->paymentLabel(),
            'payment_type' => $this->paymentType,
            'document' => $this->document,
            'medium' => $this->mediumId === '' ? '' : $this->mediumId.' - '.$this->mediumName,
            'bank' => $this->bank,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'reversal' => $this->reversal,
            'lines' => $this->lines,
            'withholdings' => $this->withholdings,
            'budget_withholdings' => $this->budgetWithholdings,
            'entries' => $this->entries,
        ];
    }
}
