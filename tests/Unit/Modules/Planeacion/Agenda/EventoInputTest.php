<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\Evento;
use Modules\Planeacion\Agenda\EventoInput;
use Modules\Planeacion\Agenda\InvalidAgendaInput;
use Modules\Planeacion\Agenda\ValorDominio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventoInputTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function parse(array $overrides = []): EventoInput
    {
        return EventoInput::parse(
            [
                'date' => '2026-11-17', 'start_time' => '08:00', 'end_time' => '09:30', 'type' => '2', 'priority' => '1',
                'description' => '  Comité de hacienda  ', 'place' => 'Sala 2', 'link' => 'https://meet.example.com/x',
                'notice' => '15', 'notice_every' => '00:30', 'repeat' => '', 'repeat_until' => '', 'guests' => '',
                ...$overrides,
            ],
            ['2' => new ValorDominio('Reunión'), '3' => new ValorDominio('Congreso')],
            ['1' => new ValorDominio('Alta', '#dc3545'), '2' => new ValorDominio('Media')],
        );
    }

    public function test_a_valid_form_becomes_a_pending_event(): void
    {
        $input = self::parse(['guests' => '["200", "200", "", "300"]']);

        $this->assertEquals(new Evento('2026-11-17', '08:00:00', '09:30:00', '2', '1', 'Comité de hacienda', 'Sala 2', 'https://meet.example.com/x', 15, '00:30'), $input->event);
        $this->assertSame(['2026-11-17'], $input->dates);
        $this->assertSame(['200', '300'], $input->guests);
    }

    public function test_without_a_notice_there_is_no_frequency(): void
    {
        $event = self::parse(['notice' => ''])->event;

        $this->assertNull($event->noticeMinutes);
        $this->assertSame('', $event->noticeEvery);
    }

    public function test_an_event_may_end_when_it_starts(): void
    {
        $this->assertSame('08:00:00', self::parse(['end_time' => '08:00'])->event->endTime);
    }

    public function test_the_dates_of_a_repetition(): void
    {
        $this->assertSame(['2026-11-17', '2026-11-24', '2026-12-01'], self::parse(['repeat' => 'semanal', 'repeat_until' => '2026-12-07'])->dates);
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], self::parse(['date' => '2027-01-31', 'repeat' => 'mensual', 'repeat_until' => '2027-03-31'])->dates);
        $this->assertSame(['2028-02-29', '2029-02-28'], self::parse(['date' => '2028-02-29', 'repeat' => 'anual', 'repeat_until' => '2029-12-31'])->dates);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidForms(): array
    {
        $required = 'La fecha, las horas, el tipo, la prioridad y la descripción son obligatorios.';

        return [
            'no date' => [['date' => ''], $required],
            'impossible date' => [['date' => '2026-02-30'], $required],
            'bad start time' => [['start_time' => '25:00'], $required],
            'no end time' => [['end_time' => null], $required],
            'unknown type' => [['type' => '9'], $required],
            'unknown priority' => [['priority' => '9'], $required],
            'blank description' => [['description' => '   '], $required],
            'ends before it starts' => [['end_time' => '07:45'], 'La hora final no puede ser anterior a la hora de inicio.'],
            'description too long' => [['description' => str_repeat('á', 201)], 'La descripción admite máximo 200 caracteres.'],
            'a script as link' => [['link' => 'javascript:alert(1)'], 'El enlace debe ser una dirección'],
            'notice too early' => [['notice' => '99999999'], 'El tiempo del aviso no es válido.'],
            'frequency not offered' => [['notice_every' => '00:20'], 'La frecuencia del aviso no es válida.'],
            'unknown repetition' => [['repeat' => 'diaria'], 'La repetición no es válida.'],
            'repeats until nowhere' => [['repeat' => 'semanal'], 'Escriba hasta qué fecha se repite'],
            'too many repetitions' => [['repeat' => 'semanal', 'repeat_until' => '2030-12-31'], 'La repetición admite máximo 120 eventos.'],
            'guests that are not a list' => [['guests' => '"200"'], 'Los invitados no son válidos.'],
            'too many guests' => [['guests' => json_encode(range(1, 101))], 'Puede invitar máximo a 100 funcionarios.'],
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
