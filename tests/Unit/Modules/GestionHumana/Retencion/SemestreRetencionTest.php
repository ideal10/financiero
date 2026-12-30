<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use Modules\GestionHumana\Retencion\SemestreRetencion;
use PHPUnit\Framework\TestCase;

final class SemestreRetencionTest extends TestCase
{
    public function test_de_enero_a_junio_usa_el_calculo_de_diciembre_y_despues_el_de_junio(): void
    {
        $enero = SemestreRetencion::de(2027, 1);
        $this->assertSame([2026, SemestreRetencion::numero(2025, 12), SemestreRetencion::numero(2026, 11)], [$enero->anioCalculo, $enero->desde, $enero->hasta]);
        $this->assertEquals($enero, SemestreRetencion::de(2027, 6));

        $julio = SemestreRetencion::de(2026, 7);
        $this->assertSame([2026, SemestreRetencion::numero(2025, 6), SemestreRetencion::numero(2026, 5)], [$julio->anioCalculo, $julio->desde, $julio->hasta]);
    }

    public function test_cuenta_los_meses_vinculado_al_hacer_el_calculo(): void
    {
        $julio = SemestreRetencion::de(2026, 7);
        $this->assertSame(12, $julio->mesesDesde(SemestreRetencion::numero(2020, 1)));
        $this->assertSame(5, $julio->mesesDesde(SemestreRetencion::numero(2026, 1)));
        $this->assertSame(0, $julio->mesesDesde(SemestreRetencion::numero(2026, 6)));
    }
}
