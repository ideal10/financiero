<?php

declare(strict_types=1);

namespace Modules\GestionHumana\NivelSalarial;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Crea, edita, inactiva y reactiva los niveles salariales con su salario por año, en
 * una transacción con su auditoría (docs/es/gestion-humana/nivel-salarial.md).
 */
final readonly class NivelSalarialRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Nivel salarial';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(NivelSalarial $nuevo, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): int {
            $this->validarNombre(0, $nuevo);
            $id = (int) $this->db->table(NivelSalarialRepository::TABLA)->insertGetId(['estado' => 'S'] + $this->fila($nuevo));
            $this->guardarValores($id, $nuevo);
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Código' => (string) $id] + $nuevo->campos(array_keys($nuevo->valores))));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(int $id, NivelSalarial $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $nuevo, $auditoria): bool {
            $antes = $this->bloquear($id);
            if ($nuevo->nombre === $antes->nombre && $nuevo->valores === $antes->valores) {
                return false;
            }
            if ($nuevo->nombre !== $antes->nombre) {
                $this->validarNombre($id, $nuevo);
            }

            $this->db->table(NivelSalarialRepository::TABLA)->where('id_nivel', $id)->update($this->fila($nuevo));
            $this->guardarValores($id, $nuevo);
            $vigencias = array_keys($antes->valores + $nuevo->valores);
            sort($vigencias);
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes(['Nivel' => $id.' - '.$antes->nombre], $antes->campos($vigencias), $nuevo->campos($vigencias)));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si al inactivarlo quedarían cargos sin salario
     */
    public function cambiarEstado(int $id, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activo, $auditoria): void {
            $nivel = $this->bloquear($id);
            if ($nivel->activo === $activo) {
                throw new InvalidParametroNomina('El nivel ya está '.($activo ? 'activo.' : 'inactivo.'));
            }
            if (! $activo && ($cargos = (new NivelSalarialRepository($this->db))->cargos($id)) !== []) {
                throw new InvalidParametroNomina('No se puede inactivar: lo tienen estos cargos activos: '.implode(', ', array_unique($cargos)).'.');
            }

            $this->db->table(NivelSalarialRepository::TABLA)->where('id_nivel', $id)->update(['estado' => $activo ? 'S' : 'N']);
            $this->auditar($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $id, AuditDetail::changes(
                ['Nivel' => $id.' - '.$nivel->nombre],
                ['Estado' => $nivel->activo ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    private function bloquear(int $id): NivelSalarial
    {
        $this->db->table(NivelSalarialRepository::TABLA)->where('id_nivel', $id)->lockForUpdate()->first();

        return (new NivelSalarialRepository($this->db))->encontrar($id) ?? throw new InvalidParametroNomina('El nivel salarial no existe.');
    }

    private function validarNombre(int $id, NivelSalarial $nivel): void
    {
        if ($this->db->table(NivelSalarialRepository::TABLA)->where('nombre', $nivel->nombre)->where('id_nivel', '<>', $id)->exists()) {
            throw new InvalidParametroNomina('Ya existe un nivel con ese nombre.', 'nombre');
        }
    }

    /**
     * `humnivelsalarial.valor` es la columna anterior a los años; se deja con el del
     * último porque es obligatoria y todavía la leen páginas `hum-*.php` sin enlace.
     *
     * @return array{nombre: string, valor: float}
     */
    private function fila(NivelSalarial $nivel): array
    {
        return ['nombre' => $nivel->nombre, 'valor' => $nivel->valores[array_key_last($nivel->valores)]];
    }

    private function guardarValores(int $id, NivelSalarial $nivel): void
    {
        $this->db->table(NivelSalarialRepository::VALORES)->where('nivel_id', $id)->delete();
        foreach ($nivel->valores as $vigencia => $valor) {
            $this->db->table(NivelSalarialRepository::VALORES)->insert(['nivel_id' => $id, 'vigencia' => $vigencia, 'valor' => $valor]);
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
