<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\ValorDominio;
use Modules\Planeacion\Agenda\Evento;
use Modules\Planeacion\Agenda\EventoInput;
use Modules\Planeacion\Agenda\InvalidAgendaInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventoInputTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    private static function parse(array $overrides = []): Evento
    {
        return EventoInput::parse(
            [
                'date' => '2026-11-17',
                'start_time' => '08:00',
                'end_time' => '09:30',
                'type' => '2',
                'priority' => '1',
                'frequency' => '00:30',
                'description' => '  Comité de hacienda  ',
                'alert_months' => '1',
                'alert_days' => '15',
                ...$overrides,
            ],
            ['2' => new ValorDominio('Reunión')],
            ['1' => new ValorDominio('Alta', '#dc3545')],
        );
    }

    public function test_a_valid_form_becomes_a_pending_event(): void
    {
        $this->assertEquals(
            new Evento('2026-11-17', '08:00:00', '09:30:00', '2', '1', 'Comité de hacienda', 1, 15, '00:30', true),
            self::parse(),
        );
    }

    public function test_the_alert_lead_is_clamped(): void
    {
        $event = self::parse(['alert_months' => '500', 'alert_days' => '-3']);

        $this->assertSame(EventoInput::MAX_ALERT_MONTHS, $event->alertMonthsBefore);
        $this->assertSame(0, $event->alertDaysBefore);
    }

    public function test_an_event_may_end_when_it_starts(): void
    {
        $this->assertSame('08:00:00', self::parse(['end_time' => '08:00'])->endTime);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidForms(): array
    {
        $required = 'Todos los campos son obligatorios.';

        return [
            'no date' => [['date' => ''], $required],
            'impossible date' => [['date' => '2026-02-30'], $required],
            'bad start time' => [['start_time' => '25:00'], $required],
            'no end time' => [['end_time' => null], $required],
            'unknown type' => [['type' => '9'], $required],
            'unknown priority' => [['priority' => '9'], $required],
            'frequency not offered' => [['frequency' => '00:20'], $required],
            'blank description' => [['description' => '   '], $required],
            'ends before it starts' => [['end_time' => '07:45'], 'La hora final no puede ser anterior a la hora de inicio.'],
            'description too long' => [['description' => str_repeat('á', 201)], 'La descripción admite máximo 200 caracteres.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidForms')]
    public function test_an_invalid_form_is_rejected_with_a_staff_message(array $overrides, string $message): void
    {
        $this->expectException(InvalidAgendaInput::class);
        $this->expectExceptionMessage($message);

        self::parse($overrides);
    }
}
