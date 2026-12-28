<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

/**
 * The fields of a third party the DIAN formats ask for.
 */
final readonly class TerceroReporte
{
    public function __construct(
        public string $documentType,
        public string $document,
        public string $checkDigit,
        public string $firstSurname,
        public string $secondSurname,
        public string $firstName,
        public string $otherNames,
        public string $companyName,
        public string $address,
        public string $department,
        public string $municipality,
    ) {
    }
}
