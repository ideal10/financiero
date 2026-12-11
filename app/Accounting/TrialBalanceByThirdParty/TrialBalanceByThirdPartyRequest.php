<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalanceByThirdParty;

use App\Accounting\TrialBalance\TrialBalanceCriteria;
use App\Accounting\TrialBalance\TrialBalanceRequest;
use InvalidArgumentException;

/**
 * The Balance de prueba por tercero screen's filters as it posts them:
 * nivel, fecha and fecha2 (Y-m-d), cuenta1 and cuenta2, and centros (cost
 * center codes). They are read and checked as the trial balance reads its
 * own; the legacy screen had no Cierre, Sin reversión, Agregado or Externo,
 * so those are never read.
 */
final class TrialBalanceByThirdPartyRequest
{
    private const array FILTERS = ['nivel', 'fecha', 'fecha2', 'cuenta1', 'cuenta2', 'centros'];

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): TrialBalanceCriteria
    {
        return TrialBalanceRequest::fromInput(array_intersect_key($input, array_flip(self::FILTERS)))->criteria;
    }
}
