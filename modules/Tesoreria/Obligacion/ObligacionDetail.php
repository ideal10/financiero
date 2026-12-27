<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Modules\Presupuesto\Rp\LineaRp;

/**
 * Una obligación guardada, como la muestra Ver.
 */
final readonly class ObligacionDetail
{
    public const array STATUSES = ['S' => 'Pendiente de pago', 'A' => 'Pago parcial', 'P' => 'Pagada', 'N' => 'Anulada', 'R' => 'Reversada'];

    /**
     * @param  string  $status  una de STATUSES
     * @param  list<array{line: LineaRp, account_name: string, debit: string, credit: string}>  $lines  line->value es lo obligado
     * @param  list<array{id: string, code: string, name: string, percentage: float, base: float, value: float, on_vat: bool, written: bool}>  $withholdings
     * @param  list<array{order: int, value: float}>  $amortizations
     * @param  string  $vatAccount  la del IVA descontable, o vacía
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     * @param  list<array{name: string, number: int, date: string, value: float|null}>  $documents  lo que se hizo con ella: egreso (con lo que pagó), legalización…
     * @param  float  $balance  lo que falta por girar, ya sin las retenciones
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public int $rp,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $concept,
        public float $total,
        public float $withheld,
        public float $base,
        public float $vat,
        public string $vatAccount,
        public string $medium,
        public bool $isAdvance,
        public bool $isCommission,
        public string $status,
        public string $createdBy,
        public array $lines,
        public array $withholdings,
        public array $amortizations,
        public array $accountingEntries,
        public array $documents = [],
        public float $balance = 0.0,
    ) {
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status];
    }

    /** Lo que recibe el tercero. */
    public function net(): float
    {
        return round($this->total - $this->withheld, 2);
    }

    /**
     * Lo pagado en otra vigencia que también fue base de las retenciones. No se
     * guardaba aparte: es lo que le sobra a la base.
     */
    public function paidBefore(): float
    {
        return max(0.0, round($this->base - ($this->total - $this->vat + array_sum(array_column($this->amortizations, 'value'))), 2));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'rp' => $this->rp,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'concept' => $this->concept,
            'total' => $this->total,
            'withheld' => $this->withheld,
            'net' => $this->net(),
            'balance' => $this->balance,
            'base' => $this->base,
            'vat' => $this->vat,
            'vat_account' => $this->vatAccount,
            'paid_before' => $this->paidBefore(),
            'medium' => $this->medium,
            'is_advance' => $this->isAdvance,
            'is_commission' => $this->isCommission,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'created_by' => $this->createdBy,
            'withholdings' => $this->withholdings,
            'amortizations' => $this->amortizations,
            'documents' => $this->documents,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
