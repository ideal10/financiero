<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

/**
 * What the code of a new account says about it, as the legacy screen
 * (cont-cuentasaddnicsp.php) decided it: the code must have the length of an
 * active level, the account of the level above must exist (except on the
 * first level), the classes 2, 3 and 4 are credit accounts and the others
 * debit ones, and only the codes of the longest active level are auxiliary
 * (the legacy screen also counted the inactive levels, so a longer inactive
 * level left no code auxiliary).
 */
final class CuentaNuevaRules
{
    /**
     * @param  list<NivelCuenta>  $levels  every level of the chart, active or not
     * @param  callable(string): bool  $exists  whether an account with that code exists
     * @return array{nature: string, type: string, parent: string}
     *
     * @throws InvalidCuenta when the code cannot be a new account
     */
    public static function classify(string $code, array $levels, callable $exists): array
    {
        if ($code === '') {
            throw new InvalidCuenta('Digite el número de la cuenta contable');
        }
        if (! ctype_digit($code)) {
            throw new InvalidCuenta('El número de la cuenta contable solo puede tener dígitos');
        }
        if ($exists($code)) {
            throw new InvalidCuenta('Esta cuenta contable ya ha sido creada');
        }

        $length = strlen($code);
        $level = null;
        foreach ($levels as $candidate) {
            if ($candidate->isActive && $candidate->positions === $length) {
                $level = $candidate;
                break;
            }
        }
        if ($level === null) {
            throw new InvalidCuenta('La cantidad de digitos no concuerda para una cuenta contable');
        }

        $parent = substr($code, 0, max(0, $length - $level->digits));
        if ($parent !== '' && ! $exists($parent)) {
            throw new InvalidCuenta('No tiene una cuenta mayor creada');
        }

        $longest = max(array_map(
            fn (NivelCuenta $candidate): int => $candidate->positions,
            array_filter($levels, fn (NivelCuenta $candidate): bool => $candidate->isActive),
        ));

        return [
            'nature' => in_array($code[0], ['2', '3', '4'], true) ? CatalogoCuentasEditor::CREDIT : CatalogoCuentasEditor::DEBIT,
            'type' => $length === $longest ? CatalogoCuentasEditor::AUXILIARY : CatalogoCuentasEditor::MAYOR,
            'parent' => $parent,
        ];
    }
}
