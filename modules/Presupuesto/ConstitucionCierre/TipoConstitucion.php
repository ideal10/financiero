<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

/**
 * Lo que se constituye al cierre de la vigencia (`ccpet_cierre_constitucion.
 * tipo`), según el artículo 89 del Decreto 111 de 1996 y el 2.8.1.7.3.1 del
 * Decreto 1068 de 2015:
 *
 * - reservas: los compromisos legalmente contraídos sin cumplir a 31 de
 *   diciembre (compromisos menos obligaciones);
 * - cuentas por pagar: las obligaciones por bienes y servicios recibidos y
 *   por anticipos pactados, sin pagar (obligaciones menos pagos).
 */
enum TipoConstitucion: string
{
    case CuentasPorPagar = 'C';
    case Reservas = 'R';

    public function titulo(): string
    {
        return match ($this) {
            self::CuentasPorPagar => 'Constitución de cuentas por pagar',
            self::Reservas => 'Constitución de reservas de apropiación',
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::CuentasPorPagar => 'Cuentas por pagar',
            self::Reservas => 'Reservas de apropiación',
        };
    }

    /** El fundamento que se muestra en pantalla y se imprime en el acta. */
    public function fundamento(): string
    {
        return match ($this) {
            self::CuentasPorPagar => 'Obligaciones por bienes y servicios recibidos y por anticipos pactados en los contratos, sin pagar a 31 de diciembre '
                .'(Decreto 111 de 1996, art. 89; Decreto 1068 de 2015, arts. 2.8.1.7.3.1 a 2.8.1.7.3.4).',
            self::Reservas => 'Compromisos legalmente contraídos que desarrollan el objeto de la apropiación y no se cumplieron a 31 de diciembre '
                .'(Decreto 111 de 1996, art. 89; Ley 819 de 2003, art. 8; Decreto 1068 de 2015, arts. 2.8.1.7.3.1 a 2.8.1.7.3.4).',
        };
    }

    /** El cargo que se propone para quien firma con el ordenador del gasto. */
    public function cargoResponsable(): string
    {
        return match ($this) {
            self::CuentasPorPagar => 'Tesorero(a)',
            self::Reservas => 'Jefe de presupuesto',
        };
    }

    /** La reserva es excepcional: cada una se justifica (Ley 819 de 2003, art. 8). */
    public function exigeJustificacion(): bool
    {
        return $this === self::Reservas;
    }

    public function archivo(): string
    {
        return match ($this) {
            self::CuentasPorPagar => 'cuentas-por-pagar',
            self::Reservas => 'reservas-apropiacion',
        };
    }
}
