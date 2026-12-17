<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * A cash receipt as the Ver screen (teso-recibocajaver.php) showed it: the
 * header read from its settlement, its lines and its budget execution.
 */
final readonly class CashReceiptDetail
{
    /**
     * @param  string  $status  S, N, R…; empty when the screen found no row to read it from
     * @param  list<CashReceiptLine>  $lines
     * @param  list<array{account: string, name: string, source: string, source_name: string, section: string, section_name: string, value: float}>  $budget
     * @param  string  $cashBoxName  the cash box (`teso_cajas`) whose account a cash receipt debited, '' when none has it
     */
    public function __construct(
        public string $number,
        public string $type,
        public bool $isAgreement,
        public string $settlement,
        public string $date,
        public string $fiscalYear,
        public string $mode,
        public string $bankAccount,
        public string $bankAccountNumber,
        public string $bankAccountLabel,
        public string $bankName,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $value,
        public string $installment,
        public string $installments,
        public string $status,
        public bool $statusFound,
        public string $note,
        public string $createdBy,
        public array $lines,
        public array $budget,
        public string $cashBoxName = '',
    ) {
    }

    /**
     * The status as the screen labelled it: annulled (N), reversed (R) or
     * active for anything else, and annulled when no row was found.
     */
    public function statusLabel(): string
    {
        if (! $this->statusFound) {
            return 'ANULADO';
        }

        return match ($this->status) {
            'N' => 'ANULADO',
            'R' => 'REVERSADO',
            default => 'ACTIVO',
        };
    }

    /**
     * The sum of the lines.
     */
    public function total(): float
    {
        return array_sum(array_map(fn (CashReceiptLine $line): float => (float) $line->value, $this->lines));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'type' => $this->type,
            'is_agreement' => $this->isAgreement,
            'settlement' => $this->settlement,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'mode' => $this->mode,
            'bank_account' => $this->bankAccount,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_account_label' => $this->bankAccountLabel,
            'bank_name' => $this->bankName,
            'cash_box_name' => $this->cashBoxName,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'installment' => $this->installment,
            'installments' => $this->installments,
            'status' => $this->statusLabel(),
            'note' => $this->note,
            'created_by' => $this->createdBy,
            'lines' => array_map(fn (CashReceiptLine $line): array => $line->toArray(), $this->lines),
            'total' => $this->total(),
            'budget' => $this->budget,
            'budget_total' => array_sum(array_column($this->budget, 'value')),
        ];
    }
}
