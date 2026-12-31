<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TipoComprobante;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\EstadoParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Crea los tipos de comprobante con el que los reversa, y los edita, inactiva y
 * reactiva, con su auditoría (docs/es/contabilidad/parametros-tipos-comprobantes.md).
 */
final readonly class TipoComprobanteRecorder
{
    private const string FUNCION = 'Tipos de comprobante';

    private const string UNO = 'Tipo de comprobante';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los dos quedan como los que genera un módulo (`fijo = 'S'`), como antes.
     *
     * @throws InvalidParametro
     */
    public function crear(int $codigo, TipoComprobante $nuevo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): void {
            $reversion = $codigo + TipoComprobante::REVERSIONES;
            $ocupado = $this->db->table('tipo_comprobante')->whereRaw('CAST(codigo AS UNSIGNED) IN (?, ?)', [$codigo, $reversion])->lockForUpdate()->orderBy('id_tipo')->value('codigo');
            if ($ocupado !== null) {
                throw new InvalidParametro("Ya existe el tipo de comprobante {$ocupado}.", 'codigo');
            }
            $categoria = $this->categoria($nuevo, null);

            foreach ([[$codigo, $nuevo], [$reversion, $nuevo->reversion()]] as [$numero, $tipo]) {
                $this->db->table('tipo_comprobante')->insert(['codigo' => (string) $numero, 'estado' => 'S', 'fijo' => 'S', ...$this->columnas($tipo)]);
            }
            $this->auditar($auditoria, AuditAction::Create, (string) $codigo, new AuditDetail(['Código' => (string) $codigo, ...$nuevo->datos($categoria), 'Se reversa con' => $reversion.' - '.$nuevo->reversion()->nombre]));
        });
    }

    /**
     * No cambia el que lo reversa, que se edita aparte, como antes.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function editar(string $codigo, TipoComprobante $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): bool {
            $fila = $this->db->table('tipo_comprobante')->where('codigo', $codigo)->orderBy('id_tipo')->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidParametro('El tipo de comprobante no existe.');
            }
            $antes = TipoComprobante::fromRow($fila);
            if ($nuevo == $antes) {
                return false;
            }
            $categoria = $this->categoria($nuevo, $antes);

            $this->db->table('tipo_comprobante')->where('id_tipo', $fila->id_tipo)->update($this->columnas($nuevo));
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes([self::UNO => $codigo.' - '.$antes->nombre], $antes->datos($this->nombreCategoria($antes)), $nuevo->datos($categoria)));

            return true;
        });
    }

    /**
     * @throws InvalidParametro si no existe o ya está así
     */
    public function cambiarEstado(string $codigo, bool $activo, AuditContext $auditoria): void
    {
        (new EstadoParametro($this->db, 'tipo_comprobante', 'codigo', self::FUNCION, self::UNO))->cambiar($codigo, $activo, $auditoria);
    }

    /**
     * El nombre de la categoría; la que ya tenía puede estar inactiva.
     *
     * @throws InvalidParametro
     */
    private function categoria(TipoComprobante $nuevo, ?TipoComprobante $antes): string
    {
        if ($nuevo->categoria !== $antes?->categoria && ! $this->db->table('categoria_compro')->where('id', $nuevo->categoria)->where('estado', 'S')->exists()) {
            throw new InvalidParametro('La categoría no existe o está inactiva.', 'categoria');
        }

        return $this->nombreCategoria($nuevo);
    }

    private function nombreCategoria(TipoComprobante $tipo): string
    {
        return trim((string) $this->db->table('categoria_compro')->where('id', $tipo->categoria)->value('nombre'));
    }

    /**
     * @return array{nombre: string, id_cat: string, tipo_movimiento: int}
     */
    private function columnas(TipoComprobante $tipo): array
    {
        return ['nombre' => $tipo->nombre, 'id_cat' => $tipo->categoria, 'tipo_movimiento' => $tipo->movimiento];
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
