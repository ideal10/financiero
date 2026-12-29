<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PeriodoPago;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Crea, edita, inactiva y reactiva los periodos de pago, en una transacción con su
 * auditoría (docs/es/gestion-humana/periodos.md).
 */
final readonly class PeriodoPagoRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Periodos de pago';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(PeriodoPago $nuevo, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): int {
            $this->validarUnico(0, $nuevo);
            // La vigencia es obligatoria en la tabla y nadie la lee.
            $id = (int) $this->db->table(PeriodoPagoRepository::TABLA)->insertGetId($nuevo->toRow() + ['estado' => 'S', 'vigencia' => '']);
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Código' => (string) $id] + $nuevo->campos()));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(int $id, PeriodoPago $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $nuevo, $auditoria): bool {
            $antes = $this->bloquear($id);
            $cambios = array_diff_assoc($nuevo->toRow(), $antes->toRow());
            if ($cambios === []) {
                return false;
            }
            $this->validarUnico($id, $nuevo);

            $this->db->table(PeriodoPagoRepository::TABLA)->where('id_periodo', $id)->update($cambios);
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes([self::FUNCION => $id.' - '.$antes->nombre], $antes->campos(), $nuevo->campos()));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si está en uso
     */
    public function cambiarEstado(int $id, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activo, $auditoria): void {
            $periodo = $this->bloquear($id);
            if ($periodo->activo === $activo) {
                throw new InvalidParametroNomina('Ya está '.($activo ? 'activo.' : 'inactivo.'));
            }
            if (! $activo && ($uso = (new PeriodoPagoRepository($this->db))->uso($id)) !== '') {
                throw new InvalidParametroNomina("No se puede inactivar: está en uso en {$uso}.");
            }

            $this->db->table(PeriodoPagoRepository::TABLA)->where('id_periodo', $id)->update(['estado' => $activo ? 'S' : 'N']);
            $this->auditar($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $id, AuditDetail::changes(
                [self::FUNCION => $id.' - '.$periodo->nombre],
                ['Estado' => $periodo->activo ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    private function bloquear(int $id): PeriodoPago
    {
        $fila = $this->db->table(PeriodoPagoRepository::TABLA)->where('id_periodo', $id)->lockForUpdate()->first();

        return $fila === null ? throw new InvalidParametroNomina('El periodo no existe.') : PeriodoPago::fromRow($fila);
    }

    private function validarUnico(int $id, PeriodoPago $periodo): void
    {
        if ($this->db->table(PeriodoPagoRepository::TABLA)->where('nombre', $periodo->nombre)->where('id_periodo', '<>', $id)->exists()) {
            throw new InvalidParametroNomina("Ya existe {$periodo->nombre}.", 'nombre');
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
