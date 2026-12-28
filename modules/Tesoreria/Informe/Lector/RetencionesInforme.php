<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionRetenciones\ConceptoDeclarado;
use Modules\Tesoreria\DeclaracionRetenciones\ConsultaDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\DeclaracionCatalog;
use Modules\Tesoreria\DeclaracionRetenciones\InvalidDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\Movimiento;
use Modules\Tesoreria\DeclaracionRetenciones\MovimientosDeclarados;
use Modules\Tesoreria\DeclaracionRetenciones\MovimientosReader;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\InvalidInforme;
use Modules\Tesoreria\PagoTerceros\ConceptoPago;

/**
 * Las retenciones de los informes general y detallado. Son las mismas de la
 * declaración de retenciones: los tres informes suman igual.
 */
final readonly class RetencionesInforme
{
    public const array DESTINATIONS = [...ConceptoPago::DESTINATIONS, ConceptoDeclarado::NO_DESTINATION => 'Otros'];

    public const array STATUSES = ['todas' => 'Pagadas y por pagar', 'pagadas' => 'Con egreso', 'por-pagar' => 'Sin egreso'];

    public function __construct(private FuentesInforme $sources)
    {
    }

    /**
     * @throws InvalidInforme si no hay retenciones de ese destino
     */
    public function read(ConsultaInforme $request): MovimientosDeclarados
    {
        try {
            $found = (new MovimientosReader($this->sources->connection, new DeclaracionCatalog($this->sources->connection)))->read(new ConsultaDeclaracion(
                $request->from,
                $request->until,
                $request->type,
                ConceptoDeclarado::WITHHOLDING,
                $request->concept === '' ? [] : [$request->concept],
            ));
        } catch (InvalidDeclaracion) {
            throw new InvalidInforme('Esa retención no existe, está inactiva o no es de ese destino.');
        }
        $this->sources->loadNames(array_column($found->movements, 'thirdParty'));

        return new MovimientosDeclarados($found->concepts, array_values(array_filter($found->movements, fn (Movimiento $movement): bool => ($request->status === 'todas' || $movement->account->isPending() === ($request->status === 'por-pagar'))
            && ($request->thirdParty === '' || $request->thirdParty === $movement->thirdParty)
            && $request->hasText($movement->number, $movement->thirdParty, $this->sources->name($movement->thirdParty), $movement->detail))));
    }
}
