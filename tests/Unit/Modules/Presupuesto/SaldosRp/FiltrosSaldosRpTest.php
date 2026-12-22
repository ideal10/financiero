<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SaldosRp;

use Modules\Presupuesto\SaldosRp\FiltrosSaldosRp;
use Modules\Presupuesto\SaldosRp\InvalidSaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRp;
use PHPUnit\Framework\TestCase;

final class FiltrosSaldosRpTest extends TestCase
{
    public function test_basta_el_contrato_o_las_dos_fechas(): void
    {
        $this->assertSame('Todas las fechas · Contrato: 089 · Por rubro', FiltrosSaldosRp::desde(['contrato' => ' 089 '])->descripcion());
        $this->assertSame(
            'Del 01/01/2025 al 31/12/2025 · Acumulado por RP · Solo con saldo por ejecutar',
            FiltrosSaldosRp::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'acumulado' => '1', 'con_saldo' => '1'])->descripcion(),
        );
    }

    public function test_rechaza_lo_que_no_se_puede_buscar(): void
    {
        foreach ([
            ['', '', '', 'contrato'],
            ['2025-01-01', '', '089', 'fecha_final'],
            ['', '2025-01-01', '089', 'fecha_inicial'],
            ['2025-02-30', '2025-03-01', '', 'fecha_inicial'],
            ['2025-01-01', "2025' OR 1", '', 'fecha_final'],
            ['2025-03-01', '2025-02-01', '', 'fecha_final'],
        ] as [$inicial, $final, $contrato, $campo]) {
            try {
                FiltrosSaldosRp::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final, 'contrato' => $contrato]);
                $this->fail("Debió rechazar '$inicial' a '$final'");
            } catch (InvalidSaldosRp $error) {
                $this->assertSame([$campo], array_keys($error->errors));
            }
        }
    }

    public function test_los_filtros_van_y_vuelven_en_la_url_del_excel(): void
    {
        $filtros = new FiltrosSaldosRp('2025-01-01', '2025-12-31', 'C/1', true, true);

        $this->assertEquals($filtros, FiltrosSaldosRp::desde($filtros->toQuery()));
        $this->assertSame('saldos-rp_2025-01-01_2025-12-31_C-1.xlsx', (new SaldosRp($filtros, []))->nombreArchivo());
    }
}
