<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

/**
 * One line of an account ledger: a voucher line, or a whole voucher when the
 * ledger is summarized, with the running balance before and after it. The
 * voucher type also goes with the code and category its `tipo_comprobante`
 * row has, which the voucher screen opens it by.
 */
final readonly class AuxiliarCuentaEntry
{
    public function __construct(
        public string $date,
        public int $voucherType,
        public string $voucherTypeName,
        public string $voucherNumber,
        public string $account,
        public string $accountName,
        public string $costCenter,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $detail,
        public float $balanceBefore,
        public float $debit,
        public float $credit,
        public float $balanceAfter,
        public string $voucherTypeCode = '',
        public string $voucherCategory = '',
    ) {
    }

    /**
     * The running balances also go as the legacy screen handed them to its
     * exports (AuxiliarCuentaResult::exported()).
     *
     * @return array{date: string, voucher_type: int, voucher_type_name: string, voucher_type_code: string, voucher_category: string, voucher_number: string, account: string, account_name: string, cost_center: string, third_party: string, third_party_name: string, detail: string, balance_before: float, debit: float, credit: float, balance_after: float, exported_balance_before: float, exported_balance_after: float}
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'voucher_type' => $this->voucherType,
            'voucher_type_name' => $this->voucherTypeName,
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'cost_center' => $this->costCenter,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'detail' => $this->detail,
            'balance_before' => $this->balanceBefore,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'balance_after' => $this->balanceAfter,
            'exported_balance_before' => AuxiliarCuentaResult::exported($this->balanceBefore),
            'exported_balance_after' => AuxiliarCuentaResult::exported($this->balanceAfter),
        ];
    }
}
