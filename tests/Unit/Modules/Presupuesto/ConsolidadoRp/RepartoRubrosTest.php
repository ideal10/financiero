<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoRp;

use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;
use PHPUnit\Framework\TestCase;

/**
 * El reparto de lo obligado o pagado entre los rubros de un RP.
 */
final class RepartoRubrosTest extends TestCase
{
    public function test_lo_que_coincide_va_a_su_fila(): void
    {
        $this->assertSame(['2025|1|A|f1' => 30.0, '2025|1|B|f1' => 0.0], RepartoRubros::repartir(['2025|1|A|f1' => 30.0], ['2025|1|A|f1' => 100.0, '2025|1|B|f1' => 50.0]));
    }

    /**
     * Primero la fila de su cuenta, hasta su tope, y después las demás.
     */
    public function test_lo_de_otro_rubro_llena_lo_pendiente_del_rp(): void
    {
        $this->assertSame(
            ['2025|1|A|f1' => 60.0, '2025|1|B|f1' => 50.0, '2025|2|B|f1' => 0.0],
            RepartoRubros::repartir(['2025|1|A|f1' => 30.0, '2025|1|B|' => 80.0], ['2025|1|A|f1' => 100.0, '2025|1|B|f1' => 50.0, '2025|2|B|f1' => 500.0]),
        );
    }

    /**
     * Nada se pierde: lo que supera lo pendiente queda en la primera fila.
     */
    public function test_lo_que_sobra_queda_a_la_vista(): void
    {
        $this->assertSame(['2025|1|A|f1' => 120.0, '2025|1|B|f1' => 50.0], RepartoRubros::repartir(['2025|1||' => 170.0], ['2025|1|A|f1' => 100.0, '2025|1|B|f1' => 50.0]));
    }

    public function test_lo_de_un_rp_sin_filas_no_se_reparte(): void
    {
        $this->assertSame(['2025|1|A|f1' => 0.0], RepartoRubros::repartir(['2025|9|A|f1' => 10.0, '2024|1|A|f1' => 10.0], ['2025|1|A|f1' => 100.0]));
    }
}
