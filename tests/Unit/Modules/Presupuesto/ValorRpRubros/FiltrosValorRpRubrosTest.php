<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ValorRpRubros;

use Modules\Presupuesto\ValorRpRubros\FiltrosValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\InvalidValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubros;
use PHPUnit\Framework\TestCase;

final class FiltrosValorRpRubrosTest extends TestCase
{
    public function test_las_fechas_son_opcionales(): void
    {
        $rango = fn (string $inicial, string $final): string => FiltrosValorRpRubros::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final])->rango();

        $this->assertSame('Todas las fechas', FiltrosValorRpRubros::desde([])->rango());
        $this->assertSame(['Desde el 01/02/2025', 'Hasta el 31/12/2025', 'Del 01/02/2025 al 31/12/2025'], [$rango('2025-02-01', ''), $rango('', '2025-12-31'), $rango('2025-02-01', '2025-12-31')]);
    }

    public function test_rechaza_fechas_invalidas_o_al_reves(): void
    {
        foreach ([['2025-02-30', '2025-03-01', 'fecha_inicial'], ['2025-01-01', "2025' OR 1", 'fecha_final'], ['2025-03-01', '2025-02-01', 'fecha_final']] as [$inicial, $final, $campo]) {
            try {
                FiltrosValorRpRubros::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final]);
                $this->fail('Debió rechazar '.$inicial.' a '.$final);
            } catch (InvalidValorRpRubros $error) {
                $this->assertSame([$campo], array_keys($error->errors));
            }
        }
    }

    public function test_el_nombre_del_archivo_lleva_las_fechas(): void
    {
        $this->assertSame('valor-rp-rubros_2025-01-01_2025-12-31.xlsx', (new ValorRpRubros(new FiltrosValorRpRubros('2025-01-01', '2025-12-31'), []))->nombreArchivo());
        $this->assertSame('valor-rp-rubros.xlsx', (new ValorRpRubros(new FiltrosValorRpRubros(), []))->nombreArchivo());
    }
}
