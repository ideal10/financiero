<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

use Modules\Contabilidad\Comprobante\VoucherLine;

/**
 * The lines of a bank transfer's voucher (type 10), as
 * cont-trasladosreflejar.php booked them.
 *
 * Kept from the legacy page, on purpose:
 * - whether the voucher is internal or external is decided by the last
 *   line's type and applies to every line (BankTransfer::isPostedAsInternal);
 * - an internal transfer between cost centers adds the equity account of
 *   each cost center, read from the current database;
 * - an external transfer debits or credits the transfer account, and an
 *   incoming one takes the bank account of the destination bank number in
 *   the current database.
 */
final class BankTransferPosting
{
    public const int VOUCHER_TYPE = 10;

    /**
     * @return list<VoucherLine>
     */
    public static function lines(BankTransfer $transfer): array
    {
        $isInternal = $transfer->isPostedAsInternal();
        $lines = [];
        foreach ($transfer->lines as $line) {
            $detail = "Traslado {$line->transaction} {$line->originThirdPartyName}";
            $destinationDetail = "Traslado {$line->transaction} {$line->destinationThirdPartyName}";
            $value = $line->value;

            if ($isInternal) {
                $lines[] = VoucherLine::of($line->originAccount, $line->originThirdParty, $line->originCostCenter, $detail, 0.0, $value);
                $lines[] = VoucherLine::of($line->destinationAccount, $line->destinationThirdParty, $line->destinationCostCenter, $destinationDetail, $value, 0.0);
                if ($line->originCostCenter != $line->destinationCostCenter) { // loose, as the legacy page compared them
                    $lines[] = VoucherLine::of($line->originEquityAccount, $line->originThirdParty, $line->originCostCenter, $detail, $value, 0.0);
                    $lines[] = VoucherLine::of($line->destinationEquityAccount, $line->destinationThirdParty, $line->destinationCostCenter, $destinationDetail, 0.0, $value);
                }

                continue;
            }

            [$bankDebit, $bankCredit] = $transfer->isLocalOrigin() ? [0.0, $value] : [$value, 0.0];
            $bankAccount = $transfer->direction() === BankTransfer::OUTGOING ? $line->originAccount : $line->localDestinationAccount;
            $lines[] = VoucherLine::of($bankAccount, $line->originThirdParty, $line->originCostCenter, $detail, $bankDebit, $bankCredit);
            $lines[] = VoucherLine::of($transfer->transferAccount, $line->originThirdParty, $line->originCostCenter, $detail, $bankCredit, $bankDebit);
        }

        return $lines;
    }
}
