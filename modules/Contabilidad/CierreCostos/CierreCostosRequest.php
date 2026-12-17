<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use InvalidArgumentException;

/**
 * The Cierre de Costos screen's form as it posts it: vigencia (the fiscal
 * year) and mes (the month, 1 to 12). Both are required, with the message
 * of the legacy screen.
 */
final class CierreCostosRequest
{
    private const string MISSING = 'Debe ingresar Vigencia y Mes Inicial';

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a field is wrong
     */
    public static function criteria(array $input): CierreCostosCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if ($text('vigencia') === '' || $text('mes') === '') {
            throw new InvalidArgumentException(self::MISSING);
        }
        if (preg_match('/^\d{4}$/', $text('vigencia')) !== 1) {
            throw new InvalidArgumentException('La vigencia no es válida.');
        }
        if (preg_match('/^(0?[1-9]|1[0-2])$/', $text('mes')) !== 1) {
            throw new InvalidArgumentException('El mes no es válido.');
        }

        return new CierreCostosCriteria($text('vigencia'), (int) $text('mes'));
    }

    /**
     * The fiscal years the screen offers: the user's fiscal year and the
     * four before it, oldest first, as the legacy select listed them. A user
     * with no fiscal year gets none (the legacy page stopped with a
     * TypeError there).
     *
     * @return list<int>
     */
    public static function fiscalYears(string $userFiscalYear): array
    {
        if (preg_match('/^\d+$/', trim($userFiscalYear)) !== 1) {
            return [];
        }
        $year = (int) trim($userFiscalYear);

        return range($year - 4, $year);
    }
}
