<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use PHPUnit\Framework\TestCase;

final class PlazoRespuestaTest extends TestCase
{
    public function test_business_days_skip_the_weekends(): void
    {
        // Friday 2026-03-06 + 1 = Monday; + 15 = Friday three weeks later.
        $this->assertSame('2026-03-09', PlazoRespuesta::limit('2026-03-06', 1, 'H'));
        $this->assertSame('2026-03-27', PlazoRespuesta::limit('2026-03-06', 15, 'H'));
    }

    public function test_quirk_holidays_count_as_business_days(): void
    {
        // 2026-03-23 is a holiday in Colombia; the legacy count did not know it.
        $this->assertSame('2026-03-23', PlazoRespuesta::limit('2026-03-20', 1, 'H'));
    }

    public function test_calendar_days_count_them_all(): void
    {
        $this->assertSame('2026-03-16', PlazoRespuesta::limit('2026-03-06', 10, 'C'));
    }

    public function test_a_type_without_deadline(): void
    {
        $this->assertSame('0000-00-00', PlazoRespuesta::limit('2026-03-06', 10, 'N'));
        $this->assertSame(['Sin límite', '1 día hábil', '10 días calendario'], [PlazoRespuesta::label(0, 'N'), PlazoRespuesta::label(1, 'H'), PlazoRespuesta::label(10, 'C')]);
    }
}
