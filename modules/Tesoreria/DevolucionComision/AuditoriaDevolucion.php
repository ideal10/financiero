<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Audit\AuditContext;

/**
 * Who creates or annuls a commission refund, for the two audit logs the
 * legacy controller wrote through insertAuditoria() (Librerias/core/Helpers.php):
 * `teso_auditoria` (the user's document and login) and `auditoria` (module,
 * option, user id, the menu option's name). The controller reads them from
 * the session.
 */
final readonly class AuditoriaDevolucion
{
    public function __construct(
        public AuditContext $context,
        public string $userDocument,
        public string $userName,
        public string $optionName,
    ) {
    }
}
