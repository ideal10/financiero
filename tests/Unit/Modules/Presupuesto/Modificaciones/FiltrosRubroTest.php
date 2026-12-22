<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use PHPUnit\Framework\TestCase;

final class FiltrosRubroTest extends TestCase
{
    public function test_con_cuenta_conserva_los_demas_filtros(): void
    {
        $filtros = (new FiltrosRubro('16', '1', 'CSF', '33', '3301', '3301053'))->conCuenta('2.1.2');

        $this->assertEquals(new FiltrosRubro('16', '1', 'CSF', '33', '3301', '3301053', '2.1.2'), $filtros);
    }

    public function test_una_cuenta_que_no_es_un_codigo_no_filtra(): void
    {
        foreach (['', '%', '2.1.%', '2.1.', 'abc'] as $cuenta) {
            $this->assertSame('', (new FiltrosRubro())->conCuenta($cuenta)->cuenta);
        }
    }

    public function test_la_cuenta_no_se_lee_de_la_peticion(): void
    {
        $this->assertSame('', FiltrosRubro::fromInput(['cuenta' => '2.1.2'])->cuenta);
    }
}
