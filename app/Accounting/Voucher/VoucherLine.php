<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

/**
 * One line of an accounting voucher (`comprobante_det`). The names are those
 * the voucher screen shows next to each code, null when the code is not
 * found (only auxiliary accounts have a name). The amounts are decimal
 * text, as stored or as posted, so no digit is lost to PHP's float to
 * string precision.
 */
final readonly class VoucherLine
{
    public function __construct(
        public string $account,
        public string $thirdParty,
        public string $costCenter,
        public string $detail,
        public string $debit,
        public string $credit,
        public ?string $accountName = null,
        public ?string $thirdPartyName = null,
        public ?string $costCenterName = null,
    ) {
    }
}
