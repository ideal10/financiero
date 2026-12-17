<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

/**
 * One voucher line of the Auxiliar por Tercero x Cuenta report, with the
 * running balance before and after it. The voucher type goes with its code
 * and category, which the voucher screen opens it by.
 */
final readonly class AuxiliarTerceroCuentaEntry
{
    public function __construct(
        public string $date,
        public string $voucherType,
        public string $voucherTypeName,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $costCenter,
        public string $account,
        public string $accountName,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $detail,
        public float $balanceBefore,
        public float $debit,
        public float $credit,
        public float $balanceAfter,
    ) {
    }

    /**
     * The running balances also go as the legacy screen handed them to its
     * exports (AuxiliarTerceroCuentaResult::exported()).
     *
     * @return array{date: string, voucher_type: string, voucher_type_name: string, voucher_category: string, voucher_number: string, cost_center: string, account: string, account_name: string, third_party: string, third_party_name: string, detail: string, balance_before: float, debit: float, credit: float, balance_after: float, exported_balance_before: float, exported_balance_after: float}
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'voucher_type' => $this->voucherType,
            'voucher_type_name' => $this->voucherTypeName,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
            'cost_center' => $this->costCenter,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'detail' => $this->detail,
            'balance_before' => $this->balanceBefore,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'balance_after' => $this->balanceAfter,
            'exported_balance_before' => AuxiliarTerceroCuentaResult::exported($this->balanceBefore),
            'exported_balance_after' => AuxiliarTerceroCuentaResult::exported($this->balanceAfter),
        ];
    }
}
