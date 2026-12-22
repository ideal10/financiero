<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use DateTimeImmutable;
use DateTimeZone;
use Modules\Planeacion\Agenda\Aviso;
use Modules\Planeacion\Agenda\EstadoEvento;
use Modules\Planeacion\Agenda\Evento;
use Modules\Planeacion\Agenda\EventoCalendario;
use Modules\Planeacion\Agenda\EventoPresentacion;
use Modules\Planeacion\Agenda\RespuestaInvitacion;
use Modules\Planeacion\Agenda\ValorDominio;
use Modules\Planeacion\Agenda\VistaAgenda;
use PHPUnit\Framework\TestCase;

final class EventoTest extends TestCase
{
    private static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time, new DateTimeZone('America/Bogota'));
    }

    public function test_from_row_maps_the_agenda_columns(): void
    {
        $event = Evento::fromRow([
            'id' => '7', 'usremitente' => '123', 'usrecibe' => '123', 'fechaevento' => '2026-11-17', 'horainicial' => '08:30:00', 'horafinal' => '09:45:00',
            'evento' => '2', 'descripcion' => 'Comité', 'prioridad' => '1', 'tiempoalerta' => '1:15', 'frecuencia' => '00:30', 'fechaverificacion' => null,
            'estado' => 'A', 'lugar' => 'Sala', 'enlace' => '', 'aviso_minutos' => '0', 'serie' => '5', 'respuesta' => null,
        ]);

        $this->assertEquals(new Evento('2026-11-17', '08:30:00', '09:45:00', '2', '1', 'Comité', 'Sala', '', 0, '00:30', true, 7, '123', 5), $event);
        $this->assertSame([8 * 60 + 30, 9 * 60 + 45], [$event->startMinutes(), $event->endMinutes()]);
        $this->assertTrue($event->isOwn());
    }

    public function test_an_event_ends_at_its_end_time_in_colombia_or_when_it_starts_if_that_is_later(): void
    {
        $this->assertSame('2026-11-17T09:00:00-05:00', (new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité'))->endsAt()->format('c'));
        $this->assertSame('2026-11-17T10:00:00-05:00', (new Evento('2026-11-17', '10:00:00', '07:00:00', '2', '1', 'Comité'))->endsAt()->format('c'));
    }

    public function test_it_is_overdue_by_the_hour_and_only_for_its_owner(): void
    {
        $own = new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité');
        $guest = new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité', answer: RespuestaInvitacion::Accepted);
        $done = new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité', isPending: false);

        $this->assertSame(EstadoEvento::Pending, $own->status(self::at('2026-11-17 08:59:59')));
        $this->assertSame(EstadoEvento::Overdue, $own->status(self::at('2026-11-17 09:00:00')));
        $this->assertSame(EstadoEvento::Done, $guest->status(self::at('2026-11-17 09:00:00')));
        $this->assertSame(EstadoEvento::Done, $done->status(self::at('2026-11-17 07:00:00')));
    }

    public function test_the_notice_says_how_long_is_left(): void
    {
        $event = new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité', 'Sala 2', id: 7);

        $this->assertSame(['Comité', 'En 15 minutos · Sala 2', 'evento=7'], [($notice = Aviso::event($event, self::at('2026-11-17 07:45:10')))->title, $notice->detail, $notice->target]);
        $this->assertSame('En 1 minuto', Aviso::when($event, self::at('2026-11-17 07:59:30')));
        $this->assertSame('Empieza ahora', Aviso::when($event, self::at('2026-11-17 08:00:00')));
        $this->assertSame('En curso desde las 8:00 am', Aviso::when($event, self::at('2026-11-17 08:20:00')));
        $this->assertSame('Hoy a las 8:00 am', Aviso::when($event, self::at('2026-11-17 02:00:00')));
        $this->assertSame('Mañana a las 8:00 am', Aviso::when($event, self::at('2026-11-16 02:00:00')));
        $this->assertSame('17/11/2026 a las 8:00 am', Aviso::when($event, self::at('2026-11-10 08:00:00')));
    }

    public function test_the_icalendar_file(): void
    {
        $event = new Evento('2026-11-17', '08:00:00', '09:00:00', '2', '1', 'Comité; hacienda, '.str_repeat('ñ', 40), 'Sala 2', 'https://meet.example.com/x', 15, id: 7);
        $ics = (new EventoCalendario('demo.test'))->ics([$event], self::at('2026-11-01 10:00:00'));

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $ics);
        $this->assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR\r\n", $ics);
        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        $unfolded = str_replace("\r\n ", '', $ics);
        foreach (['UID:agenda-7@demo.test', 'DTSTART:20261117T130000Z', 'DTEND:20261117T140000Z', 'SUMMARY:Comité\; hacienda\, '.str_repeat('ñ', 40), 'LOCATION:Sala 2', 'TRIGGER:-PT15M'] as $line) {
            $this->assertStringContainsString("\r\n{$line}\r\n", $unfolded);
        }
        $this->assertStringContainsString('dates=20261117T130000Z%2F20261117T140000Z', EventoCalendario::googleUrl($event));
        $this->assertStringContainsString('startdt=2026-11-17T08%3A00%3A00-05%3A00', EventoCalendario::outlookUrl($event));
    }

    public function test_the_days_of_a_view_place_the_events_and_the_deadlines(): void
    {
        $view = new EventoPresentacion(['2' => new ValorDominio('Reunión')], ['1' => new ValorDominio('Alta', 'red;x')], self::at('2026-11-17 10:00:00'));
        $deadline = ['date' => '2026-11-18', 'title' => 'Informe', 'external' => false, 'code' => 3];
        $week = $view->days(VistaAgenda::Week, new DateTimeImmutable('2026-11-17'), [new Evento('2026-11-17', '08:00:00', '10:00:00', '2', '1', 'Comité', id: 7)], [$deadline]);

        $this->assertSame([6, 22], [$week['first_hour'], $week['last_hour']]);
        $this->assertSame(['2026-11-16', '2026-11-22'], [$week['days'][0]['date'], $week['days'][6]['date']]);
        $event = $week['days'][1]['events'][0];
        $this->assertSame([12.5, 12.5, 0.0, 100.0], [$event['top'], $event['height'], $event['left'], $event['width']]);
        $this->assertSame(['Reunión', 'Alta', '#00bc7d', 'vencido'], [$event['type_label'], $event['priority_label'], $event['color'], $event['status']]);
        $this->assertTrue($week['days'][1]['today']);
        $this->assertSame([$deadline], $week['days'][2]['deadlines']);

        $month = $view->days(VistaAgenda::Month, new DateTimeImmutable('2026-11-17'), [], []);
        $this->assertCount(42, $month['days']);
        $this->assertFalse($month['days'][0]['in_period']);
    }
}
