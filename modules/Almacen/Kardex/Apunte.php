<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * De dónde sale un movimiento que se va a escribir.
 */
final readonly class Apunte
{
    public const string NORMAL = 'normal';

    public const string REVERSION = 'reversion';

    /** Corrige el costo de una salida que se hizo sin existencia; no mueve unidades. */
    public const string REGULARIZACION = 'regularizacion';

    /**
     * @param  int|null  $revierte  el movimiento que revierte
     * @param  int|null  $origen  el movimiento que devuelve una devolución
     */
    public function __construct(public int $documento, public ?int $linea, public string $fecha, public string $clase = self::NORMAL, public ?int $revierte = null, public ?int $origen = null)
    {
    }
}
