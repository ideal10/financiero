<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * One value of a `dominios` catalog: its label and, for priorities, the
 * color the agenda paints it with.
 */
final readonly class ValorDominio
{
    public function __construct(
        public string $label,
        public string $color = '',
    ) {
    }
}
