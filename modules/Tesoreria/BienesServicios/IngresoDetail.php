<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * Un recaudo de bienes y servicios guardado, para Ver y para el PDF (ver
 * IngresoRepository::find()).
 */
final readonly class IngresoDetail
{
    public const string ACTIVE = 'S';

    /** estado => nombre, para el filtro y los rótulos. */
    public const array STATUSES = [self::ACTIVE => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /**
     * @param  string  $bankAccount  la cuenta contable del banco (`cuentabanco`), vacía si fue en caja
     * @param  string  $bankAccountNumber  el número de la cuenta en el banco (`ncuentaban`)
     * @param  string  $bankAccountLabel  el banco, la clase y el número, como los imprime el PDF
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string, type: string}>  $lines  los ingresos (D), con IVA
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string, type: string}>  $withholdings  RL y RN
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string, type: string}>  $vat  I
     * @param  string  $account  la cuenta contable de la caja o del banco
     * @param  string  $accountName  el banco o el nombre de la caja
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries  las líneas del comprobante
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $bankAccount,
        public string $bankAccountNumber,
        public string $bankAccountLabel,
        public string $settlement,
        public string $settlementConcept,
        public string $concept,
        public float $value,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $withheld,
        public float $vatTotal,
        public float $netValue,
        public string $status,
        public array $lines,
        public array $withholdings,
        public array $vat,
        public string $account = '',
        public string $accountName = '',
        public array $accountingEntries = [],
    ) {
    }

    /** El nombre de un estado, o su código si no se conoce. */
    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * caja o banco: banco si tiene cuenta bancaria.
     */
    public function mode(): string
    {
        return $this->bankAccount !== '' ? Ingreso::BANK : Ingreso::CASH;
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
            'form' => $this->mode(),
            'collected_in' => ['key' => $this->account, 'number' => $this->bankAccountNumber, 'name' => $this->accountName, 'account' => $this->account],
            'settlement' => $this->settlement,
            'settlement_concept' => $this->settlementConcept,
            'concept' => $this->concept,
            'value' => $this->value,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'withheld' => $this->withheld,
            'vat_total' => $this->vatTotal,
            'net_value' => $this->netValue,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status),
            'lines' => $this->lines,
            'withholdings' => $this->withholdings,
            'vat' => $this->vat,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
