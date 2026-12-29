<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablePago;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

/**
 * Crea, edita, inactiva y reactiva las variables de pago con sus provisiones, en
 * una transacción con su auditoría (docs/es/gestion-humana/variables-pago.md).
 */
final readonly class VariablePagoRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Variables de pago de nómina';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return string el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(VariablePago $nueva, AuditContext $auditoria): string
    {
        return $this->db->transaction(function () use ($nueva, $auditoria): string {
            $codigo = (new CodigosNomina($this->db, VariablePagoRepository::TABLA))->siguiente();
            $this->validar($codigo, $nueva, null);

            $this->db->table(VariablePagoRepository::TABLA)->insert(['codigo' => $codigo, 'estado' => 'S'] + $nueva->toRow());
            $this->guardarProvisiones($codigo, $nueva);
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Código' => $codigo] + $nueva->campos()));

            return $codigo;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(string $codigo, VariablePago $nueva, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nueva, $auditoria): bool {
            $antes = $this->bloquear($codigo);
            // Solo lo que cambió: un concepto vacío conserva la forma en que estaba guardado.
            $cambios = array_diff_assoc($nueva->toRow(), $antes->toRow());
            if ($cambios === [] && $nueva->provisiones === $antes->provisiones) {
                return false;
            }
            $this->validar($codigo, $nueva, $antes);

            if ($cambios !== []) {
                $this->db->table(VariablePagoRepository::TABLA)->where('codigo', $codigo)->update($cambios);
            }
            if ($nueva->provisiones !== $antes->provisiones) {
                $this->guardarProvisiones($codigo, $nueva);
            }
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes(['Variable de pago' => $codigo.' - '.$antes->nombre], $antes->campos(), $nueva->campos()));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si al inactivarla quedarían parámetros sin variable
     */
    public function cambiarEstado(string $codigo, bool $activa, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $activa, $auditoria): void {
            $variable = $this->bloquear($codigo);
            if ($variable->activa === $activa) {
                throw new InvalidParametroNomina('La variable ya está '.($activa ? 'activa.' : 'inactiva.'));
            }
            if (! $activa && ($usos = (new ParametrosNominaRepository($this->db))->usos('pagos', $codigo)) !== []) {
                throw new InvalidParametroNomina('No se puede inactivar: está en Parámetros de nómina, en '.implode(', ', $usos).'.');
            }

            $this->db->table(VariablePagoRepository::TABLA)->where('codigo', $codigo)->update(['estado' => $activa ? 'S' : 'N']);
            $this->auditar($auditoria, $activa ? AuditAction::Edit : AuditAction::Annul, $codigo, AuditDetail::changes(
                ['Variable de pago' => $codigo.' - '.$variable->nombre],
                ['Estado' => $variable->activa ? 'Activa' : 'Inactiva'],
                ['Estado' => $activa ? 'Activa' : 'Inactiva'],
            ));
        });
    }

    private function bloquear(string $codigo): VariablePago
    {
        $this->db->table(VariablePagoRepository::TABLA)->where('codigo', $codigo)->lockForUpdate()->first();

        return (new VariablePagoRepository($this->db))->encontrar($codigo) ?? throw new InvalidParametroNomina('La variable de pago no existe.');
    }

    /** Los conceptos y las provisiones que ya estaban no se revisan, para que uno antiguo no impida corregir otro dato. */
    private function validar(string $codigo, VariablePago $nueva, ?VariablePago $antes): void
    {
        if ($nueva->nombre !== $antes?->nombre && $this->db->table(VariablePagoRepository::TABLA)->where('nombre', $nueva->nombre)->where('codigo', '<>', $codigo)->exists()) {
            throw new InvalidParametroNomina('Ya existe una variable de pago con ese nombre.', 'nombre');
        }

        $conceptos = new ConceptosContables($this->db);
        foreach (array_diff_assoc($nueva->conceptos, $antes->conceptos ?? []) as $campo => $concepto) {
            if ($concepto !== '' && ! $conceptos->existe($campo, $concepto)) {
                throw new InvalidParametroNomina(ConceptosContables::TIPOS[$campo][2].': el concepto no existe.', $campo);
            }
        }

        foreach (array_diff($nueva->provisiones, $antes->provisiones ?? []) as $provision) {
            if ($provision === $codigo) {
                throw new InvalidParametroNomina('Una variable no se provisiona a sí misma.', 'provisiones');
            }
            if (! $this->db->table(VariablePagoRepository::TABLA)->where('codigo', $provision)->where('estado', 'S')->exists()) {
                throw new InvalidParametroNomina("La variable {$provision} no existe o está inactiva.", 'provisiones');
            }
        }
    }

    private function guardarProvisiones(string $codigo, VariablePago $variable): void
    {
        $this->db->table(VariablePagoRepository::PROVISIONES)->where('codigo1', $codigo)->delete();
        $this->db->table(VariablePagoRepository::PROVISIONES)->insert(array_map(static fn (string $provision): array => ['codigo1' => $codigo, 'codigo2' => $provision, 'estado' => 'S'], $variable->provisiones));
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
