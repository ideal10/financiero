<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CentroCosto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\CuentasParametro;
use Modules\Contabilidad\EstadoParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Crea, edita, inactiva y reactiva los centros de costo, con su auditoría
 * (docs/es/contabilidad/parametros-centro-costo.md).
 */
final readonly class CentroCostoRecorder
{
    /** Cuenta de clase 3, patrimonio. */
    private const string CLASE_PATRIMONIO = '3';

    private const string FUNCION = 'Centros de costo';

    private const string UNO = 'Centro de costo';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws InvalidParametro
     */
    public function crear(string $codigo, CentroCosto $nuevo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): void {
            // Un "5" antiguo es el mismo centro que el 05.
            if ($this->db->table('centrocosto')->whereRaw('CAST(id_cc AS UNSIGNED) = ?', [(int) $codigo])->lockForUpdate()->exists()) {
                throw new InvalidParametro("Ya existe el centro de costo {$codigo}.", 'codigo');
            }
            $this->validarCuenta($nuevo, null);

            $this->db->table('centrocosto')->insert(['id_cc' => $codigo, 'estado' => 'S', ...$this->columnas($nuevo)]);
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Código' => $codigo, ...$nuevo->datos()]));
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function editar(string $codigo, CentroCosto $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): bool {
            $fila = $this->db->table('centrocosto')->where('id_cc', $codigo)->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidParametro('El centro de costo no existe.');
            }
            $antes = CentroCosto::fromRow($fila);
            if ($nuevo->datos() === $antes->datos()) {
                return false;
            }
            $this->validarCuenta($nuevo, $antes);

            $this->db->table('centrocosto')->where('id_cc', $codigo)->update($this->columnas($nuevo));
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes([self::UNO => $codigo.' - '.$antes->nombre], $antes->datos(), $nuevo->datos()));

            return true;
        });
    }

    /**
     * @throws InvalidParametro si no existe o ya está así
     */
    public function cambiarEstado(string $codigo, bool $activo, AuditContext $auditoria): void
    {
        (new EstadoParametro($this->db, 'centrocosto', 'id_cc', self::FUNCION, self::UNO))->cambiar($codigo, $activo, $auditoria);
    }

    /** La que ya tenía no se revisa, para que una antigua no impida corregir el nombre. */
    private function validarCuenta(CentroCosto $nuevo, ?CentroCosto $antes): void
    {
        if ($nuevo->cuentaPatrimonio !== '' && $nuevo->cuentaPatrimonio !== $antes?->cuentaPatrimonio) {
            (new CuentasParametro($this->db))->exigir($nuevo->cuentaPatrimonio, 'cuenta', clase: self::CLASE_PATRIMONIO);
        }
    }

    /**
     * @return array{nombre: string, entidad: string, cuenta_patrimonio: string}
     */
    private function columnas(CentroCosto $centro): array
    {
        return ['nombre' => $centro->nombre, 'entidad' => $centro->propio ? 'S' : 'N', 'cuenta_patrimonio' => $centro->cuentaPatrimonio];
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
