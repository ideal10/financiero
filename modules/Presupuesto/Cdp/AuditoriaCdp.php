<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;

/**
 * Who saves a CDP, for the two audit logs the legacy screen wrote through
 * insertAuditoria() (Librerias/core/Helpers.php): `auditoria` (module,
 * option, user id, the menu option's name) and `ccpet_auditoria` (the
 * user's document and name). The controller reads them from the session.
 *
 * `auditoria` is written only when the context carries a module, as
 * HelperVarios::auditoria() did.
 */
final readonly class AuditoriaCdp
{
    public function __construct(
        public AuditContext $context,
        public string $userDocument,
        public string $userName,
        public string $optionName,
    ) {
    }
}
