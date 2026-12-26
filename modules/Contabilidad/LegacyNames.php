<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Query;
use mysqli;

/**
 * Account names as the legacy `buscacuenta()` (funciones.inc) gave them, so
 * the reports that replace legacy screens print the same names, and third
 * party names by TerceroRecord::name(). Each name is read once.
 */
final class LegacyNames
{
    /** @var array<string, string> */
    private array $accountNames = [];

    /** @var array<string, string> */
    private array $thirdPartyNames = [];

    public function __construct(private readonly mysqli $connection)
    {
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
}
