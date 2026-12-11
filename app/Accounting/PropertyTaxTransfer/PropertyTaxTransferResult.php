<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

/**
 * The transfer as the screen shows it and saves it: the sections of the
 * urban property tax, rural property tax and fire levy, in that order; the
 * voucher lines they give; and the two total rows of the legacy screen, one
 * under both property tax sections and one under the fire levy.
 */
final readonly class PropertyTaxTransferResult
{
    /**
     * @param  list<PropertyTaxTransferSection>  $sections
     * @param  list<PropertyTaxTransferLine>  $lines
     * @param  array{debits: float, credits: float, balance: float}  $propertyTaxTotals
     * @param  array{debits: float, credits: float, balance: float}  $fireLevyTotals
     */
    public function __construct(
        public array $sections,
        public array $lines,
        public array $propertyTaxTotals,
        public array $fireLevyTotals,
    ) {
    }

    /**
     * @return array{sections: list<array<string, mixed>>, lines: list<array<string, mixed>>, property_tax_totals: array{debits: float, credits: float, balance: float}, fire_levy_totals: array{debits: float, credits: float, balance: float}}
     */
    public function toArray(): array
    {
        return [
            'sections' => array_map(fn (PropertyTaxTransferSection $section): array => $section->toArray(), $this->sections),
            'lines' => array_map(fn (PropertyTaxTransferLine $line): array => $line->toArray(), $this->lines),
            'property_tax_totals' => $this->propertyTaxTotals,
            'fire_levy_totals' => $this->fireLevyTotals,
        ];
    }
}
