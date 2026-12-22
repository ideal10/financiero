<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * One value of a `dominios` catalog: its label and, for priorities, the
 * color the agenda paints it with. An inactive one is not offered to new
 * events.
 */
final readonly class ValorDominio
{
    public function __construct(
        public string $label,
        public string $color = '',
        public bool $active = true,
    ) {
    }
}
