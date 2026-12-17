<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Query;
use mysqli;

/**
 * The entity's bank accounts (`tesobancosctas`), with the bank that holds
 * each one.
 */
final class BankAccountDirectory
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The active accounts, the only ones a payment or a deposit may move to.
     *
     * @return list<BankAccount>
     */
    public function active(): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT b.cuenta, b.ncuentaban, b.tipo, b.tercero, t.razonsocial
               FROM tesobancosctas AS b
              INNER JOIN terceros AS t ON b.tercero = t.cedulanit
              WHERE b.estado = 'S'
              ORDER BY t.razonsocial, b.ncuentaban",
        );

        return array_map(BankAccount::fromRow(...), $rows);
    }

    /**
     * The account posting to this accounting account, active or not, or
     * null when none does.
     */
    public function find(string $account): ?BankAccount
    {
        $row = Query::select(
            $this->connection,
            'SELECT b.cuenta, b.ncuentaban, b.tipo, b.tercero, t.razonsocial
               FROM tesobancosctas AS b
               LEFT JOIN terceros AS t ON b.tercero = t.cedulanit
              WHERE b.cuenta = ?
              ORDER BY b.estado DESC
              LIMIT 1',
            [$account],
        )[0] ?? null;

        return $row === null ? null : BankAccount::fromRow($row);
    }

    /**
     * The account with this number at the bank, active or not, or null when
     * none has it.
     */
    public function findByNumber(string $number): ?BankAccount
    {
        $row = Query::select(
            $this->connection,
            'SELECT b.cuenta, b.ncuentaban, b.tipo, b.tercero, t.razonsocial
               FROM tesobancosctas AS b
               LEFT JOIN terceros AS t ON b.tercero = t.cedulanit
              WHERE TRIM(b.ncuentaban) = ?
              ORDER BY b.estado DESC
              LIMIT 1',
            [trim($number)],
        )[0] ?? null;

        return $row === null ? null : BankAccount::fromRow($row);
    }
}
