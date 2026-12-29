<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

/** Hasta qué día se lee la ejecución en los reportes de Planeación. */
final readonly class FechaCorte
{
    /**
     * La pedida, si existe y está en el periodo; si no, hoy, o el último día de
     * un periodo que no es el actual.
     *
     * @param  string  $corte  lo que llega del formulario
     * @param  string  $desde  Y-m-d, como las demás
     */
    public static function de(string $corte, string $desde, string $hasta, string $hoy): string
    {
        $existe = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $corte, $partes) === 1 && checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
        if ($existe && $corte >= $desde && $corte <= $hasta) {
            return $corte;
        }

        return $hoy >= $desde && $hoy <= $hasta ? $hoy : $hasta;
    }
}
