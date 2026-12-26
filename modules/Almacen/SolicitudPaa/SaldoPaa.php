<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

/**
 * How much of an entry's value in the year is taken: by its certificates and
 * by the certificate requests waiting for approval, which hold their value so
 * two requesters never ask for the same money. A returned request holds
 * nothing until it is sent again.
 */
final readonly class SaldoPaa
{
    /**
     * @param  float  $currentYear  the entry's value in the year
     * @param  float  $certified  its certificates, annulled ones left out
     * @param  float  $pending  its pending certificate requests
     */
    public function __construct(
        public float $currentYear,
        public float $certified,
        public float $pending,
    ) {
    }

    public function committed(): float
    {
        return round($this->certified + $this->pending, 2);
    }

    /**
     * What can still be requested; never negative, although an old entry was
     * certified some cents above its value.
     */
    public function available(): float
    {
        return max(0.0, round($this->currentYear - $this->committed(), 2));
    }

    /**
     * The least the value in the year may be changed to: what is taken, or
     * the present value when it is already below that.
     */
    public function minimum(): float
    {
        return min($this->committed(), round($this->currentYear, 2));
    }

    /**
     * @return array{current_year: float, certified: float, pending: float, available: float, minimum: float}
     */
    public function toArray(): array
    {
        return [
            'current_year' => $this->currentYear,
            'certified' => $this->certified,
            'pending' => $this->pending,
            'available' => $this->available(),
            'minimum' => $this->minimum(),
        ];
    }
}
