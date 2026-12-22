<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * How an event is going for the person who looks at it: it is overdue when
 * its end time came and its owner has not marked it as done. For a guest an
 * event that ended is simply over.
 */
enum EstadoEvento: string
{
    case Pending = 'pendiente';
    case Overdue = 'vencido';
    case Done = 'cumplido';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Overdue => 'Vencido',
            self::Done => 'Cumplido',
        };
    }

    /** The suffix of its badge class. */
    public function light(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Overdue => 'danger',
            self::Done => 'success',
        };
    }
}
