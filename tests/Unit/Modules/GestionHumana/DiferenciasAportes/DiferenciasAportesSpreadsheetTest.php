<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\DiferenciasAportes;

use App\Pdf\Issuer;
use Modules\GestionHumana\DiferenciasAportes\Aporte;
use Modules\GestionHumana\DiferenciasAportes\Diferencia;
use Modules\GestionHumana\DiferenciasAportes\DiferenciasAportesSpreadsheet;
use PHPUnit\Framework\TestCase;

final class DiferenciasAportesSpreadsheetTest extends TestCase
{
    public function test_un_renglon_por_diferencia_con_los_totales(): void
    {
        $hoja = (new DiferenciasAportesSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), [
            new Diferencia(4, '0010', 'ANA RUIZ', Aporte::Fondo, 0, 81_700),
            new Diferencia(5, '20', 'LUZ', Aporte::Arl, 9_600, 19_100),
        ], [4 => 'Abril', 5 => 'Mayo'], 'Todos los meses de 2026', '30/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame(['Abril', '0010', 'ANA RUIZ', 'Fondo de solidaridad', 'Empleado', 0.0, 81_700.0, 81_700.0], $hoja->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame(['Mayo', '20', 'LUZ', 'Riesgos laborales', 'Entidad', 9_600.0, 19_100.0, 9_500.0], $hoja->rangeToArray('A8:H8', null, false, false)[0]);
        $this->assertSame([9_600.0, 100_800.0, 91_200.0], $hoja->rangeToArray('F9:H9', null, false, false)[0]);
    }
}
