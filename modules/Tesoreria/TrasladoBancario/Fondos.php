<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

/**
 * Con qué fondos se hace el traslado, que la tabla guarda en dos columnas
 * (`tipo_pago` y `trasladoSSF`): con situación de fondos; sin situación de
 * fondos, que queda pendiente de devolver; o el que devuelve uno de esos.
 */
enum Fondos: string
{
    case Csf = 'CSF';
    case Ssf = 'SSF';
    case Devolucion = 'DEV';

    public static function fromRow(string $paymentType, string $returns): self
    {
        return match (true) {
            $paymentType === 'SSF' => self::Ssf,
            $returns === 'S' => self::Devolucion,
            default => self::Csf,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Csf => 'CSF',
            self::Ssf => 'SSF',
            self::Devolucion => 'Devuelve un SSF',
        };
    }

    /**
     * Lo que va en `tipo_pago`: el que devuelve un SSF mueve dinero, así que es CSF.
     */
    public function paymentType(): string
    {
        return $this === self::Ssf ? 'SSF' : 'CSF';
    }
}
