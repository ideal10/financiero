<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * Where an event sits in the day view: its span in minutes since midnight
 * and the lane it takes among the $lanes of its group of overlapping events.
 */
final readonly class EventoBlock
{
    public function __construct(
        public Evento $event,
        public int $start,
        public int $end,
        public int $lane,
        public int $lanes,
    ) {
    }
}
