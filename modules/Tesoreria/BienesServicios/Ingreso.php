<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * Un recaudo de bienes y servicios completo, listo para contabilizar: lo que
 * eligió la persona (NuevoIngreso) más lo que se lee de su liquidación.
 * IngresoRecorder lo arma, lo muestra antes de guardar y lo guarda.
 */
final readonly class Ingreso
{
    public const string CASH = 'caja';

    public const string BANK = 'banco';

    /**
     * @param  string  $account  la cuenta contable de la caja o del banco en que entró el dinero
     * @param  float  $value  el total de la liquidación, sin IVA
     * @param  list<IngresoLine>  $lines
     * @param  list<RetencionIngreso>  $withholdings  las de la liquidación y las agregadas
     * @param  float  $vatWithheld  lo que la liquidación retuvo sobre el IVA
     * @param  float  $generalWithheld  las demás retenciones de la liquidación
     */
    public function __construct(
        public string $date,
        public string $mode,
        public string $account,
        public int $settlement,
        public string $concept,
        public string $thirdParty,
        public float $value,
        public array $lines,
        public array $withholdings,
        public float $vatWithheld,
        public float $generalWithheld,
    ) {
    }

    /**
     * El año de la fecha.
     */
    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * Todas las retenciones: las de la liquidación y las agregadas.
     */
    public function withheldTotal(): float
    {
        return array_sum(array_map(static fn (RetencionIngreso $withholding): float => $withholding->value, $this->withholdings));
    }

    /**
     * Solo las agregadas en el recaudo.
     */
    public function addedWithheld(): float
    {
        return array_sum(array_map(static fn (RetencionIngreso $withholding): float => $withholding->isFromSettlement() ? 0.0 : $withholding->value, $this->withholdings));
    }

    /**
     * Lo que entra: el valor menos las retenciones más el IVA.
     */
    public function netValue(float $vatTotal): float
    {
        return $this->value - $this->withheldTotal() + $vatTotal;
    }
}
