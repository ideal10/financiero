<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use App\Query;
use mysqli;

/**
 * The options of Radicar destino de compra › Crear and Ver: the purchase
 * destinations (`almdestinocompra`), the withholdings (`tesoretenciones`)
 * and the debit accounts a budget line can post to. Every value is text, as
 * the legacy screen received it.
 */
final class PurchaseDestinationCatalog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The active purchase destinations, by code.
     *
     * @return list<array{code: string, name: string}>
     */
    public function destinations(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, "SELECT codigo, nombre FROM almdestinocompra WHERE estado = 'S' ORDER BY codigo ASC"),
        );
    }

    /**
     * The active withholdings, by id, with every column the screen receives.
     *
     * @return list<array<string, string>>  the `tesoretenciones` columns, plus nombre_completo ("code - name")
     */
    public function withholdings(): array
    {
        return array_map(
            fn (array $row): array => array_map(fn (mixed $value): string => (string) $value, $row),
            Query::select(
                $this->connection,
                "SELECT CAST(id AS CHAR) AS id, codigo, nombre, CONCAT(codigo, ' - ', nombre) AS nombre_completo, tipo, estado,
                        CAST(retencion AS CHAR) AS retencion, terceros, iva, destino, nomina, participacion
                   FROM tesoretenciones
                  WHERE estado = 'S'
                  ORDER BY tesoretenciones.id ASC",
            ),
        );
    }

    /**
     * A withholding by id, active or not, or null when there is none.
     *
     * @return array{id: string, code: string, name: string}|null
     */
    public function withholding(int $id): ?array
    {
        $row = Query::select($this->connection, 'SELECT CAST(id AS CHAR) AS id, codigo, nombre FROM tesoretenciones WHERE id = ? LIMIT 1', [$id])[0] ?? null;

        return $row === null ? null : ['id' => (string) $row['id'], 'code' => (string) $row['codigo'], 'name' => (string) $row['nombre']];
    }

    /**
     * The id of the withholding with this code, or 0 when there is none.
     */
    public function withholdingIdByCode(string $code): int
    {
        return (int) (Query::select($this->connection, 'SELECT id FROM tesoretenciones WHERE codigo = ? LIMIT 1', [$code])[0]['id'] ?? 0);
    }

    /**
     * The debit accounts a budget line can post to with a purchase
     * destination: the debit accounts of the accounting concept of its budget
     * account (`ccpetcuentas_concepto_contable`), in the cost center of its
     * budget section, for that destination, each with the credit account it
     * is associated with. None when the budget account has no concept or the
     * section no cost center. See DebitAccounts::allowed() for the 55
     * accounts.
     *
     * @param  string  $budgetAccount  the line's budget account; an auxiliary suffix ("-…") is ignored
     * @return list<array{account: string, credit_account: string, cost_center: string, name: string}>
     */
    public function debitAccounts(string $budgetAccount, string $sector, string $destination, string $budgetSection): array
    {
        $baseAccount = explode('-', $budgetAccount)[0];
        $concept = Query::select(
            $this->connection,
            "SELECT concepto_cont, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = ? AND estado = 'S' LIMIT 1",
            [$baseAccount],
        )[0] ?? null;
        $costCenter = Query::select(
            $this->connection,
            'SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE (id_sp = ? OR id_sp = ?) LIMIT 1',
            [(string) (int) $budgetSection, $budgetSection],
        )[0] ?? null;
        if ($concept === null || $costCenter === null) {
            return [];
        }

        $sectorAccounts = array_map(
            fn (array $row): string => (string) $row['id_cuenta'],
            Query::select($this->connection, 'SELECT id_cuenta FROM ccpet_cuentasectores WHERE id_sector = ?', [$sector]),
        );
        $rows = Query::select(
            $this->connection,
            "SELECT det.cuenta, det.asociado_a, det.cc,
                    COALESCE(
                        NULLIF((SELECT c.nombre FROM cuentas AS c WHERE c.cuenta = det.cuenta AND c.tipo = 'Auxiliar' LIMIT 1), ''),
                        (SELECT cn.nombre FROM cuentasnicsp AS cn WHERE cn.cuenta = det.cuenta AND cn.tipo = 'Auxiliar' LIMIT 1),
                        ''
                    ) AS nombre_cuenta
               FROM conceptoscontables_det AS det
              WHERE det.codigo = ? AND det.cc = ? AND det.tipo = ? AND det.debito = 'S' AND det.destino_compra = ?
              GROUP BY det.cuenta",
            [(string) $concept['concepto_cont'], (string) $costCenter['id_cc'], (string) $concept['tipo'], $destination],
        );

        $accounts = array_map(fn (array $row): array => [
            'account' => (string) $row['cuenta'],
            'credit_account' => (string) $row['asociado_a'],
            'cost_center' => (string) $row['cc'],
            'name' => (string) $row['nombre_cuenta'],
        ], $rows);

        return array_values(array_filter(
            $accounts,
            fn (array $account): bool => DebitAccounts::allowed($account['account'], $baseAccount, $destination, $sectorAccounts),
        ));
    }
}
