<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Query;
use Closure;
use Illuminate\Database\ConnectionInterface;
use mysqli;

/**
 * Lee la parametrización de las retenciones por id o por código, para los
 * procesos que las contabilizan y para revisarla. Las líneas van en el orden
 * en que se guardaron, cada una unida solo a su propia cuenta presupuestal.
 */
final readonly class RetencionDefiniciones
{
    /**
     * @param  Closure(string, list<string>): list<array<string, mixed>>  $select
     */
    public function __construct(private Closure $select)
    {
    }

    public static function forMysqli(mysqli $connection): self
    {
        return new self(static fn (string $sql, array $bindings): array => Query::select($connection, $sql, $bindings));
    }

    public static function forConnection(ConnectionInterface $db): self
    {
        return new self(static fn (string $sql, array $bindings): array => array_map(
            static fn (object $row): array => (array) $row,
            $db->select($sql, $bindings),
        ));
    }

    public function byId(string $id): ?RetencionDefinicion
    {
        return ctype_digit($id) ? ($this->read('WHERE id = ?', [$id])[0] ?? null) : null;
    }

    public function byCode(string $code): ?RetencionDefinicion
    {
        return $code === '' ? null : ($this->read('WHERE codigo = ?', [$code])[0] ?? null);
    }

    /**
     * @return list<RetencionDefinicion>
     */
    public function all(): array
    {
        return $this->read('', []);
    }

    /**
     * @param  list<string>  $bindings
     * @return list<RetencionDefinicion>
     */
    private function read(string $where, array $bindings): array
    {
        $headers = ($this->select)("SELECT id, codigo, nombre, tipo, estado, terceros, retencion FROM tesoretenciones {$where}", $bindings);
        $lines = [];
        foreach (($this->select)(
            "SELECT d.codigo, d.conceptocausa, d.conceptoingreso, d.conceptosgr, d.porcentaje, d.destino, p.cuentapres, p.cuenta_clasificadora, p.fuente, p.seccion
               FROM tesoretenciones_det d
               LEFT JOIN tesoretenciones_det_presu p ON p.codigo = d.codigo AND p.cod_presu = d.cod_presu AND p.id_retencion = d.id
              ".($where === '' ? '' : "WHERE d.codigo IN (SELECT codigo FROM tesoretenciones {$where})").'
              ORDER BY d.id',
            $bindings,
        ) as $row) {
            $lines[(string) $row['codigo']][] = RetencionDefinicionLinea::fromRow($row);
        }

        return array_map(static fn (array $row): RetencionDefinicion => new RetencionDefinicion(
            (string) $row['id'],
            (string) $row['codigo'],
            (string) $row['nombre'],
            (string) $row['tipo'],
            (string) $row['estado'],
            (string) $row['terceros'],
            (float) $row['retencion'],
            $lines[(string) $row['codigo']] ?? [],
        ), $headers);
    }
}
