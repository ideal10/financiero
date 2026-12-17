<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;

/**
 * The audit entry of a transfer collection bank change: an edit of the
 * collection, with the collection and the reason as its header and the
 * bank before and after as its table.
 */
final class CambioBancoRecaudoTransferenciaAudit
{
    /** The function its changes are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Cambio banco recaudo transferencia';

    public static function entry(AuditContext $context, BancoRecaudoTransferenciaDetails $current, CambioBancoRecaudoTransferenciaRequest $request): AuditEntry
    {
        return new AuditEntry(
            $context,
            AuditAction::Edit,
            self::FUNCTION_NAME,
            (string) $current->number,
            new AuditDetail(
                [
                    'Recaudo' => (string) $current->number,
                    'Fecha recaudo' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $current->date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $current->date,
                    'Liquidación' => (string) $current->settlement,
                    'Tercero' => trim($current->thirdParty.' - '.$current->thirdPartyName, ' -'),
                    'Causa' => $request->reason,
                ],
                ['Dato', 'Anterior', 'Nuevo'],
                [
                    ['Banco', $current->bankAccount->bank ?? '', $request->account->bank],
                    ['Cuenta contable', (string) $current->voucherAccount(), $request->account->account],
                    ['No. cuenta bancaria', $current->bankAccountNumber, $request->account->number],
                ],
            ),
        );
    }
}
