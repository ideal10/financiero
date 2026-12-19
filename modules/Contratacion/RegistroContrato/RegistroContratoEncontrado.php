<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * A row of the contract registration search.
 */
final readonly class RegistroContratoEncontrado
{
    public function __construct(
        public int $id,
        public string $fiscalYear,
        public int $number,
        public string $principalNumber,
        public string $date,
        public int $cdp,
        public string $contractNumber,
        public string $actNumber,
        public string $secopCode,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $purpose,
        public float $value,
        public string $status,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
