<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\Evento;
use PHPUnit\Framework\TestCase;

final class EventoTest extends TestCase
{
    public function test_from_row_maps_the_legacy_agenda_columns(): void
    {
        $event = Evento::fromRow([
            'usremitente' => '123',
            'usrecibe' => '123',
            'fechaevento' => '2026-11-17',
            'horainicial' => '08:30:00',
            'horafinal' => '09:45:00',
            'evento' => '2',
            'descripcion' => 'Comité de hacienda',
            'prioridad' => '1',
            'tiempoalerta' => '1:15',
            'frecuencia' => '00:30',
            'fechaverificacion' => '',
            'estado' => 'A',
        ]);

        $this->assertEquals(new Evento('2026-11-17', '08:30:00', '09:45:00', '2', '1', 'Comité de hacienda', 1, 15, '00:30', true), $event);
        $this->assertSame(8 * 60 + 30, $event->startMinutes());
        $this->assertSame(9 * 60 + 45, $event->endMinutes());
        $this->assertSame('1:15', $event->alertLead());
    }

    public function test_a_done_event_with_no_alert_lead(): void
    {
        $event = Evento::fromRow([
            'fechaevento' => '2026-11-17',
            'horainicial' => '08:00:00',
            'horafinal' => '08:00:00',
            'tiempoalerta' => '',
            'estado' => 'C',
        ]);

        $this->assertFalse($event->isPending);
        $this->assertSame(0, $event->alertMonthsBefore);
        $this->assertSame(0, $event->alertDaysBefore);
        $this->assertSame('', $event->typeCode);
    }
}
