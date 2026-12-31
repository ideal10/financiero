<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * A cash receipt as the Ver screen (teso-recibocajaver.php) showed it: the
 * header read from its settlement, its lines and its budget execution.
 */
final readonly class ReciboCajaDetail
{
    public const string ACTIVE = 'S';

    /** Los que filtra Buscar. */
    public const array STATUSES = [self::ACTIVE => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** Los que ya no cuentan ni se pueden anular, como se dicen en una frase. */
    public const array VOID_STATUSES = ['N' => 'anulado', 'R' => 'reversado'];

    /**
     * @param  string  $status  S, N, R… as stored
     * @param  list<ReciboCajaLine>  $lines
     * @param  list<array{rubro: string, account: string, name: string, source: string, source_name: string, section: string, section_name: string, value: float}>  $budget
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries  the lines of its voucher (type 5)
     * @param  string  $cashBoxName  the cash box (`teso_cajas`) whose account a cash receipt debited, '' when none has it
     * @param  string  $settledThirdParty  "documento - nombre" de la liquidación, si el recibo tiene otro contribuyente
     * @param  string  $paymentKind  PagoRecibo::EXCESS o SHORT si entró más o menos de lo liquidado; su diferencia es la última de $lines
     * @param  list<array{account: string, number: string, label: string, bank: string, value: float}>  $bankAccounts  las cuentas en que entró, si fueron varias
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
        public string $note,
        public string $createdBy,
        public array $lines,
        public array $budget,
        public string $cashBoxName = '',
        public array $accountingEntries = [],
        public string $settledThirdParty = '',
        public string $paymentKind = '',
        public array $bankAccounts = [],
    ) {
    }

    /**
     * Cualquier estado que no sea anulado ni reversado es activo (los
     * recibos viejos en 'P', pagados, también), como en Ver de siempre.
     */
    public static function statusOf(string $status): string
    {
        return isset(self::VOID_STATUSES[$status]) ? $status : self::ACTIVE;
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[self::statusOf($status)];
    }

    /**
     * The sum of the lines.
     */
    public function total(): float
    {
        return array_sum(array_map(fn (ReciboCajaLine $line): float => (float) $line->value, $this->lines));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'type' => $this->type,
            'type_label' => TipoRecibo::labelOf($this->type),
            'is_agreement' => $this->isAgreement,
            'settlement' => $this->settlement,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'mode' => $this->mode,
            'bank_account' => $this->bankAccount,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_account_label' => $this->bankAccountLabel,
            'bank_name' => $this->bankName,
            'bank_accounts' => $this->bankAccounts,
            'payment_kind' => $this->paymentKind,
            'cash_box_name' => $this->cashBoxName,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'settled_third_party' => $this->settledThirdParty,
            'value' => $this->value,
            'installment' => $this->installment,
            'installments' => $this->installments,
            'status' => self::statusOf($this->status),
            'status_label' => self::statusLabel($this->status),
            'note' => $this->note,
            'created_by' => $this->createdBy,
            'lines' => array_map(fn (ReciboCajaLine $line): array => $line->toArray(), $this->lines),
            'total' => $this->total(),
            'budget' => $this->budget,
            'budget_total' => array_sum(array_column($this->budget, 'value')),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => array_sum(array_column($this->accountingEntries, 'debit')),
            'credit_total' => array_sum(array_column($this->accountingEntries, 'credit')),
        ];
    }
}
