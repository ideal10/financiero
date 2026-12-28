<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Query;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/**
 * Encuentra la cuenta bancaria de un documento. Unos guardan el número de la
 * cuenta y otros su cuenta contable: sirven los dos.
 */
final class CuentasOrigen
{
    /** @var array<string, CuentaOrigen>|null */
    private ?array $accounts = null;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $stored  lo que guardó el documento
     * @param  string  $empty  qué se dice si no guardó ninguna
     */
    public function find(string $stored, string $empty = 'Sin cuenta bancaria'): CuentaOrigen
    {
        $stored = trim($stored);

        return $stored === '' ? CuentaOrigen::none($empty) : $this->accounts()["_{$stored}"] ?? CuentaOrigen::bank($stored, 'No está en las cuentas bancarias');
    }

    /**
     * De dónde se pagó la nómina: la cuenta del egreso al beneficiario del
     * descuento o, sin él, la única de donde salió toda la nómina.
     *
     * @param  list<int>  $payrolls
     * @return callable(int, string): CuentaOrigen  recibe la nómina y el beneficiario
     */
    public function ofPayrolls(array $payrolls): callable
    {
        $used = [];
        foreach (array_chunk($payrolls, 500) as $chunk) {
            foreach (Query::select(
                $this->connection,
                'SELECT DISTINCT id_orden, tercero, cuentabanco FROM tesoegresosnomina WHERE estado NOT IN (\'N\', \'R\') AND tipo_mov = \'201\' AND id_orden IN ('.DeclaracionCatalog::marks($chunk).')',
                $chunk,
            ) as $row) {
                $used[(int) $row['id_orden']][] = [(string) $row['tercero'], (string) $row['cuentabanco']];
            }
        }

        return function (int $payroll, string $beneficiary) use ($used): CuentaOrigen {
            $rows = $used[$payroll] ?? [];
            if ($rows === []) {
                return CuentaOrigen::pending();
            }
            $own = array_filter($rows, static fn (array $row): bool => $beneficiary !== '' && $row[0] === $beneficiary);
            $accounts = array_values(array_unique(array_column($own !== [] ? $own : $rows, 1)));

            return count($accounts) === 1 ? $this->find($accounts[0]) : CuentaOrigen::none('Nómina pagada desde varias cuentas');
        };
    }

    /**
     * @return array<string, CuentaOrigen>
     */
    private function accounts(): array
    {
        if ($this->accounts === null) {
            $this->accounts = [];
            foreach (Query::select($this->connection, 'SELECT b.cuenta, b.ncuentaban, '.TerceroRecord::nameSql('t').' AS banco FROM tesobancosctas b LEFT JOIN terceros t ON t.cedulanit = b.tercero ORDER BY b.cuenta') as $row) {
                $account = CuentaOrigen::bank((string) $row['ncuentaban'] !== '' ? (string) $row['ncuentaban'] : (string) $row['cuenta'], trim((string) $row['banco']));
                $this->accounts["_{$row['cuenta']}"] = $account;
                $this->accounts["_{$row['ncuentaban']}"] ??= $account;
            }
        }

        return $this->accounts;
    }
}
