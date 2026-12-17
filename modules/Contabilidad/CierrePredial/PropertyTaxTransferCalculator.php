<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierrePredial;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Builds the transfer of the Cierre Predial y Bomberil screen with the
 * queries of the legacy page (`cont-cierrepredial.php`), quirks included
 * (see docs/es/cierre-predial.md); each quirk has its own test.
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
final class PropertyTaxTransferCalculator
{
    /** Agregación vouchers, which the legacy page left out. */
    private const int AGGREGATION_VOUCHER_TYPE = 19;

    /** The cost center the legacy page wrote on every line, whatever was chosen. */
    private const string LINE_COST_CENTER = '01';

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
     * The accounts of the three transfers, each the last row the legacy page
     * read.
     */
    public function settings(): PropertyTaxTransferSettings
    {
        $domain = function (string $name): string {
            $rows = Query::select($this->connection, 'SELECT valor_inicial FROM dominios WHERE nombre_dominio = ?', [$name]);

            return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['valor_inicial'];
        };

        return new PropertyTaxTransferSettings(
            urbanPropertyTax: new PropertyTaxTransferAccounts($domain('CUENTA_EMISORA_PREDIAL'), $domain('CUENTA_RECEPTORA_PREDIAL')),
            ruralPropertyTax: new PropertyTaxTransferAccounts($domain('CUENTA_EMISORA_PREDIAL_RURAL'), $domain('CUENTA_RECEPTORA_PREDIAL_RURAL')),
            fireLevy: new PropertyTaxTransferAccounts($domain('CUENTA_EMISORA_BOMBERIL'), $domain('CUENTA_RECEPTORA_BOMBERIL')),
        );
    }

    /**
     * Generar / Contabilizar: the balances of the issuing accounts and the
     * lines that move them to the receiving accounts.
     */
    public function transfer(PropertyTaxTransferCriteria $criteria): PropertyTaxTransferResult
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

        return new PropertyTaxTransferResult($sections, $lines, $propertyTaxTotals, $fireLevyTotals);
    }

    /**
     * The balances of one issuing account; adds its lines and amounts to the
     * voucher and to the totals it is shown under.
     *
     * @param  list<PropertyTaxTransferLine>  $lines
     * @param  array{debits: float, credits: float, balance: float}  $totals
     */
    private function section(PropertyTaxTransferAccounts $accounts, PropertyTaxTransferCriteria $criteria, array &$lines, array &$totals): PropertyTaxTransferSection
    {
        $rows = Query::select(
            $this->connection,
            "SELECT DISTINCT comprobante_det.cuenta, comprobante_det.tercero, SUM(comprobante_det.valdebito) AS debits, SUM(comprobante_det.valcredito) AS credits
               FROM comprobante_cab, comprobante_det
              WHERE comprobante_det.tercero IS NOT NULL
                AND comprobante_det.cuenta = ?
                AND comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'
                AND comprobante_det.tipo_comp <> ?
                AND comprobante_det.centrocosto LIKE ?
              GROUP BY comprobante_det.cuenta, comprobante_det.tercero
              ORDER BY comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            [$accounts->issuingAccount, $criteria->firstDay(), $criteria->lastDay(), self::AGGREGATION_VOUCHER_TYPE, '%'.$criteria->costCenter.'%'],
        );

        $balances = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $thirdParty = (string) $row['tercero'];
            $debits = (float) $row['debits'];
            $credits = (float) $row['credits'];
            $balance = $debits - $credits;

            $balances[] = new PropertyTaxTransferBalance($account, $this->names->account($account), $thirdParty, $this->names->thirdParty($thirdParty), $debits, $credits, $balance);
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

        return new PropertyTaxTransferSection($accounts->issuingAccount, $this->names->account($accounts->issuingAccount), $balances);
    }

    private function line(string $account, string $thirdParty, float $debit, float $credit): PropertyTaxTransferLine
    {
        return new PropertyTaxTransferLine(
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
