<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

/**
 * What an agreement charges for a fiscal year, in whole pesos, as AMS splits
 * its account statement (`year_amounts`): the same pesos it gives the invoice
 * that settles the year. The cents of the assessment are never used, because
 * each cut or rounded on its own no longer adds up.
 *
 * The administrative charge of the statement is not part of an agreement.
 */
final readonly class VigenciaAcuerdo
{
    /**
     * @param  string  $rate  per mille
     * @param  int  $property  before the incentive discount
     */
    private function __construct(
        public int $fiscalYear,
        public string $rate,
        public int $daysOfDelay,
        public int $property,
        public int $incentiveDiscount,
        public int $propertyInterest,
        public int $propertyInterestDiscount,
        public int $fireDepartment,
        public int $fireDepartmentInterest,
        public int $environmental,
        public int $environmentalInterest,
        public int $streetLighting,
        public int $total,
    ) {
    }

    /**
     * @param  array<string, int|string|null>  $row  of `year_amounts`
     * @param  int  $daysOfDelay  of its assessment
     *
     * @throws InvalidAcuerdo when it is not in whole pesos
     */
    public static function fromAms(array $row, int $daysOfDelay): self
    {
        $pesos = static fn (string $field): int => ctype_digit((string) ($row[$field] ?? ''))
            ? (int) $row[$field]
            : throw new InvalidAcuerdo('AMS no envió los valores de las vigencias en pesos enteros.');

        return new self(
            (int) ($row['fiscal_year'] ?? 0),
            (string) ($row['rate_per_mille'] ?? '0'),
            $daysOfDelay,
            $pesos('property') + $pesos('incentive_discount'),
            $pesos('incentive_discount'),
            $pesos('property_interest'),
            $pesos('property_interest_discount'),
            $pesos('fire_department'),
            $pesos('fire_department_interest'),
            $pesos('environmental'),
            $pesos('environmental_interest'),
            $pesos('street_lighting'),
            $pesos('total') - $pesos('administrative_charge'),
        );
    }
}
