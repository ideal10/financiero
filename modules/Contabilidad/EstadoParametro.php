<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Inactiva y reactiva un parámetro de una tabla con `nombre` y `estado` (S o N),
 * con su auditoría.
 */
final readonly class EstadoParametro
{
    /**
     * @param  string  $tabla  fijo en el código, nunca de la petición; igual $columna
     * @param  string  $columna  la del código
     * @param  string  $funcion  cómo sale en Auditoría
     * @param  string  $uno  qué es: "Centro de costo"
     */
    public function __construct(private Connection $db, private string $tabla, private string $columna, private string $funcion, private string $uno)
    {
    }

    /**
     * @throws InvalidParametro si no existe o ya está así
     */
    public function cambiar(string $codigo, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $activo, $auditoria): void {
            $fila = $this->db->table($this->tabla)->where($this->columna, $codigo)->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidParametro('El registro no existe.');
            }
            $estaba = self::isActivo($fila->estado);
            if ($estaba === $activo) {
                throw new InvalidParametro('El registro ya tiene ese estado.');
            }

            $this->db->table($this->tabla)->where($this->columna, $codigo)->update(['estado' => $activo ? 'S' : 'N']);
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $this->funcion, $codigo, AuditDetail::changes(
                [$this->uno => $codigo.' - '.trim((string) $fila->nombre)],
                ['Estado' => $estaba ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            )));
        });
    }

    /** La base compara sin distinguir mayúsculas, y hay filas con "s". */
    public static function isActivo(mixed $estado): bool
    {
        return strtoupper(trim((string) $estado)) === 'S';
    }
}
