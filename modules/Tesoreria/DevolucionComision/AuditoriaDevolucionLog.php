<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Query;
use mysqli;

/**
 * Writes the two audit entries of a refund action as insertAuditoria() did:
 * `teso_auditoria` under the 'Devolucion Comision' function (accion "Crear"
 * or "Anular", the refund's number as consecutivo), and `auditoria` when the
 * context carries a module, naming the menu option with
 * ucfirst(strtolower()), as HelperVarios::auditoria() did, with the detail of
 * what was done. Runs inside the
 * caller's transaction.
 */
final readonly class AuditoriaDevolucionLog
{
    /** `teso_funciones.nombre` of the commission refund. */
    public const string AUDIT_FUNCTION = 'Devolucion Comision';

    /**
     * @param  string  $function  `teso_funciones.nombre`; la legalización de comisión pone la suya
     */
    public function __construct(private mysqli $connection, private string $function = self::AUDIT_FUNCTION)
    {
    }

    public function record(AuditoriaDevolucion $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        $functionId = (int) (Query::select($this->connection, 'SELECT id FROM teso_funciones WHERE nombre = ? LIMIT 1', [$this->function])[0]['id'] ?? 0);
        Query::execute(
            $this->connection,
            'INSERT INTO teso_auditoria (teso_funciones_id, accion, cedula, usuario, ip, consecutivo) VALUES (?, ?, ?, ?, ?, ?)',
            [(string) $functionId, ucfirst($action->value), $audit->userDocument, mb_substr($audit->userName, 0, 25), $audit->context->ipAddress, (string) $number],
        );

        $context = $audit->context;
        if ($context->moduleId === 0) {
            return;
        }
        Query::execute(
            $this->connection,
            "INSERT INTO auditoria (modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [(string) $context->moduleId, (string) $context->optionId, (string) $context->userId, $action->value, $context->ipAddress, ucfirst(strtolower($audit->optionName)), $context->recordedAt, (string) $number, $detail->toJson()],
        );
    }
}
