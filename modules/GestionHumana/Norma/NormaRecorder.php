<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Carga, edita, inactiva y reactiva las normas de nómina, cada cambio en una
 * transacción con su auditoría (docs/es/gestion-humana/normas.md).
 */
final readonly class NormaRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Normas de nómina';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int el id
     *
     * @throws InvalidCita
     */
    public function crear(Cita $nueva, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nueva, $auditoria): int {
            $this->validarSinRepetir($nueva, 0);
            $id = (int) $this->db->table(NormaRepository::TABLA)->insertGetId($nueva->toRow());
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail($nueva->campos()));

            return $id;
        });
    }

    /**
     * El estado no cambia aquí.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidCita
     */
    public function editar(int $id, Cita $nueva, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $nueva, $auditoria): bool {
            $antes = $this->bloquear($id);

            return $this->guardar($id, $antes, $nueva->conEstado($antes->activa), $auditoria);
        });
    }

    /**
     * @throws InvalidCita
     */
    public function cambiarEstado(int $id, bool $activar, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activar, $auditoria): void {
            $antes = $this->bloquear($id);
            if (! $this->guardar($id, $antes, $antes->conEstado($activar), $auditoria)) {
                throw new InvalidCita($activar ? 'La norma ya está activa.' : 'La norma ya está inactiva.');
            }
        });
    }

    private function bloquear(int $id): Cita
    {
        $fila = $this->db->table(NormaRepository::TABLA)->where('id', $id)->lockForUpdate()->first();

        return ($fila === null ? null : Cita::fromRow($fila)) ?? throw new InvalidCita('La norma no existe.');
    }

    private function guardar(int $id, Cita $antes, Cita $despues, AuditContext $auditoria): bool
    {
        if ($antes->toRow() === $despues->toRow()) {
            return false;
        }
        if ($despues->activa) {
            $this->validarSinRepetir($despues, $id);
        }
        $this->db->table(NormaRepository::TABLA)->where('id', $id)->update($despues->toRow());
        $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes(['Norma cargada' => $antes->norma], $antes->campos(), $despues->campos()));

        return true;
    }

    /** La misma norma y artículo saldrían dos veces en la ventana. */
    private function validarSinRepetir(Cita $cita, int $id): void
    {
        $repetida = $this->db->table(NormaRepository::TABLA)
            ->where('concepto', $cita->concepto->value)->where('estado', 'S')->where('id', '<>', $id)
            ->where('vigencia', $cita->vigencia)->where('norma', $cita->norma)->where('articulo', $cita->articulo)
            ->lockForUpdate()->value('id');
        if ($repetida !== null) {
            throw new InvalidCita("Esta norma ya está cargada para el mismo concepto y vigencia, con el código {$repetida}.", 'norma');
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
