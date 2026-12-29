<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\InformeSgp;

use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\RecursoSgp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParticipacionSgpTest extends TestCase
{
    #[DataProvider('fuentes')]
    public function test_la_participacion_sale_del_codigo_de_la_fuente(string $fuente, ?ParticipacionSgp $participacion, RecursoSgp $recurso = RecursoSgp::Vigencia): void
    {
        $this->assertSame($participacion, ParticipacionSgp::deFuente($fuente));
        if ($participacion !== null) {
            $this->assertSame($recurso, RecursoSgp::deFuente($fuente));
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: ?ParticipacionSgp, 2?: RecursoSgp}>
     */
    public static function fuentes(): iterable
    {
        yield 'educación' => ['1.2.4.1.03', ParticipacionSgp::Educacion];
        yield 'agua potable' => ['1.2.4.6.00', ParticipacionSgp::AguaPotable];
        yield 'balance de propósito general' => ['1.3.3.8.03', ParticipacionSgp::PropositoGeneral, RecursoSgp::Balance];
        yield 'balance de agua, con dos cifras' => ['1.3.3.10.00', ParticipacionSgp::AguaPotable, RecursoSgp::Balance];
        yield 'balance de primera infancia, numerado con propósito general' => ['1.3.3.8.05', ParticipacionSgp::AsignacionEspecial, RecursoSgp::Balance];
        yield 'rendimientos de salud' => ['1.3.2.2.06', ParticipacionSgp::Salud, RecursoSgp::Rendimientos];
        yield 'rendimientos de asignación especial' => ['1.3.2.2.11', ParticipacionSgp::AsignacionEspecial, RecursoSgp::Rendimientos];
        yield 'balance de libre destinación' => ['1.3.3.1.00', null];
        yield 'rendimientos distintos al SGP' => ['1.3.2.3.01', null];
        yield 'participaciones distintas del SGP' => ['1.2.3.3.01', null];
        yield 'propios' => ['1.2.1.0.00', null];
    }

    public function test_el_estado_de_un_recurso(): void
    {
        $this->assertSame([EstadoEjecucion::SinComprometer, EstadoEjecucion::EnEjecucion, EstadoEjecucion::Pagado, EstadoEjecucion::EnEjecucion], [EstadoEjecucion::de(100, 0, 0), EstadoEjecucion::de(100, 100, 99.99), EstadoEjecucion::de(100, 100, 100), EstadoEjecucion::de(0, 10, 10)]);
    }
}
