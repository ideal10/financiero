<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/** Una línea del comprobante y el empleado que la causa: cada empleado se aprueba con el suyo. */
final readonly class LineaAsiento
{
    public function __construct(public string $empleado, public ComprobanteLine $linea)
    {
    }

    /**
     * @param  list<self>  $asiento
     * @return list<ComprobanteLine>  las de un empleado, o todas con null
     */
    public static function de(array $asiento, ?string $empleado = null): array
    {
        return array_values(array_map(
            static fn (self $una): ComprobanteLine => $una->linea,
            array_filter($asiento, static fn (self $una): bool => $empleado === null || $una->empleado === $empleado),
        ));
    }
}
