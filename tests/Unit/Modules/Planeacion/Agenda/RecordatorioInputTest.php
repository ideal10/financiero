<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\InvalidAgendaInput;
use Modules\Planeacion\Agenda\Recordatorio;
use Modules\Planeacion\Agenda\RecordatorioInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecordatorioInputTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    private static function parse(array $overrides = []): Recordatorio
    {
        return RecordatorioInput::parse([
            'event_date' => '2026-11-30',
            'remind_from_date' => '2026-11-20',
            'remind_from_hour' => '9',
            'frequency' => '01:00',
            'description' => ' Pagar la nómina ',
            ...$overrides,
        ]);
    }

    public function test_a_valid_form_becomes_a_new_active_reminder(): void
    {
        $reminder = self::parse();

        $this->assertEquals(new Recordatorio('2026-11-30', '2026-11-20', 9, '01:00', 'Pagar la nómina'), $reminder);
        $this->assertNull($reminder->id);
        $this->assertSame('2026-11-20 09:00:00', $reminder->remindFrom());
    }

    public function test_it_may_start_reminding_on_the_event_day(): void
    {
        $this->assertSame('2026-11-30', self::parse(['remind_from_date' => '2026-11-30'])->remindFromDate);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidForms(): array
    {
        $required = 'Todos los campos son obligatorios.';

        return [
            'no event date' => [['event_date' => ''], $required],
            'impossible start date' => [['remind_from_date' => '2026-13-01'], $required],
            'before office hours' => [['remind_from_hour' => '7'], $required],
            'after office hours' => [['remind_from_hour' => '18'], $required],
            'frequency not offered' => [['frequency' => '13:00'], $required],
            'blank description' => [['description' => ''], $required],
            'starts after the event' => [['remind_from_date' => '2026-12-01'], 'La fecha desde la que se recuerda no puede ser posterior a la fecha del evento.'],
            'description too long' => [['description' => str_repeat('x', 201)], 'La descripción admite máximo 200 caracteres.'],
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
