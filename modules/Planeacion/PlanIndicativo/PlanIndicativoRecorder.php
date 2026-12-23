<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanIndicativo;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\JoinClause;

/**
 * Inactiva planes indicativos, en una transacción con su auditoría
 * (docs/es/planeacion/plan-indicativo.md). Crear, editar y reactivar siguen en
 * PlanIndicativoModel.
 */
final readonly class PlanIndicativoRecorder
{
    private const string TABLA = 'plan_indicativo_cab';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws InvalidPlanIndicativo si no existe, ya está inactivo o hay proyectos que usan sus metas
     */
    public function inactivar(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $plan = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
            if ($plan === null) {
                throw new InvalidPlanIndicativo('El plan indicativo no existe.');
            }
            if ($plan->estado !== 'S') {
                throw new InvalidPlanIndicativo('El plan indicativo ya está inactivo.');
            }
            $motivo = $this->motivoEnUso($id);
            if ($motivo !== '') {
                throw new InvalidPlanIndicativo($motivo);
            }

            $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => 'N']);
            $this->db->table('auditoria')->insert([
                'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
                'accion' => AuditAction::Annul->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
                'consecutivo' => (string) $id,
                'detalle' => AuditDetail::changes(
                    ['Sector' => (string) $plan->sector, 'Programa' => (string) $plan->programa],
                    ['Estado' => 'Activo'],
                    ['Estado' => 'Inactivo'],
                )->toJson(),
            ]);
        });
    }

    /**
     * Por qué no se puede inactivar: los proyectos activos con recursos en sus
     * metas dejarían de mostrarlas y las perderían al guardarse.
     *
     * @return string "" si el plan ya está inactivo o nadie lo usa
     */
    public function motivoEnUso(int $id): string
    {
        $proyectos = $this->db->table(self::TABLA.' as c')
            ->join('plan_indicativo_det_metas as m', 'm.plan_id', '=', 'c.id')
            ->join('plan_banco_proyectos_det as d', static function (JoinClause $join): void {
                $join->on('d.indicador', '=', 'm.indicador')->on('d.meta', '=', 'm.codigo');
            })
            ->join('plan_banco_proyectos as b', static function (JoinClause $join): void {
                $join->on('b.id', '=', 'd.banco_proyecto_id')->on('b.pdt_id', '=', 'c.pdt_id');
            })
            ->where('c.id', $id)->where('c.estado', 'S')->where('b.estado', 'S')
            ->distinct()->orderBy('b.id')->pluck('b.id')->all();

        return $proyectos === [] ? '' : 'No se puede inactivar el plan indicativo: sus metas tienen recursos en el banco de proyectos (código '.implode(', ', $proyectos).').';
    }
}
