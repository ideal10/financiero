<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use InvalidArgumentException;

/**
 * The filters of the source document screens: the movements of one account
 * dated between both days, inclusive, one row per voucher (grouped) or per
 * voucher and third party (not grouped), of the voucher types of a group.
 */
final readonly class ComparacionDocumentoOrigenCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $group  the Tipo filter (a key of SourceDocumentSource::groups()), blank for the payroll screens
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $account,
        public bool $grouped = false,
        public string $group = '',
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }
}
