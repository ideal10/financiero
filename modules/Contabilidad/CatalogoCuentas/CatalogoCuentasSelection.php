<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

/**
 * The "Con auxiliares" catalog of Catálogo de cuentas NICSP › Buscar: every
 * auxiliary account, and every Mayor account with an auxiliary account whose
 * code starts with its own (the same code included). The legacy screen found
 * those with a self-join on `cuenta LIKE CONCAT(mayor.cuenta, '%')`, which
 * compares every account with every other; here the codes that start an
 * auxiliary code are collected once and each Mayor account is looked up.
 *
 * Which accounts are auxiliary is decided over the whole chart, whatever the
 * search filters: a Mayor account shows when it has an auxiliary account
 * below it even if that one is inactive or does not match the filters.
 */
final class CatalogoCuentasSelection
{
    /**
     * @param  list<array{account: array{code: string, name: string, nature: string, type: string, status: string}, auxiliary: bool}>  $rows  the Mayor and auxiliary accounts the filters find, in chart order
     * @param  list<string>  $auxiliaryCodes  the code of every auxiliary account of the chart
     * @return list<array{code: string, name: string, nature: string, type: string, status: string}>
     */
    public static function withAuxiliaries(array $rows, array $auxiliaryCodes): array
    {
        $startsAuxiliary = [];
        foreach ($auxiliaryCodes as $code) {
            for ($length = strlen($code); $length > 0; $length--) {
                $prefix = substr($code, 0, $length);
                if (isset($startsAuxiliary[$prefix])) {
                    break;
                }
                $startsAuxiliary[$prefix] = true;
            }
        }

        $selected = [];
        $seenMayor = [];
        foreach ($rows as ['account' => $account, 'auxiliary' => $isAuxiliary]) {
            if ($isAuxiliary) {
                $selected[] = $account;

                continue;
            }
            if (! isset($startsAuxiliary[$account['code']])) {
                continue;
            }
            $key = self::distinctKey($account);
            if (isset($seenMayor[$key])) {
                continue;
            }
            $seenMayor[$key] = true;
            $selected[] = $account;
        }

        return $selected;
    }

    /**
     * Two identical Mayor rows show once, as SELECT DISTINCT did; the case
     * and the trailing spaces do not count, as in the database collation.
     *
     * @param  array{code: string, name: string, nature: string, type: string, status: string}  $account
     */
    private static function distinctKey(array $account): string
    {
        return implode("\0", array_map(fn (string $value): string => mb_strtolower(rtrim($value)), $account));
    }
}
