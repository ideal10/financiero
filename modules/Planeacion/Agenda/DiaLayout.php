<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * The day view of the agenda: the visible hours and where each event goes.
 *
 * Overlapping events share the width of the column: each one takes the
 * first free lane, and every event of a group of overlapping events gets
 * the lane count of its group.
 */
final readonly class DiaLayout
{
    public const int DEFAULT_FIRST_HOUR = 6;

    public const int DEFAULT_LAST_HOUR = 22;

    public const int SLOT_MINUTES = 15;

    /**
     * @param  list<EventoBlock>  $blocks
     */
    public function __construct(
        public int $firstHour,
        public int $lastHour,
        public array $blocks,
    ) {
    }

    /**
     * @param  list<Event>  $events  ordered by start time
     */
    public static function for(array $events): self
    {
        $firstHour = self::DEFAULT_FIRST_HOUR;
        $lastHour = self::DEFAULT_LAST_HOUR;
        foreach ($events as $event) {
            $firstHour = min($firstHour, intdiv($event->startMinutes(), 60));
            $lastHour = max($lastHour, (int) ceil($event->endMinutes() / 60));
        }

        return new self($firstHour, min(24, max($lastHour, $firstHour + 1)), self::blocks($events));
    }

    /**
     * Slots (of SLOT_MINUTES) from the first visible hour to $minutes.
     */
    public function slotOffset(int $minutes): float
    {
        return ($minutes - $this->firstHour * 60) / self::SLOT_MINUTES;
    }

    public function shows(int $minutes): bool
    {
        return $minutes >= $this->firstHour * 60 && $minutes < $this->lastHour * 60;
    }

    /**
     * Minutes since midnight of the first event, or 8:00 when there is none.
     */
    public function firstEventStart(): int
    {
        return $this->blocks === [] ? 8 * 60 : min(array_map(fn (EventoBlock $block): int => $block->start, $this->blocks));
    }

    /**
     * @param  list<Event>  $events
     * @return list<EventoBlock>
     */
    private static function blocks(array $events): array
    {
        $blocks = [];
        $group = [];
        $groupEnd = -1;

        foreach ($events as $event) {
            $start = $event->startMinutes();
            $end = max($start + self::SLOT_MINUTES, $event->endMinutes());

            if ($group !== [] && $start >= $groupEnd) {
                array_push($blocks, ...self::closeGroup($group));
                $group = [];
            }

            $takenLanes = [];
            foreach ($group as $placed) {
                if ($placed['end'] > $start) {
                    $takenLanes[] = $placed['lane'];
                }
            }

            $lane = 0;
            while (in_array($lane, $takenLanes, true)) {
                $lane++;
            }

            $group[] = ['event' => $event, 'start' => $start, 'end' => $end, 'lane' => $lane];
            $groupEnd = max($groupEnd, $end);
        }

        return [...$blocks, ...self::closeGroup($group)];
    }

    /**
     * @param  list<array{event: Event, start: int, end: int, lane: int}>  $group
     * @return list<EventoBlock>
     */
    private static function closeGroup(array $group): array
    {
        $lanes = $group === [] ? 0 : max(array_column($group, 'lane')) + 1;

        return array_map(
            fn (array $placed): EventoBlock => new EventoBlock($placed['event'], $placed['start'], $placed['end'], $placed['lane'], $lanes),
            $group,
        );
    }
}
