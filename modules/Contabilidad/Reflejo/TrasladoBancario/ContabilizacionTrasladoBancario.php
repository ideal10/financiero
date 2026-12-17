<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The lines of a bank transfer's voucher (type 10), as
 * cont-trasladosreflejar.php booked them.
 *
 * Kept from the legacy page, on purpose:
 * - whether the voucher is internal or external is decided by the last
 *   line's type and applies to every line (TrasladoBancario::isPostedAsInternal);
 * - an internal transfer between cost centers adds the equity account of
 *   each cost center, read from the current database;
 * - an external transfer debits or credits the transfer account, and an
 *   incoming one takes the bank account of the destination bank number in
 *   the current database.
 */
final class ContabilizacionTrasladoBancario
{
    public const int VOUCHER_TYPE = 10;

    /**
     * @return list<ComprobanteLine>
     */
    public static function lines(TrasladoBancario $transfer): array
    {
        $isInternal = $transfer->isPostedAsInternal();
        $lines = [];
        foreach ($transfer->lines as $line) {
            $detail = "Traslado {$line->transaction} {$line->originThirdPartyName}";
            $destinationDetail = "Traslado {$line->transaction} {$line->destinationThirdPartyName}";
            $value = $line->value;

            if ($isInternal) {
                $lines[] = ComprobanteLine::of($line->originAccount, $line->originThirdParty, $line->originCostCenter, $detail, 0.0, $value);
                $lines[] = ComprobanteLine::of($line->destinationAccount, $line->destinationThirdParty, $line->destinationCostCenter, $destinationDetail, $value, 0.0);
                if ($line->originCostCenter != $line->destinationCostCenter) { // loose, as the legacy page compared them
                    $lines[] = ComprobanteLine::of($line->originEquityAccount, $line->originThirdParty, $line->originCostCenter, $detail, $value, 0.0);
                    $lines[] = ComprobanteLine::of($line->destinationEquityAccount, $line->destinationThirdParty, $line->destinationCostCenter, $destinationDetail, 0.0, $value);
                }

                continue;
            }

            [$bankDebit, $bankCredit] = $transfer->isLocalOrigin() ? [0.0, $value] : [$value, 0.0];
            $bankAccount = $transfer->direction() === TrasladoBancario::OUTGOING ? $line->originAccount : $line->localDestinationAccount;
            $lines[] = ComprobanteLine::of($bankAccount, $line->originThirdParty, $line->originCostCenter, $detail, $bankDebit, $bankCredit);
            $lines[] = ComprobanteLine::of($transfer->transferAccount, $line->originThirdParty, $line->originCostCenter, $detail, $bankCredit, $bankDebit);
        }

        return $lines;
    }
}
