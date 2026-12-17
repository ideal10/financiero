<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use App\Query;
use mysqli;

/**
 * Reads and writes the treasury cash boxes (`teso_cajas`). The primary box
 * comes first, then the others by name.
 */
final class CashBoxRepository
{
    private const string SELECT = "SELECT c.id, c.nombre, c.cuenta, c.principal, c.estado,
                (SELECT n.nombre FROM cuentasnicsp AS n WHERE n.cuenta = c.cuenta LIMIT 1) AS nombre_cuenta
           FROM teso_cajas AS c";

    private const string ORDER = ' ORDER BY c.principal DESC, c.nombre, c.id';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @return list<CashBox>
     */
    public function all(): array
    {
        return $this->select(self::SELECT.self::ORDER);
    }

    /**
     * The boxes a receipt can be collected in.
     *
     * @return list<CashBox>
     */
    public function active(): array
    {
        return $this->select(self::SELECT." WHERE c.estado = 'S'".self::ORDER);
    }

    public function findActive(int $id): ?CashBox
    {
        return $this->select(self::SELECT." WHERE c.estado = 'S' AND c.id = ?", [$id])[0] ?? null;
    }

    /**
     * The name of the box an account belongs to, as a receipt stores the
     * account (`cuentacaja`), not the box; '' when no box has it.
     */
    public function nameByAccount(string $account): string
    {
        if ($account === '') {
            return '';
        }

        return (string) (Query::select($this->connection, 'SELECT nombre FROM teso_cajas WHERE cuenta = ? ORDER BY id LIMIT 1', [$account])[0]['nombre'] ?? '');
    }

    /**
     * Updates the boxes with an id and inserts the others. Boxes are never
     * deleted: the screen only deactivates them.
     *
     * @param  list<CashBox>  $cashBoxes
     */
    public function save(array $cashBoxes): void
    {
        foreach ($cashBoxes as $cashBox) {
            $values = [$cashBox->name, $cashBox->account, $cashBox->isPrimary ? 1 : 0, $cashBox->isActive ? 'S' : 'N'];
            if ($cashBox->id === null) {
                Query::execute($this->connection, 'INSERT INTO teso_cajas (nombre, cuenta, principal, estado) VALUES (?, ?, ?, ?)', $values);
            } else {
                Query::execute($this->connection, 'UPDATE teso_cajas SET nombre = ?, cuenta = ?, principal = ?, estado = ? WHERE id = ?', [...$values, $cashBox->id]);
            }
        }
    }

    /**
     * @param  list<scalar>  $parameters
     * @return list<CashBox>
     */
    private function select(string $sql, array $parameters = []): array
    {
        return array_map(CashBox::fromRow(...), Query::select($this->connection, $sql, $parameters));
    }
}
