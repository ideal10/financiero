<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

/**
 * One voucher line of the Movimientos por Periodo report. startsVoucher marks
 * the first line of each voucher header (`comprobante_cab.id_comp`), where
 * the screen shows the voucher's date, type and number on a row of its own.
 * The voucher type goes with its code and category, which the voucher screen
 * opens it by. storedDebit and storedCredit are the amounts as the database
 * writes them, which the CSV takes.
 */
final readonly class MovimientosPeriodoEntry
{
    public function __construct(
        public bool $startsVoucher,
        public string $date,
        public string $voucherType,
        public string $voucherTypeName,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $account,
        public string $accountName,
        public string $costCenter,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $detail,
        public float $debit,
        public float $credit,
        public string $storedDebit = '',
        public string $storedCredit = '',
    ) {
    }

    /**
     * @return array{starts_voucher: bool, date: string, voucher_type: string, voucher_type_name: string, voucher_category: string, voucher_number: string, account: string, account_name: string, cost_center: string, third_party: string, third_party_name: string, detail: string, debit: float, credit: float}
     */
    public function toArray(): array
    {
        return [
            'starts_voucher' => $this->startsVoucher,
            'date' => $this->date,
            'voucher_type' => $this->voucherType,
            'voucher_type_name' => $this->voucherTypeName,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'cost_center' => $this->costCenter,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'detail' => $this->detail,
            'debit' => $this->debit,
            'credit' => $this->credit,
        ];
    }
}
