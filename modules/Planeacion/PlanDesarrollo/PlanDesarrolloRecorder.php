<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanDesarrollo;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Planeacion\PeriodosGobierno\PeriodoGobierno;

/**
 * Crea, edita, inactiva y reactiva planes de desarrollo, cada cambio en una
 * transacción con su auditoría (docs/es/planeacion/plan-desarrollo.md).
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - hay un solo plan activo por periodo de gobierno;
 * - las fechas están dentro de los años del periodo;
 * - no se inactiva uno con líneas, planes indicativos o proyectos activos.
 *
 * Diferencias deliberadas: el periodo no cambia cuando ya hay planes
 * indicativos o proyectos, un plan inactivo se puede reactivar y la auditoría
 * dice qué cambió.
 */
final readonly class PlanDesarrolloRecorder
{
    private const string TABLA = 'plan_pdt';

    public function __construct(private Connection $db, private PlanDesarrolloRepository $planes)
    {
    }

    /**
     * @return int el id del nuevo plan
     *
     * @throws InvalidPlanDesarrollo
     */
    public function crear(PlanDesarrollo $nuevo, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria, $funcion): int {
            $periodo = $this->periodo($nuevo->periodoId, true);
            $this->validarFechas($nuevo, $periodo);
            $this->validarUnico($nuevo->periodoId, 0);
            $id = (int) $this->db->table(self::TABLA)->insertGetId($nuevo->columnas());
            $this->auditar($auditoria, AuditAction::Create, $funcion, $id, new AuditDetail($nuevo->campos($periodo->etiqueta()), ['Objetivo'], self::lineas($nuevo)));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidPlanDesarrollo
     */
    public function editar(int $id, PlanDesarrollo $nuevo, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($id, $nuevo, $auditoria, $funcion): bool {
            $antes = $this->bloquear($id);
            $despues = $nuevo->conEstado($antes->activo);
            if ($antes->toArray() === $despues->toArray()) {
                return false;
            }
            $cambiaPeriodo = $antes->periodoId !== $despues->periodoId;
            if ($cambiaPeriodo) {
                $motivo = $this->planes->motivoPeriodoFijo($id);
                if ($motivo !== '') {
                    throw new InvalidPlanDesarrollo($motivo, 'periodo');
                }
            }
            $periodo = $this->periodo($despues->periodoId, $cambiaPeriodo);
            $this->validarFechas($despues, $periodo);
            $this->validarUnico($despues->periodoId, $id);

            $periodoAntes = $cambiaPeriodo ? $this->periodo($antes->periodoId, false) : $periodo;
            $this->db->table(self::TABLA)->where('id', $id)->update($despues->columnas());
            $this->auditar($auditoria, AuditAction::Edit, $funcion, $id, AuditDetail::changes(
                ['Plan de desarrollo' => $antes->nombre],
                $antes->campos($periodoAntes->etiqueta()),
                $despues->campos($periodo->etiqueta()),
                ['Objetivo'],
                self::lineas($antes),
                self::lineas($despues),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidPlanDesarrollo
     */
    public function inactivar(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $plan = $this->bloquear($id);
            if (! $plan->activo) {
                throw new InvalidPlanDesarrollo('El plan de desarrollo ya está inactivo.');
            }
            $usos = $this->planes->usosActivos($id);
            if ($usos !== []) {
                throw new InvalidPlanDesarrollo('No se puede inactivar el plan de desarrollo: tiene '.implode(', ', $usos).'.');
            }
            $this->cambiarEstado($id, $plan, false, AuditAction::Delete, $auditoria, $funcion);
        });
    }

    /**
     * Con las mismas reglas que al crearlo.
     *
     * @throws InvalidPlanDesarrollo
     */
    public function reactivar(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $plan = $this->bloquear($id);
            if ($plan->activo) {
                throw new InvalidPlanDesarrollo('El plan de desarrollo ya está activo.');
            }
            $this->validarFechas($plan, $this->periodo($plan->periodoId, true));
            $this->validarUnico($plan->periodoId, $id);
            $this->cambiarEstado($id, $plan, true, AuditAction::Edit, $auditoria, $funcion);
        });
    }

    private function cambiarEstado(int $id, PlanDesarrollo $plan, bool $activo, AuditAction $accion, AuditContext $auditoria, string $funcion): void
    {
        $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => $activo ? 'S' : 'N']);
        $this->auditar($auditoria, $accion, $funcion, $id, AuditDetail::changes(
            ['Plan de desarrollo' => $plan->nombre],
            ['Estado' => $plan->activo ? 'Activo' : 'Inactivo'],
            ['Estado' => $activo ? 'Activo' : 'Inactivo'],
        ));
    }

    private function bloquear(int $id): PlanDesarrollo
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidPlanDesarrollo('El plan de desarrollo no existe.');
        }

        return PlanDesarrollo::fromRow($fila);
    }

    /**
     * Lo bloquea: dos planes a la vez para el mismo periodo se esperan aquí.
     */
    private function periodo(int $id, bool $debeEstarActivo): PeriodoGobierno
    {
        $fila = $this->db->table('para_periodos_gobierno')->where('id', $id)->lockForUpdate()->first();
        if ($fila === null || ($debeEstarActivo && $fila->estado !== 'S')) {
            throw new InvalidPlanDesarrollo('El periodo de gobierno no existe o está inactivo.', 'periodo');
        }

        return PeriodoGobierno::fromRow($fila);
    }

    private function validarFechas(PlanDesarrollo $plan, PeriodoGobierno $periodo): void
    {
        if ((int) substr($plan->fechaInicio, 0, 4) < $periodo->vigenciaInicial) {
            throw new InvalidPlanDesarrollo("La fecha de inicio debe estar dentro del periodo {$periodo->etiqueta()}.", 'fecha_inicio');
        }
        if ((int) substr($plan->fechaFinal, 0, 4) > $periodo->vigenciaFinal) {
            throw new InvalidPlanDesarrollo("La fecha de fin debe estar dentro del periodo {$periodo->etiqueta()}.", 'fecha_final');
        }
    }

    private function validarUnico(int $periodoId, int $id): void
    {
        $otro = $this->db->table(self::TABLA)->where('periodo_gobierno_id', $periodoId)->where('estado', 'S')->where('id', '<>', $id)->value('nombre_pdt');
        if ($otro !== null) {
            throw new InvalidPlanDesarrollo("El periodo ya tiene un plan de desarrollo activo: {$otro}.", 'periodo');
        }
    }

    /**
     * @return list<list<string>>
     */
    private static function lineas(PlanDesarrollo $plan): array
    {
        return array_map(static fn (string $objetivo): array => [$objetivo], $plan->objetivos);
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
