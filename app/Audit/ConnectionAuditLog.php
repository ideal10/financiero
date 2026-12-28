<?php

declare(strict_types=1);

namespace App\Audit;

use Illuminate\Database\Connection;

/**
 * AuditLog for the code that writes with the query builder: a mysqli
 * transaction and a PDO one cannot be shared, so each needs its own writer.
 */
final readonly class ConnectionAuditLog
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Nothing is written without a module: the action did not come from a menu option.
     */
    public function record(AuditEntry $entry): void
    {
        $context = $entry->context;
        if ($context->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $context->moduleId,
            'opcion_id' => $context->optionId,
            'usuario_id' => $context->userId,
            'accion' => $entry->action->value,
            'ip' => $context->ipAddress,
            'nombre_funcion' => $entry->functionName,
            'fecha' => $context->recordedAt,
            'consecutivo' => $entry->reference,
            'detalle' => $entry->detail?->toJson() ?? '',
        ]);
    }
}
