<?php

declare(strict_types=1);

namespace App\Audit;

/**
 * The actions the audit log accepts (the `auditoria.accion` enum). A value
 * outside it would be stored empty.
 */
enum AuditAction: string
{
    case Create = 'crear';
    case Edit = 'editar';
    case Annul = 'anular';
    case Delete = 'eliminar';
    case Reverse = 'reversar';
    case Reflect = 'reflejar';
    case Export = 'exportar';
    case Close = 'cerrar';
    case Reopen = 'reabrir';
}
