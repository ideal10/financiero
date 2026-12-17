<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

/**
 * One line of the Libro diario: a voucher line, a whole voucher when
 * summarized, or an account's month when summarized by account (with no
 * voucher). startsGroup marks the first line under a new band ($group: the
 * date, the voucher type or the account), and debitsBefore and
 * creditsBefore are the totals of the lines above it, which the screen
 * shows between the dates. The voucher type goes with its category, which
 * the voucher screen opens it by. storedDebit and storedCredit are the
 * amounts as the database writes them, which the CSV takes.
 */
final readonly class GeneralJournalEntry
{
    public function __construct(
        public bool $startsGroup,
        public string $group,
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
        public float $debitsBefore = 0.0,
        public float $creditsBefore = 0.0,
        public string $storedDebit = '',
        public string $storedCredit = '',
    ) {
    }

    /**
     * @return array<string, bool|float|string>
     */
    public function toArray(): array
    {
        return [
            'starts_group' => $this->startsGroup,
            'group' => $this->group,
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
            'debits_before' => $this->debitsBefore,
            'credits_before' => $this->creditsBefore,
        ];
    }
}
