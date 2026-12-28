<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

/**
 * Para qué sirve un medio de pago. Cada uso tiene su propia tabla y sus
 * propios números: hay un medio 1 de Tesorería y otro 1 de Nómina.
 */
enum UsoMedio: string
{
    case Tesoreria = 'T';
    case Nomina = 'N';

    public function table(): string
    {
        return match ($this) {
            self::Tesoreria => 'tesomediodepago',
            self::Nomina => 'tesomediodepagossf',
        };
    }

    /** `tipo` en las dos tablas: O (Tesorería) o N (Nómina). */
    public function storedType(): string
    {
        return $this === self::Tesoreria ? 'O' : 'N';
    }

    public function label(): string
    {
        return $this === self::Tesoreria ? 'Tesorería' : 'Nómina';
    }

    /** Un recaudo guarda el NIT del tercero del medio; un descuento de nómina es de la entidad. */
    public function hasThirdParty(): bool
    {
        return $this === self::Tesoreria;
    }
}
