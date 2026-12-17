<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * Account and third party names as the legacy `buscacuenta()` and
 * `buscatercero()` (funciones.inc) gave them, so the reports that replace
 * legacy screens print the same names. Each name is read once.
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
     * The non-empty name parts and the company name, joined by spaces.
     */
    public function thirdParty(string $document): string
    {
        if (! isset($this->thirdPartyNames[$document])) {
            $row = Query::select(
                $this->connection,
                'SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ?',
                [$document],
            )[0] ?? [];
            $this->thirdPartyNames[$document] = implode(' ', array_filter(
                [$row['nombre1'] ?? null, $row['nombre2'] ?? null, $row['apellido1'] ?? null, $row['apellido2'] ?? null, $row['razonsocial'] ?? null],
            ));
        }

        return $this->thirdPartyNames[$document];
    }
}
