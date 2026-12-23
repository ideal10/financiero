<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Issuer;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoSearch;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class SolicitudProyectoSpreadsheetTest extends TestCase
{
    public function test_lleva_los_filtros_y_el_total_sin_los_anulados(): void
    {
        $fila = ['number' => 7, 'date' => '2026-12-01', 'due_date' => '2027-03-31', 'area' => 'Obras', 'concept' => 'Señalizar el centro', 'certificate' => 3, 'certificate_year' => '2026', 'value' => 700.5, 'status' => 'A', 'status_label' => 'Certificada'];
        $filas = [$fila, ['number' => 8, 'status' => 'N', 'status_label' => 'Anulada', 'value' => 900.0] + $fila];

        $libro = (new SolicitudProyectoSpreadsheet(new Issuer('MUNICIPIO', '800'), SolicitudProyectoSearch::fromInput(['texto' => 'vías']), $filas, '23/12/2026 10:00'))->build();

        $celdas = array_merge(...$libro->getActiveSheet()->toArray(formatData: false));
        $texto = implode('|', array_map(strval(...), $celdas));
        foreach (['Buscar: vías', 'Señalizar el centro', 'TOTAL SIN ANULADAS: 1', mb_strtoupper('Anulada')] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertCount(2, array_filter($celdas, static fn (mixed $celda): bool => is_numeric($celda) && (float) $celda === 700.5));
    }
}
