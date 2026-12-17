<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\Recordatorio;
use PHPUnit\Framework\TestCase;

final class RecordatorioTest extends TestCase
{
    public function test_from_row_maps_the_legacy_alertasdiarias_columns(): void
    {
        $reminder = Recordatorio::fromRow([
            'codigo' => 42,
            'usuario' => '123',
            'fechaevento' => '2026-11-30',
            'fechainicio' => '2026-11-20 15:00:00',
            'frecuencia' => '02:00',
            'descripcion' => 'Pagar la nómina',
            'fechaverificacion' => '',
            'estado' => 'A',
        ]);

        $this->assertEquals(new Recordatorio('2026-11-30', '2026-11-20', 15, '02:00', 'Pagar la nómina', '42', true), $reminder);
        $this->assertSame('2026-11-20 15:00:00', $reminder->remindFrom());
    }

    public function test_a_reminder_with_no_start_falls_back_to_the_first_hour(): void
    {
        $reminder = Recordatorio::fromRow(['codigo' => '7', 'fechaevento' => '2026-11-30', 'fechainicio' => '', 'estado' => 'C']);

        $this->assertSame('', $reminder->remindFromDate);
        $this->assertSame(Recordatorio::FIRST_HOUR, $reminder->remindFromHour);
        $this->assertFalse($reminder->isActive);
    }
}
