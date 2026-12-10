<?php

declare(strict_types=1);

namespace App\Audit;

/**
 * One line of the audit log: what was done (action, the function's name as
 * the report lists it, and the document's number), by whom, and its detail.
 */
final readonly class AuditEntry
{
    public function __construct(
        public AuditContext $context,
        public AuditAction $action,
        public string $functionName,
        public string $reference,
        public ?AuditDetail $detail = null,
    ) {
    }
}
