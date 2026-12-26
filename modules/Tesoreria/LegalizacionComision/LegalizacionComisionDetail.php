<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

/**
 * Una legalización guardada, como la muestran Ver y el PDF: con su obligación, sus
 * gastos, sus anexos y las líneas de su comprobante (tipo 48).
 */
final readonly class LegalizacionComisionDetail
{
    /** Cualquier otro estado se mostraba "Reversado". */
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  string  $obligationDate  Y-m-d, o vacía si la obligación ya no existe
     * @param  float  $settleable  lo que quedaba por legalizar cuando se guardó
     * @param  float  $net  lo que se pagó con la obligación
     * @param  float  $refunded  las devoluciones activas de la obligación, hoy
     * @param  list<array{third_party: string, third_party_name: string, concept: string, concept_name: string, account: string, value: float}>  $expenses
     * @param  list<array{id: int, name: string, path: string}>  $attachments
     * @param  list<array{account: string, name: string, third_party: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $obligation,
        public string $obligationDate,
        public string $purpose,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $net,
        public float $refunded,
        public float $settleable,
        public float $value,
        public string $detail,
        public string $status,
        public array $expenses,
        public array $attachments,
        public array $accountingEntries,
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
     * Lo que el beneficiario todavía debe devolver; negativo si devolvió de más.
     */
    public function pending(): float
    {
        return $this->isActive() ? round($this->net - $this->refunded - $this->value, 2) : 0.0;
    }

    public function debitTotal(): float
    {
        return round(array_sum(array_column($this->accountingEntries, 'debit')), 2);
    }

    public function creditTotal(): float
    {
        return round(array_sum(array_column($this->accountingEntries, 'credit')), 2);
    }

    /**
     * @return array<string, mixed> todo menos la ruta de los anexos
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'obligation' => $this->obligation,
            'obligation_date' => $this->obligationDate,
            'purpose' => $this->purpose,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'net' => $this->net,
            'refunded' => $this->refunded,
            'settleable' => $this->settleable,
            'value' => $this->value,
            'pending' => $this->pending(),
            'detail' => $this->detail,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'expenses' => $this->expenses,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => $this->debitTotal(),
            'credit_total' => $this->creditTotal(),
        ];
    }
}
