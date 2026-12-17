<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use Modules\Contabilidad\BalancePrueba\BalancePruebaRequest;
use InvalidArgumentException;

/**
 * The Balance de prueba por tercero screen's filters as it posts them:
 * nivel, fecha and fecha2 (Y-m-d), cuenta1 and cuenta2, and centros (cost
 * center codes). They are read and checked as the trial balance reads its
 * own; the legacy screen had no Cierre, Sin reversión, Agregado or Externo,
 * so those are never read.
 */
final class BalancePruebaTercerosRequest
{
    private const array FILTERS = ['nivel', 'fecha', 'fecha2', 'cuenta1', 'cuenta2', 'centros'];

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): BalancePruebaCriteria
    {
        return BalancePruebaRequest::fromInput(array_intersect_key($input, array_flip(self::FILTERS)))->criteria;
    }
}
