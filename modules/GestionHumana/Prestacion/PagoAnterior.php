<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

/** Un pago de un contrato en una preliquidación activa. */
final readonly class PagoAnterior
{
    /** @param  string  $variable  código de `ccpethumvariables` */
    public function __construct(public int $preliquidacion, public string $variable, public Mes $mes, public float $valor)
    {
    }
}
