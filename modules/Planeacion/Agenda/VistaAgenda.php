<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * The calendar views of the agenda and the days each one shows.
 */
enum VistaAgenda: string
{
    case Month = 'mes';
    case Week = 'semana';
    case Day = 'dia';

    /**
     * The first and last day shown: whole weeks from Monday in the month.
     *
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    public function range(DateTimeImmutable $selected): array
    {
        $monday = $selected->modify('-'.((int) $selected->format('N') - 1).' days');

        return match ($this) {
            self::Month => [(new MesGrid($selected))->start, (new MesGrid($selected))->end],
            self::Week => [$monday, $monday->modify('+6 days')],
            self::Day => [$selected, $selected],
        };
    }

    /** The day the arrows go to, one period before (-1) or after (1). */
    public function move(DateTimeImmutable $selected, int $periods): string
    {
        return match ($this) {
            self::Month => (new MesGrid($selected))->sameDayIn($periods),
            self::Week => $selected->modify(sprintf('%+d weeks', $periods))->format('Y-m-d'),
            self::Day => $selected->modify(sprintf('%+d days', $periods))->format('Y-m-d'),
        };
    }
}
