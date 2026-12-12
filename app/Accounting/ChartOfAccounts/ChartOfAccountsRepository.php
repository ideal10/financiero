<?php

declare(strict_types=1);

namespace App\Accounting\ChartOfAccounts;

use App\Query;
use mysqli;

/**
 * The NICSP chart of accounts (`cuentasnicsp`) as Catálogo de cuentas NICSP
 * › Buscar lists and changes it: the search, the options of its filters,
 * and the Anular (deactivate) and Eliminar actions of its rows.
 */
final class ChartOfAccountsRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The accounts the filters find, in code order.
     *
     * @return list<array{code: string, name: string, nature: string, type: string, status: string}>
     */
    public function search(ChartOfAccountsFilters $filters): array
    {
        $conditions = $filters->conditions();
        $catalog = $filters->withAuxiliariesOnly ? " AND (tipo = 'Mayor' OR tipo = 'Auxiliar')" : '';
        $rows = Query::select(
            $this->connection,
            "SELECT cuenta, nombre, naturaleza, tipo, estado, tipo = 'Auxiliar' AS auxiliar
               FROM cuentasnicsp
              WHERE cuenta != ''{$catalog}{$conditions['sql']}
              ORDER BY cuenta",
            $conditions['parameters'],
        );

        if (! $filters->withAuxiliariesOnly) {
            return array_map(self::fromRow(...), $rows);
        }

        return ChartOfAccountsSelection::withAuxiliaries(
            array_map(fn (array $row): array => ['account' => self::fromRow($row), 'auxiliary' => (bool) $row['auxiliar']], $rows),
            array_map(
                fn (array $row): string => (string) $row['cuenta'],
                Query::select($this->connection, "SELECT cuenta FROM cuentasnicsp WHERE tipo = 'Auxiliar'"),
            ),
        );
    }

    /**
     * The natures the chart uses, for the Naturaleza filter.
     *
     * @return list<string>
     */
    public function natures(): array
    {
        return array_map(
            fn (array $row): string => (string) $row['naturaleza'],
            Query::select($this->connection, 'SELECT DISTINCT naturaleza FROM cuentasnicsp'),
        );
    }

    /**
     * The statuses the chart uses, for the Estado filter.
     *
     * @return list<array{value: string, label: string}>
     */
    public function statuses(): array
    {
        return array_map(
            fn (array $row): array => ['value' => (string) $row['estado'], 'label' => ChartOfAccountsFilters::statusLabel((string) $row['estado'])],
            Query::select($this->connection, 'SELECT DISTINCT estado FROM cuentasnicsp'),
        );
    }

    /**
     * Anular: the account stays in the chart, inactive.
     */
    public function deactivate(string $code): void
    {
        Query::execute($this->connection, "UPDATE cuentasnicsp SET estado = 'N' WHERE cuenta = ?", [$code]);
    }

    /**
     * Eliminar: removes the account unless a voucher line or an accounting
     * concept uses it.
     *
     * @return bool whether it was removed
     */
    public function delete(string $code): bool
    {
        $used = Query::select(
            $this->connection,
            'SELECT EXISTS(SELECT 1 FROM comprobante_det WHERE cuenta = ?) OR EXISTS(SELECT 1 FROM conceptoscontables_det WHERE cuenta = ?) AS usada',
            [$code, $code],
        );
        if ((bool) ($used[0]['usada'] ?? true)) {
            return false;
        }

        Query::execute($this->connection, 'DELETE FROM cuentasnicsp WHERE cuenta = ?', [$code]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{code: string, name: string, nature: string, type: string, status: string}
     */
    private static function fromRow(array $row): array
    {
        return [
            'code' => (string) $row['cuenta'],
            'name' => (string) $row['nombre'],
            'nature' => (string) $row['naturaleza'],
            'type' => (string) $row['tipo'],
            'status' => (string) $row['estado'],
        ];
    }
}
