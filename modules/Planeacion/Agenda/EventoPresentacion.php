<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * An event with the labels and colors the agenda's screen shows.
 */
final readonly class EventoPresentacion
{
    private const string NO_COLOR = '#00bc7d';

    /**
     * @param  array<array-key, ValorDominio>  $types
     * @param  array<array-key, ValorDominio>  $priorities
     */
    public function __construct(private array $types, private array $priorities, private DateTimeImmutable $now)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function row(Evento $event): array
    {
        $status = $event->status($this->now);
        $priority = $this->priorities[$event->priorityCode] ?? null;

        return [
            'id' => $event->id,
            'date' => $event->date,
            'date_label' => AgendaFormat::shortDate($event->date),
            'start' => substr($event->startTime, 0, 5),
            'end' => substr($event->endTime, 0, 5),
            'start_label' => AgendaFormat::twelveHour($event->startTime),
            'time_label' => AgendaFormat::twelveHour($event->startTime).' – '.AgendaFormat::twelveHour($event->endTime),
            'type' => $event->typeCode,
            'type_label' => $this->types[$event->typeCode]->label ?? 'Evento',
            'priority' => $event->priorityCode,
            'priority_label' => $priority->label ?? '',
            // The catalog is edited by hand in some databases: anything but a color is left out of the style.
            'color' => preg_match('/^#[0-9a-f]{3,8}$/i', $priority->color ?? '') ? $priority->color : self::NO_COLOR,
            'description' => $event->description,
            'place' => $event->place,
            'link' => $event->link,
            'notice' => $event->noticeMinutes === null ? '' : (string) $event->noticeMinutes,
            'notice_label' => $event->noticeMinutes === null ? 'Sin aviso' : AgendaTime::noticeLabel($event->noticeMinutes).($event->noticeEvery === '' ? '' : ", y de nuevo cada {$event->noticeEvery} h"),
            'notice_name' => $event->noticeMinutes === null ? '' : AgendaTime::noticeLabel($event->noticeMinutes),
            'notice_every' => $event->noticeEvery,
            'status' => $status->value,
            'status_label' => $status->label(),
            'light' => $status->light(),
            'own' => $event->isOwn(),
            'answer' => $event->answer?->value ?? '',
            'repeats' => $event->series !== null,
        ];
    }

    /**
     * The days of a view, each with its events placed in the hours.
     *
     * @param  list<Evento>  $events
     * @param  list<array{date: string, title: string, external: bool, code: int}>  $deadlines
     * @return array{first_hour: int, last_hour: int, days: list<array<string, mixed>>}
     */
    public function days(VistaAgenda $view, DateTimeImmutable $selected, array $events, array $deadlines): array
    {
        $layouts = [];
        [$from, $to] = $view->range($selected);
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $layouts[$date] = DiaLayout::for(array_values(array_filter($events, fn (Evento $event): bool => $event->date === $date)));
        }
        $firstHour = min(array_map(fn (DiaLayout $layout): int => $layout->firstHour, $layouts));
        $lastHour = max(array_map(fn (DiaLayout $layout): int => $layout->lastHour, $layouts));
        $minutes = ($lastHour - $firstHour) * 60;

        $days = [];
        foreach ($layouts as $date => $layout) {
            $day = new DateTimeImmutable($date);
            $days[] = [
                'date' => $date,
                'number' => (int) $day->format('j'),
                'weekday' => AgendaFormat::weekday($day),
                'in_period' => $view !== VistaAgenda::Month || $day->format('Y-m') === $selected->format('Y-m'),
                'today' => $date === $this->now->format('Y-m-d'),
                'events' => array_map(fn (EventoBlock $block): array => [
                    ...$this->row($block->event),
                    'top' => round(($block->start - $firstHour * 60) / $minutes * 100, 4),
                    'height' => round((min($block->end, $lastHour * 60) - $block->start) / $minutes * 100, 4),
                    'left' => round($block->lane / $block->lanes * 100, 4),
                    'width' => round(100 / $block->lanes, 4),
                ], $layout->blocks),
                'deadlines' => array_values(array_filter($deadlines, fn (array $deadline): bool => $deadline['date'] === $date)),
            ];
        }

        return ['first_hour' => $firstHour, 'last_hour' => $lastHour, 'days' => $days];
    }
}
