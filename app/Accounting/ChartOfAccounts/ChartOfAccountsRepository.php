<?php

declare(strict_types=1);

namespace App\Accounting\ChartOfAccounts;

use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * The NICSP chart of accounts (`cuentasnicsp`) as Catálogo de cuentas NICSP
 * lists and changes it: the search of Buscar, the options of its filters and
 * the Anular (deactivate) and Eliminar actions of its rows, and the accounts
 * Crear adds and Ver reads and updates (see ChartOfAccountsEditor).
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
     * The levels of the chart (`nivelesctasing`), active or not.
     *
     * @return list<AccountLevel>
     */
    public function levels(): array
    {
        return array_map(
            AccountLevel::fromRow(...),
            Query::select($this->connection, 'SELECT id_nivel, digitos, posiciones, estado FROM nivelesctasing ORDER BY id_nivel'),
        );
    }

    public function exists(string $code): bool
    {
        return (bool) Query::select($this->connection, 'SELECT EXISTS(SELECT 1 FROM cuentasnicsp WHERE cuenta = ?) AS existe', [$code])[0]['existe'];
    }

    /**
     * The account as stored, its type spelled as the Tipo options ("Mayor",
     * "Auxiliar") whatever its case in the table.
     *
     * @return array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}|null
     */
    public function find(string $code): ?array
    {
        $rows = Query::select($this->connection, 'SELECT cuenta, nombre, naturaleza, tipo, estado, centrocosto, tercero FROM cuentasnicsp WHERE cuenta = ? LIMIT 1', [$code]);
        if ($rows === []) {
            return null;
        }

        $account = [...self::fromRow($rows[0]), 'cost_center' => (string) $rows[0]['centrocosto'], 'third_party' => (string) $rows[0]['tercero']];
        foreach ([ChartOfAccountsEditor::MAYOR, ChartOfAccountsEditor::AUXILIARY] as $type) {
            if (strcasecmp(rtrim($account['type']), $type) === 0) {
                $account['type'] = $type;
            }
        }

        return $account;
    }

    /**
     * Runs $work and writes the audit entry it returns, all or nothing.
     *
     * @template T
     *
     * @param  callable(): array{T, ?AuditEntry}  $work  the result and the entry to log, if any
     * @return T
     *
     * @throws Throwable when a write fails, after undoing the others
     */
    public function transaction(callable $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            [$result, $entry] = $work();
            if ($entry !== null) {
                (new AuditLog($this->connection))->record($entry);
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $result;
    }

    /**
     * Adds an active account; a Mayor one takes neither cost center nor
     * third party, an auxiliary one takes both.
     *
     * @param  array{code: string, name: string, nature: string, type: string}  $account
     */
    public function insert(array $account): void
    {
        $takesDetail = $account['type'] === ChartOfAccountsEditor::AUXILIARY ? 'S' : 'N';
        Query::execute(
            $this->connection,
            "INSERT INTO cuentasnicsp (cuenta, nombre, naturaleza, centrocosto, tercero, tipo, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
            [$account['code'], $account['name'], $account['nature'], $takesDetail, $takesDetail, $account['type']],
        );
    }

    public function update(string $code, string $name, string $nature): void
    {
        Query::execute($this->connection, 'UPDATE cuentasnicsp SET nombre = ?, naturaleza = ? WHERE cuenta = ?', [$name, $nature, $code]);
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
