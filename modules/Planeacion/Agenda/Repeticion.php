<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * How often a new event repeats. Each repetition is saved as an event of its
 * own, so it is done, moved or deleted without the others.
 */
enum Repeticion: string
{
    case Never = '';
    case Weekly = 'semanal';
    case Monthly = 'mensual';
    case Yearly = 'anual';

    /** The most events one series saves. */
    public const int MAX_EVENTS = 120;

    /**
     * @return array<string, string> code => label
     */
    public static function labels(): array
    {
        return ['' => 'No se repite', 'semanal' => 'Cada semana', 'mensual' => 'Cada mes', 'anual' => 'Cada año'];
    }

    /**
     * The dates from $date to $until. A month without that day takes its
     * last one: the 31st, then 28 February, then again 31 March.
     *
     * @param  string  $date  Y-m-d
     * @param  string  $until  Y-m-d, inclusive; not read when it never repeats
     * @return list<string>
     *
     * @throws InvalidAgendaInput when there are more than MAX_EVENTS
     */
    public function dates(string $date, string $until): array
    {
        if ($this === self::Never) {
            return [$date];
        }

        $first = new DateTimeImmutable($date);
        $dates = [];
        for ($index = 0; ($next = $this->nth($first, $index)) <= $until; $index++) {
            if ($index === self::MAX_EVENTS) {
                throw new InvalidAgendaInput('La repetición admite máximo '.self::MAX_EVENTS.' eventos. Acorte la fecha hasta la que se repite.');
            }
            $dates[] = $next;
        }

        return $dates;
    }

    private function nth(DateTimeImmutable $first, int $index): string
    {
        return match ($this) {
            self::Weekly => $first->modify("+{$index} weeks")->format('Y-m-d'),
            self::Yearly => (new MesGrid($first))->sameDayIn($index * 12),
            default => (new MesGrid($first))->sameDayIn($index),
        };
    }
}
