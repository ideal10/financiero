<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A saved goods and services receipt as teso-visualizarIngresosBienesServicios.php
 * and its PDF showed it (see ReceiptRepository::find()).
 */
final readonly class IngresoDetail
{
    /**
     * @param  string  $bankAccount  the accounting account of the bank (`cuentabanco`), empty for cash
     * @param  string  $bankAccountNumber  the account number at the bank (`ncuentaban`)
     * @param  string  $bankAccountLabel  the holder's name, the type and the number, as the PDF printed them
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string}>  $lines  the incomes (D)
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string}>  $withholdings  RL and RN
     * @param  list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string}>  $vat  I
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
    ) {
    }

    /**
     * caja or banco: banco when the receipt has a bank account.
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
            'mode' => $this->mode(),
            'bank_account' => $this->bankAccount,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_account_label' => trim($this->bankAccountLabel),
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
            'lines' => $this->lines,
            'withholdings' => $this->withholdings,
            'vat' => $this->vat,
        ];
    }
}
