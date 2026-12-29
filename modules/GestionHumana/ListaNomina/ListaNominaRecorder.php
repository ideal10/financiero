<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ListaNomina;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Crea, edita, inactiva y reactiva las horas mensuales y los periodos de pago, en
 * una transacción con su auditoría (docs/es/gestion-humana/horas-y-periodos.md).
 */
final readonly class ListaNominaRecorder
{
    public function __construct(private Connection $db, private ListaNomina $lista)
    {
    }

    /**
     * @return int el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(ElementoLista $nuevo, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): int {
            $this->validarUnico(0, $nuevo);
            // La vigencia de los periodos es obligatoria en la tabla y nadie la lee.
            $id = (int) $this->db->table($this->lista->value)->insertGetId($nuevo->toRow() + ['estado' => 'S'] + ($this->lista === ListaNomina::Periodos ? ['vigencia' => ''] : []));
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Código' => (string) $id] + $nuevo->campos()));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(int $id, ElementoLista $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $nuevo, $auditoria): bool {
            $antes = $this->bloquear($id);
            $cambios = array_diff_assoc($nuevo->toRow(), $antes->toRow());
            if ($cambios === []) {
                return false;
            }
            $this->validarUnico($id, $nuevo);

            $this->db->table($this->lista->value)->where($this->lista->clave(), $id)->update($cambios);
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes([$this->lista->funcion() => $id.' - '.$antes->titulo()], $antes->campos(), $nuevo->campos()));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si está en uso
     */
    public function cambiarEstado(int $id, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activo, $auditoria): void {
            $elemento = $this->bloquear($id);
            if ($elemento->activo === $activo) {
                throw new InvalidParametroNomina('Ya está '.($activo ? 'activo.' : 'inactivo.'));
            }
            if (! $activo && ($uso = (new ListaNominaRepository($this->db, $this->lista))->uso($id)) !== '') {
                throw new InvalidParametroNomina("No se puede inactivar: está en uso en {$uso}.");
            }

            $this->db->table($this->lista->value)->where($this->lista->clave(), $id)->update(['estado' => $activo ? 'S' : 'N']);
            $this->auditar($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $id, AuditDetail::changes(
                [$this->lista->funcion() => $id.' - '.$elemento->titulo()],
                ['Estado' => $elemento->activo ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    private function bloquear(int $id): ElementoLista
    {
        $fila = $this->db->table($this->lista->value)->where($this->lista->clave(), $id)->lockForUpdate()->first();

        return $fila === null ? throw new InvalidParametroNomina('El registro no existe.') : ElementoLista::fromRow($this->lista, $fila);
    }

    private function validarUnico(int $id, ElementoLista $elemento): void
    {
        [$columna, $campo] = $this->lista->tieneNombre() ? ['nombre', 'nombre'] : [$this->lista->columna(), 'numero'];
        if ($this->db->table($this->lista->value)->where($columna, $elemento->titulo())->where($this->lista->clave(), '<>', $id)->exists()) {
            throw new InvalidParametroNomina('Ya existe '.$elemento->titulo().'.', $campo);
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, $this->lista->funcion(), (string) $id, $detalle));
    }
}
