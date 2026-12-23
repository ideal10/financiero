<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Anula proyectos del banco, en una transacción con su auditoría
 * (docs/es/planeacion/banco-proyectos.md). No se reactivan: se crea otro con
 * el mismo BPIN. Crear y editar siguen en BancoProyectosModel.
 */
final readonly class BancoProyectosRecorder
{
    private const string TABLA = 'plan_banco_proyectos';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws InvalidProyecto si no existe, ya está anulado, está inscrito o lo usa una solicitud
     */
    public function anular(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $proyecto = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
            if ($proyecto === null) {
                throw new InvalidProyecto('El proyecto no existe.');
            }
            if ($proyecto->estado !== 'S') {
                throw new InvalidProyecto('El proyecto ya está anulado.');
            }
            $inscripcion = $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', $id)->where('estado', 'S')->value('id');
            if ($inscripcion !== null) {
                throw new InvalidProyecto("No se puede anular: el proyecto tiene activa la inscripción {$inscripcion}. Anúlela primero.");
            }
            $solicitud = $this->db->table('plan_solicitud_proyectos_det as d')
                ->join('plan_solicitud_proyectos_cab as c', 'c.id', '=', 'd.solicitud_id')
                ->where('d.banco_proyecto_id', $id)->where('c.estado', '<>', 'N')
                ->orderBy('c.id')->value('c.id');
            if ($solicitud !== null) {
                throw new InvalidProyecto("No se puede anular: el proyecto está en la solicitud {$solicitud}. Anúlela primero.");
            }

            $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => 'N']);
            $this->db->table('auditoria')->insert([
                'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
                'accion' => AuditAction::Annul->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
                'consecutivo' => (string) $id,
                'detalle' => AuditDetail::changes(
                    ['BPIN' => (string) $proyecto->bpin, 'Proyecto' => (string) $proyecto->objeto],
                    ['Estado' => 'Activo'],
                    ['Estado' => 'Anulado'],
                )->toJson(),
            ]);
        });
    }

    public function estaAnulado(int $id): bool
    {
        return $this->db->table(self::TABLA)->where('id', $id)->where('estado', 'N')->exists();
    }
}
