<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

/**
 * The property tax chart of Cubarral: which concepts each income code has,
 * and the accounts and rubros of each concept.
 */
final class CubarralChart
{
    public const string URBAN = '010001000009001';

    public const string RURAL = '000100010001000';

    /** Rows of `conceptoscontables_det` (modulo 4, tipo PR): concept => [[account, is_debit, is_credit], ...]. */
    public const array ACCOUNTS = [
        '20' => [['130507001', true, false], ['410507001', false, true]],
        '21' => [['130507002', true, false], ['410507002', false, true]],
        '22' => [['130507003', true, false], ['410507003', false, true]],
        '23' => [['130507004', true, false], ['410507004', false, true]],
        '24' => [['240719001', false, true], ['240719001', true, false]],
        '25' => [['240719003', true, false], ['240719003', false, true]],
        '26' => [['130562001', true, false], ['410562001', false, true]],
        '27' => [['410562002', false, true], ['130562002', true, false]],
        '28' => [['130507001', true, false], ['410507002', false, true]],
        '29' => [['240719002', false, true], ['240719002', true, false]],
        '30' => [['138435002', true, false], ['411003002', false, true]],
        '31' => [['419510001', false, true]],
        '34' => [['130545001', true, false], ['410545001', false, true]],
        '35' => [['131190001', true, false], ['411090001', false, true]],
    ];

    /** Budget account and source of each concept in `tesoingresos_predial_det`. */
    private const array BUDGET = [
        '20' => ['1.1.01.01.200.01', '1.2.1.0.00'],
        '22' => ['1.1.01.01.200.01', '1.2.1.0.00'],
        '21' => ['1.1.01.01.200.02', '1.2.1.0.00'],
        '23' => ['1.1.01.01.200.02', '1.2.1.0.00'],
        '24' => ['1.1.01.01.014.01', '1.2.3.1.01'],
        '25' => ['1.1.01.01.014.02', '1.2.3.1.01'],
        '26' => ['1.1.01.02.212', '1.2.3.1.14'],
        '27' => ['1.1.01.02.212', '1.2.3.1.14'],
        '28' => ['1.1.02.03.002', '1.2.1.0.00'],
        '29' => ['1.1.02.03.002', '1.2.1.0.00'],
        '30' => ['1.1.02.03.002', '1.2.1.0.00'],
        '31' => ['', ''],
        '32' => ['', ''],
        '33' => ['', ''],
        '34' => ['1.1.01.02.211', '1.2.3.1.05'],
        '35' => ['1.1.02.02.015', '1.2.1.0.00'],
    ];

    /** Concepts of each income code: property tax, environmental and fire department vary, the rest are shared. */
    private const array CONCEPTS_BY_INCOME_CODE = [
        '01' => ['20', '24', '26'],
        '02' => ['22', '24', '26'],
        '03' => ['21', '25', '27'],
        '04' => ['23', '25', '27'],
    ];

    /**
     * As ContabilizacionReciboCaja::incomeConcepts() reads them.
     *
     * @return list<array{concept: string, budget_account: string, source: string}>
     */
    public static function incomeConcepts(string $incomeCode): array
    {
        $concepts = [...self::CONCEPTS_BY_INCOME_CODE[$incomeCode], '28', '29', '30', '31', '32', '33', '34', '35'];
        sort($concepts);

        return array_map(static fn (string $concept): array => [
            'concept' => $concept,
            'budget_account' => self::BUDGET[$concept][0],
            'source' => self::BUDGET[$concept][1],
        ], $concepts);
    }

    /**
     * As ContabilizacionReciboCaja::conceptAccounts() reads them.
     *
     * @param  array<array-key, list<array{string, bool, bool}>>  $accounts
     * @return list<array{account: string, is_debit: bool, is_credit: bool}>
     */
    public static function conceptAccounts(string $concept, array $accounts = self::ACCOUNTS): array
    {
        return array_map(static fn (array $row): array => ['account' => $row[0], 'is_debit' => $row[1], 'is_credit' => $row[2]], $accounts[$concept] ?? []);
    }
}
