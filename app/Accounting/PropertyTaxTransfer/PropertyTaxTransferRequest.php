<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

use InvalidArgumentException;

/**
 * The Cierre Predial y Bomberil screen's form as it posts it: vigencia (the
 * fiscal year) and cc (the cost center code). Both are required, with the
 * message of the legacy screen.
 */
final class PropertyTaxTransferRequest
{
    private const string MISSING_FIELDS = 'Se debe ingresar vigencia y Centro de Costos';

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a field is wrong
     */
    public static function criteria(array $input): PropertyTaxTransferCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if ($text('vigencia') === '' || $text('cc') === '') {
            throw new InvalidArgumentException(self::MISSING_FIELDS);
        }
        if (preg_match('/^\d{4}$/', $text('vigencia')) !== 1) {
            throw new InvalidArgumentException('La vigencia no es válida.');
        }
        if (preg_match('/^[A-Za-z0-9]{1,4}$/', $text('cc')) !== 1) {
            throw new InvalidArgumentException('El centro de costo no es válido.');
        }

        return new PropertyTaxTransferCriteria($text('vigencia'), $text('cc'));
    }

    /**
     * The fiscal years the screen offers: the user's fiscal year and the two
     * before it, oldest first, as the legacy select listed them. A user with
     * no fiscal year gets none (the legacy page stopped with a TypeError
     * there).
     *
     * @return list<int>
     */
    public static function fiscalYears(string $userFiscalYear): array
    {
        if (preg_match('/^\d+$/', trim($userFiscalYear)) !== 1) {
            return [];
        }
        $year = (int) trim($userFiscalYear);

        return range($year - 2, $year);
    }
}
