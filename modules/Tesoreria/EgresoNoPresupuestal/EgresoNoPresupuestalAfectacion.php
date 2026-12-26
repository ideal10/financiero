<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;

/**
 * Los rubros de ingresos que afecta un egreso no presupuestal por las
 * retenciones que se practican al pagar (`pptoretencionotrosegresos`). No
 * escribe nada.
 *
 * Es la regla del egreso con orden de pago: una retención propia es ingreso de
 * la entidad y se reparte entre los rubros de su parametrización según sus
 * porcentajes; una de terceros no afecta el presupuesto. Va al centavo, como
 * el comprobante. Lo que se paga tampoco lo afecta: es dinero de otros.
 */
final readonly class EgresoNoPresupuestalAfectacion
{
    /** Como los demás recaudos por retenciones, aunque se pague sin situación de fondos. */
    public const string MEDIUM = 'CSF';

    /** Vigencia actual. */
    public const string EXPENSE_VALIDITY = '1';

    public function __construct(private EgresoNoPresupuestalCatalog $catalog)
    {
    }

    /**
     * @return list<array{account: string, source: string, section: string, classifier: string, medium: string, expenseValidity: string, value: float}>
     *
     * @throws InvalidEgresoNoPresupuestal si a una retención le falta algo para afectar el presupuesto
     */
    public function rows(EgresoNoPresupuestal $egreso): array
    {
        $rows = [];
        foreach ($egreso->withholdings as $withholding) {
            $definition = $this->catalog->withholding($withholding->id);
            if ($definition === null || $definition->isForThirdParties()) {
                continue;
            }
            $this->assertUsable($definition);
            foreach (Reparto::inCents($withholding->value, $definition->percentages(), 100.0) as $index => $share) {
                if ($share <= 0) {
                    continue;
                }
                $line = $definition->lines[$index];
                $rows[] = [
                    'account' => $line->account,
                    'source' => $line->source,
                    'section' => $line->section,
                    'classifier' => $line->classifierAccount,
                    'medium' => self::MEDIUM,
                    'expenseValidity' => self::EXPENSE_VALIDITY,
                    'value' => $share,
                ];
            }
        }

        return $rows;
    }

    /**
     * Los conceptos contables los revisa el asiento, con la cuenta vigente.
     *
     * @throws InvalidEgresoNoPresupuestal
     */
    private function assertUsable(RetencionDefinicion $definition): void
    {
        try {
            $this->catalog->withholdingCheck()->assertUsable([$definition], checksConcepts: false);
        } catch (InvalidRetencionPago $e) {
            throw new InvalidEgresoNoPresupuestal($e->getMessage(), previous: $e);
        }
    }
}
