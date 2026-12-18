<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Writes the two audit entries of a CDP action, as insertAuditoria()
 * (Librerias/core/Helpers.php) did: `ccpet_auditoria` under the 'Cdp'
 * function, and `auditoria` when the context carries a module, naming the
 * menu option with ucfirst(strtolower()), which leaves accented capitals as
 * they are. Runs inside the caller's transaction.
 */
final readonly class AuditoriaCdpLog
{
    /** `ccpet_funciones.nombre` of the CDP. */
    private const string AUDIT_FUNCTION = 'Cdp';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $legacyAction  the `ccpet_auditoria.accion` text ("Crear", "Reversar", "Anular")
     */
    public function record(AuditoriaCdp $audit, AuditAction $action, string $legacyAction, int $number): void
    {
        $functionId = (int) ($this->db->table('ccpet_funciones')->where('nombre', self::AUDIT_FUNCTION)->value('id') ?? 0);
        $this->db->table('ccpet_auditoria')->insert([
            'ccpet_funciones_id' => $functionId, 'nombre' => '', 'accion' => $legacyAction,
            'cedula' => $audit->userDocument, 'usuario' => mb_substr($audit->userName, 0, 25),
            'ip' => $audit->context->ipAddress, 'consecutivo' => (string) $number,
        ]);

        $context = $audit->context;
        if ($context->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $context->moduleId, 'opcion_id' => $context->optionId, 'usuario_id' => $context->userId,
            'accion' => $action->value, 'ip' => $context->ipAddress, 'nombre_funcion' => ucfirst(strtolower($audit->optionName)),
            'fecha' => $context->recordedAt, 'consecutivo' => (string) $number, 'detalle' => '',
        ]);
    }
}
