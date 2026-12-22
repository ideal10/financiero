<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * The filters of the agenda's list, all optional. It joins the three legacy
 * searches (vigentes, vencidos and cumplidos) and their text fields.
 */
final readonly class EventoSearch
{
    public const int PER_PAGE = 50;

    public function __construct(
        public ?EstadoEvento $status = null,
        public string $text = '',
        public string $type = '',
        public string $priority = '',
        public string $from = '',
        public string $to = '',
        public int $page = 1,
    ) {
    }

    /**
     * Reads status, text, type, priority, from, to (Y-m-d) and page.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidAgendaInput
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $from = AgendaTime::date($text('from')) ?? '';
        $to = AgendaTime::date($text('to')) ?? '';
        if ($from !== '' && $to !== '' && $from > $to) {
            throw new InvalidAgendaInput('La fecha inicial no puede ser posterior a la fecha final.');
        }

        return new self(EstadoEvento::tryFrom($text('status')), $text('text'), $text('type'), $text('priority'), $from, $to, max(1, (int) $text('page')));
    }
}
