<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use InvalidArgumentException;

/**
 * The Libro diario screen's filters as it posts them, with the legacy field
 * names: anio, periodo1 (the month), orden (an ORDENA_LIBROS code) and
 * resumido ("1" when on).
 */
final class GeneralJournalRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): GeneralJournalCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if (preg_match('/^\d{1,2}$/', $text('periodo1')) !== 1 || (int) $text('periodo1') < 1 || (int) $text('periodo1') > 12) {
            throw new InvalidArgumentException('Seleccione el mes.');
        }
        if (preg_match('/^\d{4}$/', $text('anio')) !== 1) {
            throw new InvalidArgumentException('Seleccione el año.');
        }
        $order = preg_match('/^\d+$/', $text('orden')) === 1 ? GeneralJournalOrder::tryFrom((int) $text('orden')) : null;
        if ($order === null) {
            throw new InvalidArgumentException('Seleccione el orden.');
        }

        return new GeneralJournalCriteria((int) $text('anio'), (int) $text('periodo1'), $order, $text('resumido') === '1');
    }
}
