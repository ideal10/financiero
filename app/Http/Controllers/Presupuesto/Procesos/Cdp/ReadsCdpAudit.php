<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Audit\AuditContext;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\Cdp\AuditoriaCdp;

/**
 * Reads from the session who is acting on a CDP, from where and when, for
 * both audit logs (see Modules\Presupuesto\Cdp\AuditoriaCdpLog). The module,
 * option and name come from the CDP menu option, or from the
 * option given to auditFor().
 */
trait ReadsCdpAudit
{
    private function audit(): AuditoriaCdp
    {
        return $this->auditFor('presupuesto/procesos/cdp/menu');
    }

    /**
     * The audit of an action taken from another menu option (the RP's).
     */
    private function auditFor(string $menuOption): AuditoriaCdp
    {
        $option = $_SESSION['opciones_permisos'][$menuOption] ?? [];

        return new AuditoriaCdp(
            new AuditContext(
                (int) ($option['modulo'] ?? 0),
                (int) ($option['id_opcion'] ?? 0),
                (int) ($_SESSION['id'] ?? 0),
                (string) getRealIP(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
            ),
            (string) ($_SESSION['cedulausu'] ?? ''),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }
}
