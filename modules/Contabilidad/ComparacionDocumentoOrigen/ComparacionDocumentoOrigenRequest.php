<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComprobanteReportRequest;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The filters of the source document screens as they post them: fecha and
 * fecha2 (Y-m-d; blank takes the legacy default, January 1 of this year and
 * today), cuenta, agrupado (1 for grouped, anything else not) and tipoB (a
 * group of the source; blank takes the first, as the legacy select did).
 */
final class ComparacionDocumentoOrigenRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, ComparacionDocumentoOrigenSource $source, ?DateTimeImmutable $today = null): ComparacionDocumentoOrigenCriteria
    {
        [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($input, $today);
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('La Fecha Inicial no puede ser mayor a la Fecha Final');
        }

        $groups = array_keys($source->groups());
        $group = self::text($input, 'tipoB');
        if ($groups === []) {
            $group = '';
        } elseif ($group === '') {
            $group = (string) $groups[0];
        } elseif (! in_array($group, array_map('strval', $groups), true)) {
            throw new InvalidArgumentException('El tipo no es válido.');
        }

        return new ComparacionDocumentoOrigenCriteria($dateFrom, $dateTo, self::text($input, 'cuenta'), self::text($input, 'agrupado') === '1', $group);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
    }
}
