<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * A 201 RP header as the search lists it.
 */
final readonly class RpEncontrado
{
    /**
     * @param  string  $date  d/m/Y, as the legacy query formatted it
     * @param  string  $thirdPartyName  the company name, else the names joined as the legacy query did
     * @param  float  $value  the header's value, rounded to 2 decimals
     */
    public function __construct(
        public string $fiscalYear,
        public int $number,
        public int $cdp,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $status,
        public string $purpose,
    ) {
    }


    /**
     * @return array{fiscalYear: string, number: int, cdp: int, date: string, thirdParty: string, thirdPartyName: string, value: float, status: string, purpose: string}
     */
    public function toArray(): array
    {
        return [
            'fiscalYear' => $this->fiscalYear, 'number' => $this->number, 'cdp' => $this->cdp, 'date' => $this->date,
            'thirdParty' => $this->thirdParty, 'thirdPartyName' => $this->thirdPartyName, 'value' => $this->value,
            'status' => $this->status, 'purpose' => $this->purpose,
        ];
    }
}
