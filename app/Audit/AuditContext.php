<?php

declare(strict_types=1);

namespace App\Audit;

/**
 * Who did an audited action, where and when: the menu module and option it
 * was done from, the user (`usuarios.id_usu`), their IP address and the time.
 * The page reads these from the session and the request and passes them in.
 */
final readonly class AuditContext
{
    /**
     * @param  string  $recordedAt  Y-m-d H:i:s
     */
    public function __construct(
        public int $moduleId,
        public int $optionId,
        public int $userId,
        public string $ipAddress,
        public string $recordedAt,
    ) {
    }
}
