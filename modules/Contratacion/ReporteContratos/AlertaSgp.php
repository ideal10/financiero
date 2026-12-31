<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * Lo que conviene revisar de un contrato que se paga con el SGP. Avisan; no
 * cambian ninguna cifra ni dicen que algo esté mal.
 */
enum AlertaSgp: string
{
    case VariasParticipaciones = 'Varias participaciones';
    case OtrasFuentes = 'También con otras fuentes';
    case SaldoAlTerminar = 'Terminado con saldo del SGP';

    public function explicacion(): string
    {
        return match ($this) {
            self::VariasParticipaciones => 'Se paga con más de una participación. Cada una tiene su destinación (Ley 715 de 2001 y Ley 1176 de 2007): revise que el objeto corresponda a todas.',
            self::OtrasFuentes => 'También se paga con fuentes que no son del SGP: revise de cuál sale cada pago.',
            self::SaldoAlTerminar => 'El plazo terminó y queda SGP comprometido sin ejecutar.',
        };
    }
}
