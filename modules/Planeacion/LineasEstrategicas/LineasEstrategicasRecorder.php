<?php

declare(strict_types=1);

namespace Modules\Planeacion\LineasEstrategicas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Crea, edita, inactiva y reactiva líneas estratégicas, cada cambio en una
 * transacción con su auditoría (docs/es/planeacion/lineas-estrategicas.md).
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - el nombre no se repite entre las líneas activas del plan de desarrollo;
 * - no se inactiva una que está en planes indicativos activos.
 *
 * Diferencias deliberadas: la línea no pasa a otro plan de desarrollo si ya
 * está en un plan indicativo, una inactiva se puede reactivar y la auditoría
 * dice qué cambió.
 */
final readonly class LineasEstrategicasRecorder
{
    private const string TABLA = 'plan_eje_estrategico';

    public function __construct(private Connection $db, private LineasEstrategicasRepository $lineas)
    {
    }

    /**
     * @return int el id de la nueva línea
     *
     * @throws InvalidLineaEstrategica
     */
    public function crear(LineaEstrategica $nueva, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nueva, $auditoria, $funcion): int {
            $plan = $this->plan($nueva->planId, true);
            $this->validarUnica($nueva, 0);
            $id = (int) $this->db->table(self::TABLA)->insertGetId($nueva->columnas());
            $this->auditar($auditoria, AuditAction::Create, $funcion, $id, new AuditDetail($nueva->campos($plan)));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidLineaEstrategica
     */
    public function editar(int $id, LineaEstrategica $nueva, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($id, $nueva, $auditoria, $funcion): bool {
            $antes = $this->bloquear($id);
            $despues = $nueva->conEstado($antes->activa);
            if ($antes->toArray() === $despues->toArray()) {
                return false;
            }
            $cambiaPlan = $antes->planId !== $despues->planId;
            $motivo = $cambiaPlan ? $this->lineas->motivoPlanFijo($id) : '';
            if ($motivo !== '') {
                throw new InvalidLineaEstrategica($motivo, 'plan');
            }
            $plan = $this->plan($despues->planId, $cambiaPlan);
            $this->validarUnica($despues, $id);

            $planAntes = $cambiaPlan ? $this->plan($antes->planId, false) : $plan;
            $this->db->table(self::TABLA)->where('id', $id)->update($despues->columnas());
            $this->auditar($auditoria, AuditAction::Edit, $funcion, $id, AuditDetail::changes(['Línea estratégica' => $antes->nombre], $antes->campos($planAntes), $despues->campos($plan)));

            return true;
        });
    }

    /**
     * @throws InvalidLineaEstrategica
     */
    public function inactivar(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $linea = $this->bloquear($id);
            if (! $linea->activa) {
                throw new InvalidLineaEstrategica('La línea estratégica ya está inactiva.');
            }
            $enUso = $this->db->table('plan_indicativo_det_lineas as dl')
                ->join('plan_indicativo_cab as c', 'c.id', '=', 'dl.plan_id')
                ->where('dl.linea_id', $id)->where('c.estado', 'S')
                ->distinct()->count('c.id');
            if ($enUso > 0) {
                throw new InvalidLineaEstrategica("No se puede inactivar la línea estratégica: está en {$enUso} plan(es) indicativo(s) activo(s).");
            }
            $this->cambiarEstado($id, $linea, false, AuditAction::Delete, $auditoria, $funcion);
        });
    }

    /**
     * Con las mismas reglas que al crearla.
     *
     * @throws InvalidLineaEstrategica
     */
    public function reactivar(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $linea = $this->bloquear($id);
            if ($linea->activa) {
                throw new InvalidLineaEstrategica('La línea estratégica ya está activa.');
            }
            $this->plan($linea->planId, true);
            $this->validarUnica($linea, $id);
            $this->cambiarEstado($id, $linea, true, AuditAction::Edit, $auditoria, $funcion);
        });
    }

    private function cambiarEstado(int $id, LineaEstrategica $linea, bool $activa, AuditAction $accion, AuditContext $auditoria, string $funcion): void
    {
        $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => $activa ? 'S' : 'N']);
        $this->auditar($auditoria, $accion, $funcion, $id, AuditDetail::changes(
            ['Línea estratégica' => $linea->nombre],
            ['Estado' => $linea->activa ? 'Activa' : 'Inactiva'],
            ['Estado' => $activa ? 'Activa' : 'Inactiva'],
        ));
    }

    private function bloquear(int $id): LineaEstrategica
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidLineaEstrategica('La línea estratégica no existe.');
        }

        return LineaEstrategica::fromRow($fila);
    }

    /**
     * El nombre del plan de desarrollo. Lo bloquea: dos líneas a la vez con el
     * mismo nombre se esperan aquí.
     */
    private function plan(int $id, bool $debeEstarActivo): string
    {
        $fila = $this->db->table('plan_pdt')->where('id', $id)->lockForUpdate()->first(['nombre_pdt', 'estado']);
        if ($fila === null || ($debeEstarActivo && $fila->estado !== 'S')) {
            throw new InvalidLineaEstrategica('El plan de desarrollo no existe o está inactivo.', 'plan');
        }

        return (string) $fila->nombre_pdt;
    }

    private function validarUnica(LineaEstrategica $linea, int $id): void
    {
        if ($this->db->table(self::TABLA)->where('pdt_id', $linea->planId)->where('nombre', $linea->nombre)->where('estado', 'S')->where('id', '<>', $id)->exists()) {
            throw new InvalidLineaEstrategica('El plan de desarrollo ya tiene una línea estratégica activa con ese nombre.', 'nombre');
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $funcion, int $id, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => (string) $id,
            'detalle' => $detalle->toJson(),
        ]);
    }
}
