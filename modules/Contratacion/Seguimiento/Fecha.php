<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Modules\Contratacion\ReporteContratos\ContratoReportado;

/** Las cuentas con fechas aaaa-mm-dd del seguimiento. */
final class Fecha
{
    /** Los días de una fecha a otra; negativos si la segunda ya pasó. Null si falta una. */
    public static function dias(string $desde, string $hasta): ?int
    {
        $inicio = strtotime($desde.' UTC');
        $final = strtotime($hasta.' UTC');

        return $desde === '' || $hasta === '' || $inicio === false || $final === false ? null : intdiv($final - $inicio, 86400);
    }

    /** aaaa-mm-dd como dd/mm/aaaa. */
    public static function mostrar(string $fecha): string
    {
        return ContratoReportado::mostrar(substr($fecha, 0, 10));
    }
}
