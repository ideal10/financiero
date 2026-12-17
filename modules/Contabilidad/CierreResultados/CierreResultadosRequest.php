<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

use InvalidArgumentException;

/**
 * The Cierre de Resultados screen's form as it posts it: vigencia (the
 * fiscal year) and cc (the cost center code). Both are required, with the
 * messages of the legacy screen.
 */
final class CierreResultadosRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a field is wrong
     */
    public static function criteria(array $input): CierreResultadosCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if ($text('vigencia') === '') {
            throw new InvalidArgumentException('Debe ingresar Vigencia');
        }
        if (preg_match('/^\d{4}$/', $text('vigencia')) !== 1) {
            throw new InvalidArgumentException('La vigencia no es válida.');
        }
        if ($text('cc') === '') {
            throw new InvalidArgumentException('Debe ingresar centro de costo');
        }
        if (preg_match('/^[A-Za-z0-9]{1,4}$/', $text('cc')) !== 1) {
            throw new InvalidArgumentException('El centro de costo no es válido.');
        }

        return new CierreResultadosCriteria($text('vigencia'), $text('cc'));
    }

    /**
     * The fiscal years the screen offers: the user's fiscal year and the
     * five before it, oldest first, as the legacy select listed them. A user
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

        return range($year - 5, $year);
    }
}
