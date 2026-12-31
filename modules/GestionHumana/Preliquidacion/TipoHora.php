<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/**
 * Las horas que se pagan aparte del sueldo y por cuánto se multiplica cada una
 * (Decreto 1042 de 1978, artículos 34 a 40). El valor de cada caso es el nombre
 * que le da la pantalla.
 *
 * Una hora extra no está en el sueldo: se paga completa con su recargo. Una con
 * recargo nocturno sí está: solo se paga el 35 %. El dominical trabajado se paga
 * doble además del sueldo del mes.
 */
enum TipoHora: string
{
    case ExtraDiurna = 'ordinaria_diurna';
    case ExtraNocturna = 'ordinaria_nocturna';
    case ExtraDominicalDiurna = 'dominical_diurna';
    case ExtraDominicalNocturna = 'dominical_nocturna';
    case RecargoNocturno = 'recargo_nocturno';
    case RecargoDominicalDiurno = 'recargo_dominical_diurno';
    case RecargoDominicalNocturno = 'recargo_dominical_nocturno';

    public function factor(): float
    {
        return match ($this) {
            self::ExtraDiurna => 1.25,
            self::ExtraNocturna => 1.75,
            self::ExtraDominicalDiurna => 2.0,
            self::ExtraDominicalNocturna => 2.5,
            self::RecargoNocturno => 0.35,
            self::RecargoDominicalDiurno => 2.0,
            self::RecargoDominicalNocturno => 2.35,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::ExtraDiurna => 'Extra diurna',
            self::ExtraNocturna => 'Extra nocturna',
            self::ExtraDominicalDiurna => 'Extra dominical diurna',
            self::ExtraDominicalNocturna => 'Extra dominical nocturna',
            self::RecargoNocturno => 'Recargo nocturno',
            self::RecargoDominicalDiurno => 'Dominical diurno',
            self::RecargoDominicalNocturno => 'Dominical nocturno',
        };
    }

    public function esRecargo(): bool
    {
        return match ($this) {
            self::RecargoNocturno, self::RecargoDominicalDiurno, self::RecargoDominicalNocturno => true,
            default => false,
        };
    }

    /** La columna de `hum_novedadextras` con las horas. */
    public function columna(): string
    {
        return match ($this) {
            self::ExtraDiurna => 'ord_diurna',
            self::ExtraNocturna => 'ord_nocturna',
            self::ExtraDominicalDiurna => 'dom_diurna',
            self::ExtraDominicalNocturna => 'dom_nocturna',
            self::RecargoNocturno => 'rec_nocturna',
            self::RecargoDominicalDiurno => 'rec_dom_diurna',
            self::RecargoDominicalNocturno => 'rec_dom_nocturna',
        };
    }
}
