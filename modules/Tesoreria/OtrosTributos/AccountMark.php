<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * Which accounts of an income's accounting concept (`conceptoscontables_det`)
 * a process posts with. The concept marks each account as debit (`debito` S)
 * or not (N): the receipts and the transfer collections post the accounts
 * marked S, the unclassified collections and their identification those
 * marked N. Buscar and the parameter screen do not know the process, so any
 * active account will do.
 */
enum AccountMark: string
{
    case DebitYes = 'S';
    case DebitNo = 'N';
    case Any = '';

    /**
     * What the check says when the concept has no such account.
     */
    public function description(): string
    {
        return match ($this) {
            self::DebitYes => 'con Débito = S',
            self::DebitNo => 'con Débito = N',
            self::Any => '',
        };
    }
}
