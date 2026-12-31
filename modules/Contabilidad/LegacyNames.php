<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Query;
use mysqli;

/**
 * Account names as the legacy `buscacuenta()` (funciones.inc) gave them, so
 * the reports that replace legacy screens print the same names, and third
 * party names by TerceroRecord::name(). Each name is read once; a report with
 * many of them asks for them together with preload() first.
 */
final class LegacyNames
{
    /** How many names one preload() query asks for. */
    private const int PRELOAD_SIZE = 1000;

    /** @var array<string, string> */
    private array $accountNames = [];

    /** @var array<string, string> */
    private array $thirdPartyNames = [];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Reads the names of many accounts and third parties in a few queries,
     * for account() and thirdParty() to give without a query each.
     *
     * @param  array<array-key, string>  $accounts
     * @param  array<array-key, string>  $thirdParties
     */
    public function preload(array $accounts, array $thirdParties): void
    {
        $select = 'SELECT cedulanit AS code, '.implode(', ', TerceroRecord::NAME_COLUMNS).' FROM terceros WHERE cedulanit';
        foreach ($this->unread($thirdParties, $this->thirdPartyNames) as $documents) {
            $names = [];
            foreach ($this->rowsOf($select, $documents) as $row) {
                $names[$this->key((string) $row['code'])] ??= TerceroRecord::name($row);
            }
            $this->thirdPartyNames += $this->namesOf($documents, $names);
        }

        foreach ($this->unread($accounts, $this->accountNames) as $codes) {
            $names = [];
            // The old chart goes last: its name wins, unless it is blank.
            foreach (['cuentasnicsp', 'cuentas'] as $chart) {
                $chartNames = [];
                foreach ($this->rowsOf("SELECT cuenta AS code, nombre FROM {$chart} WHERE tipo = 'Auxiliar' AND cuenta", $codes) as $row) {
                    $chartNames[$this->key((string) $row['code'])] = (string) $row['nombre'];
                }
                $names = array_filter($chartNames, fn (string $name): bool => $name !== '') + $names;
            }
            $this->accountNames += $this->namesOf($codes, $names);
        }
    }

    /**
     * The name of each code, blank when there is none. A code with letters
     * other than the plain ones is left out, for the database to compare.
     *
     * @param  non-empty-list<string>  $codes
     * @param  array<array-key, string>  $names  by key()
     * @return array<array-key, string>
     */
    private function namesOf(array $codes, array $names): array
    {
        $found = [];
        foreach ($codes as $code) {
            if (mb_check_encoding($code, 'ASCII')) {
                $found[$code] = $names[$this->key($code)] ?? '';
            }
        }

        return $found;
    }

    /**
     * A code as the database compares it: without regard to letter case nor
     * trailing blanks.
     */
    private function key(string $code): string
    {
        return strtoupper(rtrim($code, ' '));
    }

    /**
     * From the old chart (`cuentas`) when it has the account there, otherwise
     * from the NICSP chart: the last matching auxiliary account in each.
     */
    public function account(string $account): string
    {
        if (! isset($this->accountNames[$account])) {
            $name = '';
            foreach (['cuentas', 'cuentasnicsp'] as $chart) {
                $rows = Query::select($this->connection, "SELECT nombre FROM {$chart} WHERE cuenta = ? AND tipo = 'Auxiliar'", [$account]);
                if ($rows !== []) {
                    $name = (string) $rows[array_key_last($rows)]['nombre'];
                }
                if ($name !== '') {
                    break;
                }
            }
            $this->accountNames[$account] = $name;
        }

        return $this->accountNames[$account];
    }

    /**
     * TerceroRecord::name(); empty when there is no third party with this
     * document.
     */
    public function thirdParty(string $document): string
    {
        if (! isset($this->thirdPartyNames[$document])) {
            $row = Query::select(
                $this->connection,
                'SELECT '.implode(', ', TerceroRecord::NAME_COLUMNS).' FROM terceros WHERE cedulanit = ?',
                [$document],
            )[0] ?? [];
            $this->thirdPartyNames[$document] = TerceroRecord::name($row);
        }

        return $this->thirdPartyNames[$document];
    }

    /**
     * The codes with no name read yet, once each, in groups of PRELOAD_SIZE.
     *
     * @param  array<array-key, string>  $codes
     * @param  array<array-key, string>  $names
     * @return list<non-empty-list<string>>
     */
    private function unread(array $codes, array $names): array
    {
        $unread = array_map(strval(...), array_keys(array_diff_key(array_flip($codes), $names)));

        return array_chunk($unread, self::PRELOAD_SIZE);
    }

    /**
     * @param  non-empty-list<string>  $codes
     * @return list<array<string, mixed>>
     */
    private function rowsOf(string $select, array $codes): array
    {
        return Query::select($this->connection, $select.' IN ('.implode(', ', array_fill(0, count($codes), '?')).')', $codes);
    }
}
