<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use Modules\GestionHumana\Aprobacion\AprobacionRecorder;
use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use Modules\GestionHumana\Aprobacion\NominasAprobadas;
use PHPUnit\Framework\TestCase;

final class NominasAprobadasTest extends TestCase
{
    use TablasAprobacion;

    public function test_una_nomina_sigue_aprobada_mientras_quede_la_de_un_empleado(): void
    {
        $con = $this->tablasAprobacion();
        $aprobaciones = new AprobacionRecorder($con);
        $nominas = fn (): array => (new NominasAprobadas($this->throwawayConnection()))->del(2026, 4);
        $this->assertSame([], $nominas());

        foreach ([6, 5] as $nomina) {
            $liquidacion = (new AprobacionRepository($this->throwawayConnection()))->porAprobar($nomina);
            $this->assertNotNull($liquidacion);
            $aprobadas = $aprobaciones->aprobar($liquidacion, '2026-04-10', $this->guardia($con), $this->auditoria());
        }
        $this->assertCount(2, $aprobadas, 'La última es la de empleados.');
        $this->assertSame([['id' => 5, 'estado' => 'P'], ['id' => 6, 'estado' => 'P']], $nominas());

        $aprobaciones->anular($aprobadas[0], $this->guardia($con), $this->auditoria());
        $this->assertSame([['id' => 5, 'estado' => 'S'], ['id' => 6, 'estado' => 'P']], $nominas());
        $aprobaciones->anular($aprobadas[1], $this->guardia($con), $this->auditoria());
        $this->assertSame([['id' => 6, 'estado' => 'P']], $nominas());

        $this->assertSame([], (new NominasAprobadas($this->throwawayConnection()))->del(2026, 5));
        $this->assertSame([], (new NominasAprobadas($this->throwawayConnection()))->del(2025, 4));
    }
}
