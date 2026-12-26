<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * A certificate that an annual procurement plan entry (PAA) includes the
 * products it lists, as printed by the warehouse.
 */
final readonly class CertificadoPaa
{
    public const string VOIDED = 'N';

    /** The `adm_firma.id` of the document signatures that sign it. */
    public const int SIGNATURE = 6;

    /**
     * @param  string  $date  d/m/Y, as printed
     * @param  string  $issuedOn  Y-m-d, as stored: the date its signers are
     *                            looked up and recorded for
     * @param  list<array{code: string, name: string, entersWarehouse: bool}>  $products
     * @param  string  $complement  the additional information its request asked for
     * @param  string  $planRegisteredOn  d/m/Y
     * @param  string  $planStart  d/m/Y
     * @param  list<string>  $planCodes  all the entry's UNSPSC codes, certified or not
     */
    public function __construct(
        public string $number,
        public string $fiscalYear,
        public string $date,
        public string $issuedOn,
        public string $status,
        public string $planCode,
        public string $planDescription,
        public float $planValue,
        public float $requestedValue,
        public string $procurementMethod,
        public string $fundingSource,
        public string $contractingMonth,
        public string $duration,
        public string $responsible,
        public array $products,
        public string $complement = '',
        public string $planRegisteredOn = '',
        public string $planStart = '',
        public float $planTotal = 0.0,
        public string $futureYears = '',
        public string $futureStatus = '',
        public array $planCodes = [],
    ) {
    }

    public function isVoided(): bool
    {
        return $this->status === self::VOIDED;
    }

    /**
     * What the certificate attests, with the plan entry's description quoted
     * as it was typed.
     */
    public function statement(): string
    {
        return 'Que en el plan anual de adquisiciones municipal con código '.$this->planCode
            .', cuya descripción es "'.trim($this->planDescription).'"'
            .', se encuentran incluidos los servicios y/o elementos que se detallan a continuación.';
    }
}
