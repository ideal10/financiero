<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a cash receipt bank change: an edit of the receipt,
 * with the receipt and the reason as its header and the bank before and
 * after as its table (the cash account before, for a receipt collected in
 * cash).
 */
final class CambioBancoReciboAudit
{
    /** The function its changes are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Cambio banco recibo de caja';

    /**
     * @param  CuentaBancaria|null  $previous  the account the receipt is in now, when it is still registered
     */
    public static function entry(
        AuditContext $context,
        BancoReciboDetails $current,
        CambioBancoReciboRequest $request,
        ?CuentaBancaria $previous,
    ): AuditEntry {
        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            (string) $current->number,
            new AuditDetail(
                [
                    'Recibo' => (string) $current->number,
                    'Fecha recibo' => self::displayDate($current->date),
                    'Liquidación' => (string) $current->settlement,
                    'Tipo' => TipoRecibo::labelOf($current->type),
                    'Tercero' => trim($current->thirdParty.' - '.$current->thirdPartyName, ' -'),
                    'Causa' => $request->reason,
                ],
                ['Dato', 'Anterior', 'Nuevo'],
                [
                    ['Recaudado', $current->isCollectedInCash() ? 'Caja' : 'Banco', 'Banco'],
                    ['Banco', $current->isCollectedInCash() ? '' : ($previous->bank ?? ''), $request->account->bank],
                    ['Cuenta contable', $current->voucherAccount(), $request->account->account],
                    ['No. cuenta bancaria', $current->bankAccountNumber, $request->account->number],
                ],
            ),
        );
    }

    /**
     * Y-m-d → d/m/Y, as the audit report prints its own dates.
     */
    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
