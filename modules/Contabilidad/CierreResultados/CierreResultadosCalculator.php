<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the two steps of the Cierre de Resultados screen with the queries
 * of the legacy page (`cont-cierreresultados.php`), quirks included (see
 * docs/es/contabilidad/cierre-resultados.md); each quirk has its own test.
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

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * The accounts and NIT the closing posts to, each the last row the
     * legacy page read.
     */
    public function settings(): ParametrosCierreResultados
    {
        $domain = function (string $name): string {
            $rows = $this->rows($this->db->table('dominios')->select('valor_inicial')->where('nombre_dominio', $name));

            return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['valor_inicial'];
        };
        $entity = $this->rows($this->db->table('configbasica')->select('nit'));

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
        $query = $this->vouchers()
            ->distinct()
            ->select('comprobante_det.cuenta', 'comprobante_det.tercero')
            ->selectRaw('SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits')
            ->addSelect('comprobante_det.centrocosto')
            ->whereBetween('comprobante_det.cuenta', [self::FIRST_RESULTS_ACCOUNT, self::LAST_RESULTS_ACCOUNT])
            ->whereBetween('comprobante_cab.fecha', [$criteria->firstDay(), $criteria->lastDay()])
            ->whereRaw('comprobante_cab.tipo_comp <> 13')
            ->where('comprobante_cab.estado', '1')
            ->where('comprobante_det.centrocosto', 'like', '%'.$criteria->costCenter.'%');
        foreach ($this->otherEntityCostCenters($criteria->costCenter) as $costCenter) {
            $query->where('comprobante_det.centrocosto', '<>', $costCenter);
        }
        $rows = $this->rows(
            $query
                ->groupBy('comprobante_det.cuenta', 'comprobante_det.tercero')
                ->orderBy('comprobante_det.cuenta')
                ->orderBy('comprobante_cab.fecha')
                ->orderBy('comprobante_cab.tipo_comp')
                ->orderBy('comprobante_cab.numerotipo')
                ->orderBy('comprobante_det.id_det'),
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
        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('comprobante_det.cuenta')
                ->selectRaw('SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits')
                ->addSelect('comprobante_det.centrocosto')
                ->whereBetween('comprobante_det.cuenta', [$settings->closingAccount, $settings->closingAccount])
                ->whereBetween('comprobante_cab.fecha', [$criteria->firstDay(), $criteria->lastDay()])
                ->where('comprobante_cab.estado', '1')
                ->where('comprobante_det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('comprobante_det.cuenta', 'comprobante_det.tercero')
                ->orderBy('comprobante_det.cuenta')
                ->orderBy('comprobante_cab.fecha')
                ->orderBy('comprobante_cab.tipo_comp')
                ->orderBy('comprobante_cab.numerotipo')
                ->orderBy('comprobante_det.id_det'),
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
        $chosen = $this->rows($this->db->table('centrocosto')->select('entidad')->where('estado', 'S')->where('id_cc', $costCenter));
        if ($chosen !== [] && (string) $chosen[array_key_last($chosen)]['entidad'] === 'N') {
            return [];
        }

        return array_map(
            fn (array $row): string => (string) $row['id_cc'],
            $this->rows($this->db->table('centrocosto')->select('id_cc')->where('entidad', 'N')),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * The vouchers (`comprobante_cab`) joined to their lines
     * (`comprobante_det`) by type and number, as the legacy comma join did.
     */
    private function vouchers(): Builder
    {
        return $this->db->table('comprobante_cab')
            ->join('comprobante_det', fn (JoinClause $join) => $join->on('comprobante_det.tipo_comp', '=', 'comprobante_cab.tipo_comp')->on('comprobante_det.numerotipo', '=', 'comprobante_cab.numerotipo'));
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
