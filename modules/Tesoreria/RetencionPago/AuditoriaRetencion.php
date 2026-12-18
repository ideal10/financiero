<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Audit\AuditContext;

/**
 * Who creates, edits or switches a withholding, for the two audit logs the
 * legacy model wrote through insertAuditoria() (Librerias/core/Helpers.php):
 * `teso_auditoria` (the user's document and login) and `auditoria` (module,
 * option, user id, the menu option's name). The controller reads them from
 * the session.
 */
final readonly class AuditoriaRetencion
{
    public function __construct(
        public AuditContext $context,
        public string $userDocument,
        public string $userName,
        public string $optionName,
    ) {
    }
}
