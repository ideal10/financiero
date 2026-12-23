<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\CertificadoProyecto;

use App\Pdf\Issuer;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoSearch;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class CertificadoProyectoSpreadsheetTest extends TestCase
{
    public function test_lleva_los_filtros_y_el_total_sin_los_anulados(): void
    {
        $fila = ['number' => 7, 'year' => '2026', 'date' => '2026-12-10', 'request' => 5, 'area' => 'Obras', 'concept' => 'Señalizar el centro', 'value' => 700.5, 'status' => 'CE', 'status_label' => 'Vigente'];
        $filas = [$fila, ['number' => 8, 'status' => 'N', 'status_label' => 'Anulado', 'value' => 900.0] + $fila];

        $libro = (new CertificadoProyectoSpreadsheet(new Issuer('MUNICIPIO', '800'), CertificadoProyectoSearch::fromInput(['texto' => 'vías']), $filas, '23/12/2026 10:00'))->build();

        $celdas = array_merge(...$libro->getActiveSheet()->toArray(formatData: false));
        $texto = implode('|', array_map(strval(...), $celdas));
        foreach (['Buscar: vías', 'Señalizar el centro', 'TOTAL SIN ANULADOS: 1', mb_strtoupper('Anulado')] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertCount(2, array_filter($celdas, static fn (mixed $celda): bool => is_numeric($celda) && (float) $celda === 700.5));
    }
}
