<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\AgendaFormat;
use Modules\Planeacion\Agenda\VistaAgenda;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AgendaFormatTest extends TestCase
{
    public function test_twelve_hour_renders_am_and_pm(): void
    {
        $this->assertSame('8:00 am', AgendaFormat::twelveHour('08:00:00'));
        $this->assertSame('2:30 pm', AgendaFormat::twelveHour('14:30'));
        $this->assertSame('12:00 am', AgendaFormat::twelveHour('00:00'));
    }

    public function test_long_date_is_in_spanish(): void
    {
        $this->assertSame('Martes 17 de noviembre de 2026', AgendaFormat::longDate('2026-11-17'));
        $this->assertSame('Domingo 1 de marzo de 2026', AgendaFormat::longDate('2026-03-01'));
        $this->assertSame('Miércoles 30 de diciembre de 2026', AgendaFormat::longDate('2026-12-30'));
    }

    public function test_month_title_capitalizes_the_month(): void
    {
        $this->assertSame('Enero 2027', AgendaFormat::monthTitle(new DateTimeImmutable('2027-01-15')));
    }

    public function test_the_title_and_the_arrows_of_each_view(): void
    {
        $date = new DateTimeImmutable('2026-12-31');

        $this->assertSame('Diciembre 2026', AgendaFormat::periodTitle(VistaAgenda::Month, $date));
        $this->assertSame('28 de diciembre de 2026 al 3 de enero de 2027', AgendaFormat::periodTitle(VistaAgenda::Week, $date));
        $this->assertSame('16 al 22 de noviembre de 2026', AgendaFormat::periodTitle(VistaAgenda::Week, new DateTimeImmutable('2026-11-22')));
        $this->assertSame('Jueves 31 de diciembre de 2026', AgendaFormat::periodTitle(VistaAgenda::Day, $date));
        $this->assertSame(['2027-01-31', '2026-12-24', '2027-01-01'], [VistaAgenda::Month->move($date, 1), VistaAgenda::Week->move($date, -1), VistaAgenda::Day->move($date, 1)]);
    }
}
