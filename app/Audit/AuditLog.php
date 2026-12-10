<?php

declare(strict_types=1);

namespace App\Audit;

use App\Query;
use mysqli;

/**
 * Writes the audit log (`auditoria`) that Administración › Reportes ›
 * Auditoría reads, with a prepared statement. It writes on the connection it
 * is given, so a caller inside a transaction logs as part of it.
 */
final class AuditLog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    public function record(AuditEntry $entry): void
    {
        $context = $entry->context;

        Query::execute(
            $this->connection,
            'INSERT INTO auditoria (modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $context->moduleId, $context->optionId, $context->userId, $entry->action->value, $context->ipAddress,
                $entry->functionName, $context->recordedAt, $entry->reference, $entry->detail?->toJson() ?? '',
            ],
        );
    }
}
