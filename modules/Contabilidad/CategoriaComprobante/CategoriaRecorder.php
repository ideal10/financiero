<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CategoriaComprobante;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\EstadoParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Crea, edita, inactiva y reactiva las categorías de comprobantes, con su
 * auditoría (docs/es/contabilidad/parametros-categorias-comprobantes.md).
 */
final readonly class CategoriaRecorder
{
    public const int LARGO_NOMBRE = 400;

    private const string FUNCION = 'Categorías de comprobantes';

    private const string UNO = 'Categoría';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre
     * @return int el código
     *
     * @throws InvalidParametro
     */
    public function crear(array $entrada, AuditContext $auditoria): int
    {
        $nombre = (new EntradaParametro($entrada))->nombre(self::LARGO_NOMBRE);

        return $this->db->transaction(function () use ($nombre, $auditoria): int {
            $this->exigirUnico($nombre, 0);
            $id = (int) $this->db->table('categoria_compro')->insertGetId(['nombre' => $nombre, 'estado' => 'S']);
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Código' => (string) $id, 'Nombre' => $nombre]));

            return $id;
        });
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function editar(int $id, array $entrada, AuditContext $auditoria): bool
    {
        $nombre = (new EntradaParametro($entrada))->nombre(self::LARGO_NOMBRE);

        return $this->db->transaction(function () use ($id, $nombre, $auditoria): bool {
            $antes = $this->db->table('categoria_compro')->where('id', $id)->lockForUpdate()->value('nombre');
            if ($antes === null) {
                throw new InvalidParametro('La categoría no existe.');
            }
            $antes = trim((string) $antes);
            if ($antes === $nombre) {
                return false;
            }
            $this->exigirUnico($nombre, $id);

            $this->db->table('categoria_compro')->where('id', $id)->update(['nombre' => $nombre]);
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes([self::UNO => $id.' - '.$antes], ['Nombre' => $antes], ['Nombre' => $nombre]));

            return true;
        });
    }

    /**
     * @throws InvalidParametro si no existe o ya está así
     */
    public function cambiarEstado(int $id, bool $activo, AuditContext $auditoria): void
    {
        (new EstadoParametro($this->db, 'categoria_compro', 'id', self::FUNCION, self::UNO))->cambiar((string) $id, $activo, $auditoria);
    }

    private function exigirUnico(string $nombre, int $id): void
    {
        if ($this->db->table('categoria_compro')->where('nombre', $nombre)->where('id', '<>', $id)->exists()) {
            throw new InvalidParametro('Ya existe una categoría con ese nombre.', 'nombre');
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
