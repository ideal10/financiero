<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

use InvalidArgumentException;

/**
 * What the Razonabilidad Saldos Finales report covers, as its screen asks for
 * it.
 */
final readonly class BalanceReasonablenessCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $costCenter  a `centrocosto.id_cc`; blank for every cost center
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $costCenter = '',
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
        if ($costCenter !== '' && preg_match('/^[A-Za-z0-9]{1,2}$/', $costCenter) !== 1) {
            throw new InvalidArgumentException("Not a cost center code: {$costCenter}");
        }
    }
}
