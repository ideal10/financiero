<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un pago guardado, para Ver, Reflejar y el PDF (ver PagoTercerosRepository::find()).
 */
final readonly class PagoTercerosDetail
{
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /** Lo más que mueve un ajuste a miles, con los centavos de los pagos viejos. */
    private const float MAX_ROUNDING = 501.0;

    /**
     * @param  string  $paymentType  una de FormaPago; vacía en los que no guardaron el número
     * @param  string  $account  la cuenta contable de la que salió el dinero
     * @param  string  $accountNumber  la cuenta en el banco; vacía si ya no existe o no fue por banco
     * @param  string  $payer  el banco o la caja
     * @param  string  $document  el cheque o la transferencia
     * @param  float  $value  lo que se pagó, con el ajuste a miles
     * @param  list<PagoLinea>  $lines
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $status,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public PeriodoPagado $period,
        public string $paymentType,
        public string $account,
        public string $accountNumber,
        public string $payer,
        public string $document,
        public bool $rounds,
        public float $value,
        public array $lines,
        public array $accountingEntries = [],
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

    public function paymentLabel(): string
    {
        return FormaPago::LABELS[$this->paymentType] ?? 'Banco, sin número';
    }

    public function linesTotal(): float
    {
        return round(array_sum(array_map(static fn (PagoLinea $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * Lo que se pagó de más (o de menos, negativo) por el ajuste a miles.
     */
    public function difference(): float
    {
        return round($this->value - $this->linesTotal(), 2);
    }

    /**
     * Si el detalle explica lo pagado. En algunos de 2022 no: la pantalla de
     * entonces perdía líneas.
     */
    public function isComplete(): bool
    {
        return $this->lines !== [] && abs($this->difference()) < ($this->rounds ? self::MAX_ROUNDING : 0.01);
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
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'from' => $this->period->from,
            'to' => $this->period->to,
            'payment_type' => $this->paymentType,
            'payment_label' => $this->paymentLabel(),
            'account' => $this->account,
            'account_number' => $this->accountNumber,
            'payer' => $this->payer,
            'document' => $this->document,
            'rounds' => $this->rounds,
            'value' => $this->value,
            'lines_total' => $this->linesTotal(),
            'difference' => $this->difference(),
            'is_complete' => $this->isComplete(),
            'concepts' => PagoLinea::byConcept($this->lines),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
