<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablesGenerales;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea y edita las variables generales de nómina, en una transacción con su
 * auditoría (docs/es/gestion-humana/variables-generales.md).
 *
 * Se conserva de la pantalla anterior: una fila por vigencia, y la vigencia se
 * puede corregir. Diferencias deliberadas: un tercero nuevo debe existir y
 * estar activo (el que ya estaba no se revisa), y la fila nace activa, porque
 * teso-pagonomina.php solo lee las activas.
 */
final readonly class VariablesGeneralesRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Variables generales de nómina';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int el id
     *
     * @throws InvalidVariablesGenerales
     */
    public function crear(VariablesGenerales $nuevas, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nuevas, $auditoria): int {
            $this->validarVigenciaLibre($nuevas->vigencia);
            $this->validarTerceros($nuevas->terceros);

            // Los dos `anaux…` son de las pantallas anteriores: N, el valor que tomaban al no enviarse.
            $id = (int) $this->db->table(VariablesGeneralesRepository::TABLA)->insertGetId($nuevas->toRow() + ['estado' => 'S', 'anauxalim' => 'N', 'anauxtrans' => 'N']);
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail($nuevas->campos()));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidVariablesGenerales
     */
    public function editar(int $id, VariablesGenerales $nuevas, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $nuevas, $auditoria): bool {
            $fila = $this->db->table(VariablesGeneralesRepository::TABLA)->where('id', $id)->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidVariablesGenerales('Las variables generales no existen.');
            }
            $antes = VariablesGenerales::fromRow($fila);
            if ($antes->toRow() === $nuevas->toRow()) {
                return false;
            }
            if ($nuevas->vigencia !== $antes->vigencia) {
                $this->validarVigenciaLibre($nuevas->vigencia);
            }
            $this->validarTerceros(array_diff_assoc($nuevas->terceros, $antes->terceros));

            $this->db->table(VariablesGeneralesRepository::TABLA)->where('id', $id)->update($nuevas->toRow());
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes(['Variables de' => (string) $antes->vigencia], $antes->campos(), $nuevas->campos()));

            return true;
        });
    }

    private function validarVigenciaLibre(int $vigencia): void
    {
        if ($this->db->table(VariablesGeneralesRepository::TABLA)->where('vigencia', (string) $vigencia)->lockForUpdate()->exists()) {
            throw new InvalidVariablesGenerales("La vigencia {$vigencia} ya existe: ábrala desde Buscar para cambiarla.", 'vigencia');
        }
    }

    /**
     * @param  array<string, string>  $terceros
     */
    private function validarTerceros(array $terceros): void
    {
        foreach ($terceros as $campo => $documento) {
            if (! $this->db->table('terceros')->where('cedulanit', $documento)->where('estado', 'S')->exists()) {
                throw new InvalidVariablesGenerales(VariablesGenerales::TERCEROS[$campo][1].': el tercero no existe o está inactivo.', $campo);
            }
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
