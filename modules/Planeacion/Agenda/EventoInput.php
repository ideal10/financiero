<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * The event form, checked: the event, how it repeats and who is invited.
 */
final readonly class EventoInput
{
    public const int MAX_DESCRIPTION_LENGTH = 200;

    public const int MAX_PLACE_LENGTH = 200;

    public const int MAX_LINK_LENGTH = 500;

    public const int MAX_GUESTS = 100;

    /**
     * @param  list<string>  $dates  one for each repetition, the event's own first
     * @param  list<string>  $guests  documents
     */
    private function __construct(
        public Evento $event,
        public array $dates,
        public array $guests,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  the posted fields: date, start_time,
     *                                       end_time, type, priority, description, place, link, notice (minutes,
     *                                       '' for none), notice_every, repeat, repeat_until and guests (a JSON
     *                                       list of documents)
     * @param  array<array-key, ValorDominio>  $eventTypes
     * @param  array<array-key, ValorDominio>  $priorities
     *
     * @throws InvalidAgendaInput
     */
    public static function parse(array $input, array $eventTypes, array $priorities): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = AgendaTime::date($text('date'));
        $startTime = AgendaTime::time($text('start_time'));
        $endTime = AgendaTime::time($text('end_time'));

        if ($date === null || $startTime === null || $endTime === null
            || ! isset($eventTypes[$text('type')]) || ! isset($priorities[$text('priority')]) || $text('description') === '') {
            throw new InvalidAgendaInput('La fecha, las horas, el tipo, la prioridad y la descripción son obligatorios.');
        }
        if ($endTime < $startTime) {
            throw new InvalidAgendaInput('La hora final no puede ser anterior a la hora de inicio.');
        }
        self::assertLength($text('description'), self::MAX_DESCRIPTION_LENGTH, 'La descripción');
        self::assertLength($text('place'), self::MAX_PLACE_LENGTH, 'El lugar');
        self::assertLength($text('link'), self::MAX_LINK_LENGTH, 'El enlace');
        if ($text('link') !== '' && (! preg_match('~^https?://~i', $text('link')) || filter_var($text('link'), FILTER_VALIDATE_URL) === false)) {
            throw new InvalidAgendaInput('El enlace debe ser una dirección que empiece por http:// o https://.');
        }

        $notice = $text('notice');
        if ($notice !== '' && (! ctype_digit($notice) || (int) $notice > AgendaTime::MAX_NOTICE_MINUTES)) {
            throw new InvalidAgendaInput('El tiempo del aviso no es válido.');
        }
        $noticeEvery = $notice === '' ? '' : $text('notice_every');
        if ($noticeEvery !== '' && ! in_array($noticeEvery, AgendaTime::reminderFrequencies(), true)) {
            throw new InvalidAgendaInput('La frecuencia del aviso no es válida.');
        }

        $repeat = Repeticion::tryFrom($text('repeat')) ?? throw new InvalidAgendaInput('La repetición no es válida.');
        $until = AgendaTime::date($text('repeat_until')) ?? '';
        if ($repeat !== Repeticion::Never && $until <= $date) {
            throw new InvalidAgendaInput('Escriba hasta qué fecha se repite, posterior a la del evento.');
        }

        return new self(
            new Evento(
                date: $date,
                startTime: $startTime,
                endTime: $endTime,
                typeCode: $text('type'),
                priorityCode: $text('priority'),
                description: $text('description'),
                place: $text('place'),
                link: $text('link'),
                noticeMinutes: $notice === '' ? null : (int) $notice,
                noticeEvery: $noticeEvery,
            ),
            $repeat->dates($date, $until),
            self::guests($text('guests')),
        );
    }

    /**
     * @return list<string>
     */
    private static function guests(string $json): array
    {
        $documents = $json === '' ? [] : json_decode($json, true);
        if (! is_array($documents)) {
            throw new InvalidAgendaInput('Los invitados no son válidos.');
        }
        $documents = array_values(array_unique(array_filter(
            array_map(fn (mixed $document): string => is_scalar($document) ? trim((string) $document) : '', $documents),
            fn (string $document): bool => $document !== '',
        )));
        if (count($documents) > self::MAX_GUESTS) {
            throw new InvalidAgendaInput('Puede invitar máximo a '.self::MAX_GUESTS.' funcionarios.');
        }

        return $documents;
    }

    private static function assertLength(string $value, int $max, string $field): void
    {
        if (mb_strlen($value) > $max) {
            throw new InvalidAgendaInput("{$field} admite máximo {$max} caracteres.");
        }
    }
}
