<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Query;
use mysqli;

/**
 * What the Recaudo por clasificar screen (teso-sinidentificar.php) looks
 * up: the next number, the income every line takes, the active cost
 * centers, the user's lock date and the bank accounts of its picker
 * (cuentasbancarias-ventana02.php, all account types).
 */
final class CollectionCatalog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The number the next collection takes, as selconsecutivo() gave it:
     * the largest `id_recaudo` of any movement plus one.
     */
    public function nextNumber(): int
    {
        $rows = Query::select($this->connection, 'SELECT MAX(CONVERT(id_recaudo, SIGNED INTEGER)) AS number FROM tesosinidentificar');

        return (int) ($rows[0]['number'] ?? 0) + 1;
    }

    /**
     * Whether a collection (of any movement) already has this number.
     */
    public function exists(int $number): bool
    {
        return (int) (Query::select($this->connection, 'SELECT COUNT(*) AS total FROM tesosinidentificar WHERE id_recaudo = ?', [$number])[0]['total'] ?? 0) > 0;
    }

    /**
     * The income of every line: the one the administrator set for
     * unclassified collections (`dominios` INGRESOS_IDENTIFICAR), the last
     * row's when there are several, as the screen read it.
     *
     * @return array{code: string, name: string}|null
     */
    public function income(): ?array
    {
        $rows = Query::select($this->connection, "SELECT valor_inicial, descripcion_valor FROM dominios WHERE nombre_dominio = 'INGRESOS_IDENTIFICAR'");
        if ($rows === []) {
            return null;
        }
        $row = $rows[array_key_last($rows)];

        return ['code' => (string) $row['valor_inicial'], 'name' => (string) $row['descripcion_valor']];
    }

    /**
     * The name of an active income, as buscaingresoPorIdentificar() gave it
     * (blank when there is none).
     */
    public function incomeName(string $code): string
    {
        return (string) (Query::select($this->connection, "SELECT nombre FROM tesoingresos WHERE codigo = ? AND estado = 'S'", [$code])[0]['nombre'] ?? '');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['id_cc'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'"),
        );
    }

    /**
     * The date before which the user may not change documents (Y-m-d), blank
     * when the administrator gave them none, as the screen read it.
     */
    public function lockDate(string $user): string
    {
        return (string) (Query::select(
            $this->connection,
            "SELECT T2.valor_final FROM usuarios AS T1, dominios AS T2 WHERE T1.cc_usu = ? AND T2.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND T2.valor_inicial = T1.cc_usu",
            [$user],
        )[0]['valor_final'] ?? '');
    }

    /**
     * The active bank accounts whose holder, holder name, account name or
     * number has $term, as the picker listed them.
     *
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        return array_map(
            fn (array $row): array => [
                'holder' => (string) $row['cedulanit'],
                'holder_name' => (string) $row['razonsocial'],
                'account_name' => (string) $row['nombre'],
                'account' => (string) $row['cuenta'],
                'number' => (string) $row['ncuentaban'],
                'type' => (string) $row['tipo'],
            ],
            Query::select(
                $this->connection,
                "SELECT TB1.razonsocial, TB3.nombre, TB2.cuenta, TB2.ncuentaban, TB2.tipo, TB1.cedulanit
                   FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
                  WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta
                    AND CONCAT_WS(' ', TB2.tercero, TB1.razonsocial, TB3.nombre, TB2.ncuentaban) LIKE ?
                  ORDER BY TB3.cuenta, TB1.cedulanit",
                ['%'.$term.'%'],
            ),
        );
    }

    /**
     * Whether the picker lists an account with this accounting account,
     * number at the bank and holder.
     */
    public function hasBankAccount(string $account, string $number, string $holder): bool
    {
        return Query::select(
            $this->connection,
            "SELECT TB2.cuenta FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
              WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta
                AND TB2.cuenta = ? AND TB2.ncuentaban = ? AND TB1.cedulanit = ? LIMIT 1",
            [$account, $number, $holder],
        ) !== [];
    }
}
