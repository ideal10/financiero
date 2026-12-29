<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\CuentasBancarias;

use App\Query;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/**
 * The active bank accounts of the entity with their balances, as
 * ccp-f03cuentasbancarias.php computed them.
 *
 * Kept:
 * - Ingresos are every debit of the account in the dates, in any voucher type
 *   under 2000 (opening and closing ones too);
 * - the ledger balance adds every movement ever up to the last date, opening
 *   vouchers along with the years they sum up;
 * - the statement balance only shows when a reconciliation was saved for
 *   exactly the month of the last date and that day;
 * - the account's name loses its commas and semicolons.
 */
final readonly class CuentasBancariasReport
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<CuentaBancariaF03>
     */
    public function rows(FiltrosF03 $filters): array
    {
        $movements = 'FROM comprobante_cab AS cab
            INNER JOIN comprobante_det AS det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo';

        $rows = [];
        foreach (Query::select($this->connection, "SELECT cuenta, tercero, ncuentaban FROM tesobancosctas WHERE estado = 'S'") as $bankAccount) {
            $account = (string) $bankAccount['cuenta'];
            $income = $this->first(
                "SELECT SUM(det.valdebito) AS valor {$movements}
                 WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ? AND cab.estado = '1' AND cab.tipo_comp < 2000 GROUP BY det.cuenta",
                [$account, $filters->dateFrom, $filters->dateTo],
            );
            $balance = $this->first(
                "SELECT SUM(det.valdebito) - SUM(det.valcredito) AS valor {$movements}
                 WHERE det.cuenta = ? AND cab.fecha <= ? AND cab.estado = '1' GROUP BY det.cuenta",
                [$account, $filters->dateTo],
            );
            $statement = $this->first(
                'SELECT extractobanc AS valor FROM conciliacion_cab WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ?',
                [$account, $filters->statementFrom(), $filters->dateTo],
            );
            $name = $this->first('SELECT nombre AS valor FROM cuentasnicsp WHERE cuenta = ?', [$account]);

            $rows[] = new CuentaBancariaF03(
                $this->bankName((string) $bankAccount['tercero']),
                $account,
                (string) $bankAccount['ncuentaban'],
                str_replace([',', ';'], '', (string) $name),
                round((float) $income, 2),
                round((float) $balance, 2),
                round((float) $statement, 2),
            );
        }

        return $rows;
    }

    /**
     * @param  list<scalar>  $parameters
     */
    private function first(string $sql, array $parameters): mixed
    {
        return Query::select($this->connection, $sql, $parameters)[0]['valor'] ?? null;
    }

    private function bankName(string $document): string
    {
        $row = Query::select(
            $this->connection,
            'SELECT persona, nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ?',
            [$document],
        )[0] ?? null;

        return $row === null ? '' : TerceroRecord::name($row);
    }
}
