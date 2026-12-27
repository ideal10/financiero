<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Query;
use mysqli;

/**
 * Writes the audit entries of a disbursement action as create_auditoria()
 * of teso-girarcheques-ccpet.php did through insertAuditoria():
 * `teso_auditoria` under the 'Egreso' function (accion "Crear", "Reversar",
 * "Anular" or "Editar", the disbursement's number as consecutivo), when the
 * tenant has that function, and `auditoria` when the context carries a
 * module. The legacy annulment logged under function 41 ("Pago Terceros");
 * it now logs under 'Egreso' too. `auditoria` lleva además el detalle de lo que
 * se guardó o cambió. Runs inside the caller's transaction.
 */
final readonly class AuditoriaEgresoLog
{
    /** `teso_funciones.nombre` of the disbursement. */
    public const string AUDIT_FUNCTION = 'Egreso';

    public function __construct(private mysqli $connection)
    {
    }

    public function record(AuditoriaEgreso $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        $functionId = Query::select($this->connection, 'SELECT id FROM teso_funciones WHERE nombre = ? LIMIT 1', [self::AUDIT_FUNCTION])[0]['id'] ?? null;
        if ($functionId !== null) {
            Query::execute(
                $this->connection,
                'INSERT INTO teso_auditoria (teso_funciones_id, accion, cedula, usuario, ip, consecutivo) VALUES (?, ?, ?, ?, ?, ?)',
                [(string) $functionId, ucfirst($action->value), $audit->userDocument, mb_substr($audit->userName, 0, 25), $audit->context->ipAddress, (string) $number],
            );
        }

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
