<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Audit\AuditContext;

/**
 * Who acts on a disbursement: for `tesoegresos.user` (the login), the
 * `teso_auditoria` entry (document and user name) and the `auditoria` one
 * (module, option, user id, the menu option's name). The controller reads
 * them from the session.
 */
final readonly class AuditoriaEgreso
{
    public function __construct(
        public AuditContext $context,
        public string $userDocument,
        public string $userName,
        public string $login,
        public string $optionName,
    ) {
    }
}
