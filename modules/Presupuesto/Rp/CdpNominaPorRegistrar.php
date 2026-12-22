<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * Un CDP de nómina de empleados con saldo, y la nómina que certifica.
 */
final readonly class CdpNominaPorRegistrar
{
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $requestedBy,
        public string $purpose,
        public int $payrollId,
        public float $balance,
    ) {
    }

    /**
     * @return array<string, int|float|string>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
