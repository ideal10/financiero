<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierrePredial;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the transfer of the Cierre Predial y Bomberil screen with the
 * queries of the legacy page (`cont-cierrepredial.php`), quirks included
 * (see docs/es/contabilidad/cierre-predial.md); each quirk has its own test.
 *
 * For each issuing account (urban property tax, rural property tax, fire
 * levy): the active vouchers of the year, except type 19, on that account
 * (blank when it is not configured) whose cost center contains the chosen
 * one, grouped by account and third party. Each group with a balance gives
 * two lines, both with the group's third party and cost center 01:
 *
 * - a credit balance: a debit to the issuing account and a credit to the
 *   receiving account;
 * - a debit balance: a debit to the receiving account and a credit to the
 *   issuing account.
 *
 * The legacy page wrote each amount into a temporary table with PHP's 14
 * significant digits and the third party cut to 30 characters; the lines
 * keep them that way.
 */
final class CierrePredialCalculator
{
    /** Agregación vouchers, which the legacy page left out. */
    private const int AGGREGATION_VOUCHER_TYPE = 19;

    /** The cost center the legacy page wrote on every line, whatever was chosen. */
    private const string LINE_COST_CENTER = '01';

    /** Significant digits PHP kept when the legacy page wrote a float into its SQL. */
    private const int LEGACY_PRECISION = 14;

    /** The `tercero` column of the legacy temporary table. */
    private const int THIRD_PARTY_LENGTH = 30;

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * The accounts of the three transfers, each the last row the legacy page
     * read.
     */
    public function settings(): ParametrosCierrePredial
    {
        $domain = function (string $name): string {
            $rows = $this->rows($this->db->table('dominios')->select('valor_inicial')->where('nombre_dominio', $name));

            return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['valor_inicial'];
        };

        return new ParametrosCierrePredial(
            urbanPropertyTax: new CuentasCierrePredial($domain('CUENTA_EMISORA_PREDIAL'), $domain('CUENTA_RECEPTORA_PREDIAL')),
            ruralPropertyTax: new CuentasCierrePredial($domain('CUENTA_EMISORA_PREDIAL_RURAL'), $domain('CUENTA_RECEPTORA_PREDIAL_RURAL')),
            fireLevy: new CuentasCierrePredial($domain('CUENTA_EMISORA_BOMBERIL'), $domain('CUENTA_RECEPTORA_BOMBERIL')),
        );
    }

    /**
     * Generar / Contabilizar: the balances of the issuing accounts and the
     * lines that move them to the receiving accounts.
     */
    public function transfer(CierrePredialCriteria $criteria): CierrePredialResult
    {
        $settings = $this->settings();
        $lines = [];
        $propertyTaxTotals = self::noTotals();
        $fireLevyTotals = self::noTotals();

        $sections = [
            $this->section($settings->urbanPropertyTax, $criteria, $lines, $propertyTaxTotals),
            $this->section($settings->ruralPropertyTax, $criteria, $lines, $propertyTaxTotals),
            $this->section($settings->fireLevy, $criteria, $lines, $fireLevyTotals),
        ];

        return new CierrePredialResult($sections, $lines, $propertyTaxTotals, $fireLevyTotals);
    }

    /**
     * The balances of one issuing account; adds its lines and amounts to the
     * voucher and to the totals it is shown under.
     *
     * @param  list<CierrePredialLine>  $lines
     * @param  array{debits: float, credits: float, balance: float}  $totals
     */
    private function section(CuentasCierrePredial $accounts, CierrePredialCriteria $criteria, array &$lines, array &$totals): SeccionCierrePredial
    {
        $rows = $this->rows(
            $this->vouchers()
                ->distinct()
                ->select('comprobante_det.cuenta', 'comprobante_det.tercero')
                ->selectRaw('SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits')
                ->whereNotNull('comprobante_det.tercero')
                ->where('comprobante_det.cuenta', $accounts->issuingAccount)
                ->whereBetween('comprobante_cab.fecha', [$criteria->firstDay(), $criteria->lastDay()])
                ->where('comprobante_cab.estado', '1')
                ->where('comprobante_det.tipo_comp', '<>', self::AGGREGATION_VOUCHER_TYPE)
                ->where('comprobante_det.centrocosto', 'like', '%'.$criteria->costCenter.'%')
                ->groupBy('comprobante_det.cuenta', 'comprobante_det.tercero')
                ->orderBy('comprobante_det.cuenta')
                ->orderBy('comprobante_cab.fecha')
                ->orderBy('comprobante_cab.tipo_comp')
                ->orderBy('comprobante_cab.numerotipo')
                ->orderBy('comprobante_det.id_det'),
        );

        $balances = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $debits = (float) $row['debits'];
            $credits = (float) $row['credits'];
            $balance = $debits - $credits;

            $balances[] = new SaldoCierrePredial($account, $this->names->account($account), $thirdParty, $this->names->thirdParty($thirdParty), $debits, $credits, $balance);
            if ($balance < 0) {
                $lines[] = $this->line($accounts->issuingAccount, $thirdParty, abs($balance), 0.0);
                $lines[] = $this->line($accounts->receivingAccount, $thirdParty, 0.0, abs($balance));
            } elseif ($balance > 0) {
                $lines[] = $this->line($accounts->receivingAccount, $thirdParty, abs($balance), 0.0);
                $lines[] = $this->line($accounts->issuingAccount, $thirdParty, 0.0, abs($balance));
            }
            $totals['debits'] += $debits;
            $totals['credits'] += $credits;
            $totals['balance'] += $balance;
        }

        return new SeccionCierrePredial($accounts->issuingAccount, $this->names->account($accounts->issuingAccount), $balances);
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

    private function line(string $account, string $thirdParty, float $debit, float $credit): CierrePredialLine
    {
        return new CierrePredialLine(
            $account,
            mb_substr($thirdParty, 0, self::THIRD_PARTY_LENGTH),
            self::LINE_COST_CENTER,
            self::stored($debit),
            self::stored($credit),
        );
    }

    /**
     * @return array{debits: float, credits: float, balance: float}
     */
    private static function noTotals(): array
    {
        return ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0];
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
