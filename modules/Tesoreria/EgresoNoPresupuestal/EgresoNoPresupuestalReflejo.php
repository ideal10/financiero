<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Egreso\FormaPago;

/**
 * El comprobante de un egreso ya guardado con la parametrización de hoy, para
 * Contabilidad > Reflejar (cont-pagotercerosvigant-reflejar.php). Usa el mismo
 * asiento con que se guarda: antes esa pantalla lo calculaba por su lado, con un
 * solo centro de costo y otra cuenta para las retenciones.
 */
final readonly class EgresoNoPresupuestalReflejo
{
    public const string INCOMPLETE = 'El detalle guardado de este egreso no suma su valor (la pantalla anterior no guardaba dos veces el mismo concepto): reflejarlo dejaría incompleto su comprobante. Corrija primero el egreso.';

    public function __construct(private EgresoNoPresupuestalCatalog $catalog)
    {
    }

    /**
     * @return list<ComprobanteLine>
     *
     * @throws InvalidEgresoNoPresupuestal si su detalle está incompleto o algo ya no tiene cuenta
     */
    public function lines(EgresoNoPresupuestalDetail $saved): array
    {
        if (abs($saved->linesTotal() - $saved->value) >= 0.01) {
            throw new InvalidEgresoNoPresupuestal(self::INCOMPLETE);
        }
        $payment = new FormaPago($saved->paymentType, $saved->account, $saved->accountNumber, $saved->document, $saved->mediumId);
        $egreso = new EgresoNoPresupuestal(
            $saved->date,
            $saved->concept,
            $saved->thirdParty,
            $payment,
            $saved->resolution,
            $saved->resolutionDate,
            array_map(static fn (array $line): EgresoLinea => new EgresoLinea($line['kind'], $line['code'], $line['name'], $line['cost_center'], $line['value']), $saved->lines),
            array_map(static fn (array $line): EgresoRetencion => new EgresoRetencion($line['id'], $line['code'], $line['name'], $line['value']), $saved->withholdings),
        );
        $entry = new EgresoNoPresupuestalAsiento($this->catalog);

        return $entry->lines($egreso, $payment, $entry->accounts($egreso));
    }
}
