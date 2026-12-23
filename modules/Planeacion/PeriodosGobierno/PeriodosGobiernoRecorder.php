<?php

declare(strict_types=1);

namespace Modules\Planeacion\PeriodosGobierno;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Crea, edita, inactiva y reactiva periodos de gobierno, cada cambio en una
 * transacción con su auditoría (docs/es/planeacion/periodos-gobierno.md).
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - los periodos activos no se cruzan; uno inactivo se edita sin esa revisión;
 * - no se inactiva uno con planes de desarrollo activos.
 *
 * Diferencias deliberadas: los años no cambian cuando ya hay metas o proyectos
 * programados en ellos, y la auditoría dice qué cambió.
 */
final readonly class PeriodosGobiernoRecorder
{
    private const string TABLA = 'para_periodos_gobierno';

    public function __construct(private Connection $db, private PeriodosGobiernoRepository $periodos)
    {
    }

    /**
     * @return int el id del nuevo periodo
     *
     * @throws InvalidPeriodoGobierno
     */
    public function crear(PeriodoGobierno $nuevo, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria, $funcion): int {
            $this->validarSinCruce($nuevo, 0);
            $id = (int) $this->db->table(self::TABLA)->insertGetId($nuevo->toArray());
            $this->auditar($auditoria, AuditAction::Create, $funcion, $id, new AuditDetail($nuevo->campos()));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidPeriodoGobierno
     */
    public function editar(int $id, PeriodoGobierno $nuevo, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($id, $nuevo, $auditoria, $funcion): bool {
            $antes = $this->bloquear($id);
            if ($antes->mismosAnios($nuevo)) {
                return false;
            }
            $motivo = $this->periodos->motivoAniosFijos($id);
            if ($motivo !== '') {
                throw new InvalidPeriodoGobierno($motivo, 'vigencia_inicial');
            }
            $despues = new PeriodoGobierno($nuevo->vigenciaInicial, $nuevo->vigenciaFinal, $antes->activo);
            if ($despues->activo) {
                $this->validarSinCruce($despues, $id);
            }

            $this->guardar($id, $antes, $despues, AuditAction::Edit, $auditoria, $funcion);

            return true;
        });
    }

    /**
     * @throws InvalidPeriodoGobierno
     */
    public function cambiarEstado(int $id, bool $activar, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $activar, $auditoria, $funcion): void {
            $antes = $this->bloquear($id);
            if ($antes->activo === $activar) {
                throw new InvalidPeriodoGobierno($activar ? 'El periodo ya está activo.' : 'El periodo ya está inactivo.');
            }
            $despues = new PeriodoGobierno($antes->vigenciaInicial, $antes->vigenciaFinal, $activar);
            if ($activar) {
                $this->validarSinCruce($despues, $id);
            } elseif ($this->db->table('plan_pdt')->where('periodo_gobierno_id', $id)->where('estado', 'S')->exists()) {
                throw new InvalidPeriodoGobierno('No se puede inactivar el periodo: tiene planes de desarrollo activos.');
            }

            $this->guardar($id, $antes, $despues, AuditAction::Edit, $auditoria, $funcion);
        });
    }

    private function bloquear(int $id): PeriodoGobierno
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidPeriodoGobierno('El periodo de gobierno no existe.');
        }

        return PeriodoGobierno::fromRow($fila);
    }

    private function guardar(int $id, PeriodoGobierno $antes, PeriodoGobierno $despues, AuditAction $accion, AuditContext $auditoria, string $funcion): void
    {
        $this->db->table(self::TABLA)->where('id', $id)->update($despues->toArray());
        $this->auditar($auditoria, $accion, $funcion, $id, AuditDetail::changes(['Periodo de gobierno' => $antes->etiqueta()], $antes->campos(), $despues->campos()));
    }

    private function validarSinCruce(PeriodoGobierno $periodo, int $id): void
    {
        // Bloquea los activos, muy pocos: dos guardados a la vez se esperan aquí.
        $cruce = $this->db->table(self::TABLA)
            ->where('estado', 'S')->where('id', '<>', $id)->lockForUpdate()->get()
            ->map(PeriodoGobierno::fromRow(...))
            ->first(static fn (PeriodoGobierno $otro): bool => $otro->vigenciaInicial <= $periodo->vigenciaFinal && $otro->vigenciaFinal >= $periodo->vigenciaInicial);
        if ($cruce !== null) {
            throw new InvalidPeriodoGobierno("Las vigencias se cruzan con el periodo activo {$cruce->etiqueta()}.", 'vigencia_inicial');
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
