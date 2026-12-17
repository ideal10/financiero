<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds the two steps of the Cierre de Resultados screen with the queries
 * of the legacy page (`cont-cierreresultados.php`), quirks included (see
 * docs/es/cierre-resultados.md); each quirk has its own test.
 *
 * Closing of the accounts (Generar and Cerrar Cuentas): the active vouchers
 * of the year, except type 13, on accounts '4' to '699999999999999999'
 * (compared as text) whose cost center contains the chosen one, grouped by
 * account and third party. When the chosen cost center is not one of
 * another entity (`centrocosto.entidad = 'N'`), the cost centers of the other
 * entities are left out. Each group with a balance gives two lines against
 * the closing account:
 *
 * - a credit balance: a debit to the account with its third party and a
 *   credit to the closing account with the entity's NIT;
 * - a debit balance: a debit to the closing account with the entity's NIT and
 *   a credit to the account with a blank third party (the legacy page wrote
 *   an undefined variable there).
 *
 * Transfer of the result (Calcular and Trasladar Resultado): every active
 * voucher of the year, type 13 included, on the closing account whose cost
 * center contains the chosen one (other entities are not left out here),
 * grouped by account and third party. Each group's balance, rounded to three
 * decimals, goes to surplus (credit balance) or deficit (debit balance),
 * every line with the entity's NIT.
 *
 * A group's cost center is the one of whichever of its lines the database
 * returns, as the legacy GROUP BY left it. The legacy page wrote each amount
 * into a temporary table with PHP's 14 significant digits and the third
 * party cut to 30 characters; the lines keep them that way.
 */
final class CierreResultadosCalculator
{
    private const string FIRST_RESULTS_ACCOUNT = '4';

    private const string LAST_RESULTS_ACCOUNT = '699999999999999999';

    /** Significant digits PHP kept when the legacy page wrote a float into its SQL. */
    private const int LEGACY_PRECISION = 14;

    /** The `tercero` column of the legacy temporary table. */
    private const int THIRD_PARTY_LENGTH = 30;

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
    }

    /**
     * The accounts and NIT the closing posts to, each the last row the
     * legacy page read.
     */
    public function settings(): ParametrosCierreResultados
    {
        $domain = function (string $name): string {
            $rows = Query::select($this->connection, 'SELECT valor_inicial FROM dominios WHERE nombre_dominio = ?', [$name]);

            return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['valor_inicial'];
        };
        $entity = Query::select($this->connection, 'SELECT nit FROM configbasica');

        return new ParametrosCierreResultados(
            closingAccount: $domain('CUENTA_CIERRE_EJERCICIO'),
            surplusAccount: $domain('CUENTA_EXCEDENTE'),
            deficitAccount: $domain('CUENTA_DEFICIT'),
            entityNit: $entity === [] ? '' : (string) $entity[array_key_last($entity)]['nit'],
        );
    }

    /**
     * Generar / Cerrar Cuentas: the balances of the results accounts and the
     * lines that close them into the closing account.
     */
    public function closing(CierreResultadosCriteria $criteria): CierreResultadosResult
    {
        $settings = $this->settings();
        $parameters = [self::FIRST_RESULTS_ACCOUNT, self::LAST_RESULTS_ACCOUNT, $criteria->firstDay(), $criteria->lastDay(), '%'.$criteria->costCenter.'%'];
        $otherEntities = '';
        foreach ($this->otherEntityCostCenters($criteria->costCenter) as $costCenter) {
            $otherEntities .= ' AND comprobante_det.centrocosto <> ?';
            $parameters[] = $costCenter;
        }

        $rows = Query::select(
            $this->connection,
            "SELECT DISTINCT comprobante_det.cuenta, comprobante_det.tercero, SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits, comprobante_det.centrocosto
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_cab.tipo_comp <> 13
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'
                AND comprobante_det.centrocosto LIKE ?{$otherEntities}
              GROUP BY comprobante_det.cuenta, comprobante_det.tercero
              ORDER BY comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            $parameters,
        );

        $balances = [];
        $lines = [];
        $totals = ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $costCenter = (string) $row['centrocosto'];
            $debits = (float) $row['debits'];
            $credits = (float) $row['credits'];
            $balance = $debits - $credits;

            $balances[] = new SaldoCierreResultados($account, $this->names->account($account), $thirdParty, $this->names->thirdParty($thirdParty), $debits, $credits, $balance);
            if ($balance < 0) {
                $lines[] = $this->line($account, $thirdParty, $costCenter, abs($balance), 0.0);
                $lines[] = $this->line($settings->closingAccount, $settings->entityNit, $costCenter, 0.0, abs($balance));
            } elseif ($balance > 0) {
                $lines[] = $this->line($settings->closingAccount, $settings->entityNit, $costCenter, abs($balance), 0.0);
                $lines[] = $this->line($account, '', $costCenter, 0.0, abs($balance));
            }
            $totals['debits'] += $debits;
            $totals['credits'] += $credits;
            $totals['balance'] += $balance;
        }

        return new CierreResultadosResult($balances, $lines, $totals);
    }

    /**
     * Calcular / Trasladar Resultado: the balance of the closing account and
     * the lines that move it to surplus or deficit.
     */
    public function transfer(CierreResultadosCriteria $criteria): CierreResultadosResult
    {
        $settings = $this->settings();
        $rows = Query::select(
            $this->connection,
            "SELECT DISTINCT comprobante_det.cuenta, SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits, comprobante_det.centrocosto
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.cuenta BETWEEN ? AND ?
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta, comprobante_det.tercero
              ORDER BY comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$settings->closingAccount, $settings->closingAccount, $criteria->firstDay(), $criteria->lastDay(), '%'.$criteria->costCenter.'%'],
        );

        $balances = [];
        $lines = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $costCenter = (string) $row['centrocosto'];
            $debits = (float) $row['debits'];
            $credits = (float) $row['credits'];
            $balance = round($debits - $credits, 3);

            $balances[] = new SaldoCierreResultados($account, $this->names->account($account), $settings->entityNit, $this->names->thirdParty($settings->entityNit), round($debits, 2), round($credits, 2), $balance);
            if ($balance < 0) {
                $lines[] = $this->line($account, $settings->entityNit, $costCenter, abs($balance), 0.0);
                $lines[] = $this->line($settings->surplusAccount, $settings->entityNit, $costCenter, 0.0, abs($balance));
            } elseif ($balance > 0) {
                $lines[] = $this->line($settings->deficitAccount, $settings->entityNit, $costCenter, abs($balance), 0.0);
                $lines[] = $this->line($account, $settings->entityNit, $costCenter, 0.0, abs($balance));
            }
        }

        return new CierreResultadosResult($balances, $lines);
    }

    /**
     * The cost centers of other entities the closing leaves out: none when
     * the chosen one is itself of another entity, as the legacy page read it
     * from the active cost centers; otherwise all of them, active or not.
     *
     * @return list<string>
     */
    private function otherEntityCostCenters(string $costCenter): array
    {
        $chosen = Query::select($this->connection, "SELECT entidad FROM centrocosto WHERE estado = 'S' AND id_cc = ?", [$costCenter]);
        if ($chosen !== [] && (string) $chosen[array_key_last($chosen)]['entidad'] === 'N') {
            return [];
        }

        return array_map(
            fn (array $row): string => (string) $row['id_cc'],
            Query::select($this->connection, "SELECT id_cc FROM centrocosto WHERE entidad = 'N'"),
        );
    }

    private function line(string $account, string $thirdParty, string $costCenter, float $debit, float $credit): CierreResultadosLine
    {
        return new CierreResultadosLine(
            $account,
            mb_substr($thirdParty, 0, self::THIRD_PARTY_LENGTH),
            $costCenter,
            self::stored($debit),
            self::stored($credit),
        );
    }

    /**
     * The amount as the legacy page wrote it into its SQL: PHP's float to
     * string conversion, 14 significant digits.
     */
    private static function stored(float $amount): float
    {
        return (float) sprintf('%.'.self::LEGACY_PRECISION.'G', $amount);
    }
}
