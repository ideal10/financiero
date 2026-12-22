<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Lo que una nómina le liquidó a un contrato por un tipo de pago: el
 * devengado, los aportes del empleador y el rubro con que se liquidó.
 */
final readonly class PagoNomina
{
    /**
     * @param  string  $concept  código del tipo de pago (`humnomina_det.tipopago`)
     * @param  array<string, float>  $contributions  aportes del empleador, con las llaves de ParametrosNominaCdp::CONTRIBUTIONS
     * @param  string  $linkage  vinculación: P permanente, otra temporal
     * @param  string  $salaryType  F funcionamiento, I inversión, otra comercialización
     * @param  string  $paymentType  igual, para los pagos que no son el sueldo
     * @param  string  $contributionType  igual, para los aportes
     */
    public function __construct(
        public string $contractId,
        public string $document,
        public string $employeeName,
        public string $concept,
        public float $earned,
        public array $contributions,
        public string $budgetSection,
        public string $costCenter,
        public string $linkage,
        public string $salaryType,
        public string $paymentType,
        public string $contributionType,
        public string $project,
        public string $program,
        public string $source,
        public string $goal,
    ) {
    }
}
