<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Administracion\Auditoria\ActividadPorRol;
use Modules\Administracion\Auditoria\AuditoriaPdf;
use Modules\Administracion\Auditoria\AuditoriaSpreadsheet;
use Modules\Administracion\Auditoria\CalendarioActividad;
use Modules\Administracion\Auditoria\Desglose;
use Modules\Administracion\Auditoria\LineaTiempo;
use Modules\Administracion\Auditoria\MapaActividad;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use Modules\Administracion\Auditoria\ResumenAuditoria;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class AuditoriaExportTest extends TestCase
{
    public function test_the_spreadsheet_has_every_record_with_its_date_and_time_apart(): void
    {
        $sheet = self::spreadsheet(self::records(3))->getActiveSheet();
        $row = ListingSpreadsheet::HEADER_ROW + 1;

        $this->assertSame('Módulo: Tesoreria   ·   Generado el 28/12/2026 10:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['1', 'Tesoreria', 'Egresos', 'Egresos ccpet', 'Ana', 'Cajero', 'Sin clasificar', '0245', '18/12/2026', '03:42PM', '1.1.1.1'],
            array_map(static fn (string $column): string => $sheet->getCell($column.$row)->getFormattedValue(), range('A', 'K')),
        );
        $this->assertSame('3 registros', $sheet->getCell('A'.($row + 3))->getValue());
    }

    public function test_the_spreadsheet_has_a_sheet_for_each_part_of_the_screen(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'auditoria');
        try {
            IOFactory::createWriter(self::spreadsheet(self::records(3)), 'Xlsx')->setIncludeCharts(true)->save($file);
            $saved = IOFactory::createReader('Xlsx')->setIncludeCharts(true)->load($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(['Registros', 'Resumen', 'Indicadores', 'Gráficas', 'Mapas de actividad'], $saved->getSheetNames());
        $this->assertSame(0, $saved->getActiveSheetIndex());
        $this->assertContains('Tesoreria: 59 acciones · 98.3% del total', self::values($saved, 'Resumen'));
        foreach (['Volumen inusual por usuario: 1 día', '08/01/2025', 'Superó el umbral', 'Ediciones repetidas: no aplica'] as $expected) {
            $this->assertContains($expected, self::values($saved, 'Indicadores'));
        }
        // Módulo, usuario, dos roles, tipo y tiempo.
        $this->assertCount(6, $saved->getSheetByName('Gráficas')->getChartCollection());
        $charts = self::values($saved, 'Gráficas');
        foreach (['Acciones por usuario. Los 1 con más, de 2', 'Actividad por rol: Cajero, 59 acciones', '98.3 %', '30/12/2024'] as $expected) {
            $this->assertContains($expected, $charts);
        }
        // El miércoles 8 de enero, segunda semana del calendario.
        $maps = $saved->getSheetByName('Mapas de actividad');
        $this->assertSame([59, '66DCB0'], [$maps->getCell('C11')->getValue(), $maps->getStyle('C11')->getFill()->getStartColor()->getRGB()]);
    }

    public function test_the_spreadsheet_without_records_only_has_the_list_and_the_summary(): void
    {
        $this->assertSame(['Registros', 'Resumen'], self::spreadsheet([], new ResumenAuditoria(0, 0, Desglose::Modulo, []))->getSheetNames());
    }

    /**
     * @return list<string>
     */
    private static function values(Spreadsheet $spreadsheet, string $sheet): array
    {
        return array_merge(...$spreadsheet->getSheetByName($sheet)->toArray(''));
    }

    public function test_the_pdf_has_the_summary_the_indicators_the_charts_and_the_records(): void
    {
        $text = self::pdf(self::records(60));

        foreach ([
            '59 acciones · 98.3% del total', // la tarjeta del módulo más activo
            'Volumen inusual por usuario: 1 día', 'Superó el umbral', // el indicador y su caso
            'No aplica', 'La acción elegida en los filtros no es Editar.',
            'Actividad por día', 'Actividad por día y hora', 'Miércoles', 'Sin actividad',
            'Acciones por módulo', 'Acciones por usuario. Los 1 con más, de 2',
            'Actividad por rol: Cajero', 'Actividad por rol: Auxiliar', 'Acciones por tipo', 'Agrupada por día',
            'Egresos ccpet', '0245',
        ] as $expected) {
            $this->assertStringContainsString(self::encoded($expected), $text, $expected);
        }
    }

    public function test_the_pdf_leaves_out_a_list_too_long_and_says_so(): void
    {
        $text = self::pdf(null);

        $this->assertStringContainsString(self::encoded('El listado no se incluye: son 60 registros'), $text);
        $this->assertStringContainsString(self::encoded('Acciones por usuario'), $text);
        $this->assertStringNotContainsString(self::encoded('0245'), $text);
    }

    public function test_the_pdf_without_records_only_has_the_filters(): void
    {
        $text = self::pdf([], new ResumenAuditoria(0, 0, Desglose::Modulo, []));

        $this->assertStringContainsString(self::encoded('No hay registros con estos filtros.'), $text);
        $this->assertStringNotContainsString(self::encoded('Acciones por'), $text);
    }

    /**
     * @param  list<RegistroAuditoria>|null  $records
     */
    private static function pdf(?array $records, ?ResumenAuditoria $summary = null): string
    {
        [$charts, $indicators] = self::analysis();
        $summary ??= self::summary();
        $pdf = new AuditoriaPdf(new Issuer('ALCALDÍA', '800'), 'Sin filtros', $summary, $charts, $indicators, $records);
        $pdf->setCompression(false);

        return $pdf->render()->Output('', 'S');
    }

    private static function summary(): ResumenAuditoria
    {
        return new ResumenAuditoria(60, 2, Desglose::Modulo, [['nombre' => 'Tesoreria', 'total' => 59], ['nombre' => 'Contabilidad', 'total' => 1]]);
    }

    /**
     * @param  list<RegistroAuditoria>  $records
     */
    private static function spreadsheet(array $records, ?ResumenAuditoria $summary = null): Spreadsheet
    {
        return (new AuditoriaSpreadsheet(new Issuer('ALCALDÍA', '800'), 'Módulo: Tesoreria', $summary ?? self::summary(), ...self::analysis(), records: $records, generatedAt: '28/12/2026 10:00'))->build();
    }

    /**
     * @return array{array<string, mixed>, list<array<string, mixed>>} las gráficas y los indicadores
     */
    private static function analysis(): array
    {
        $hours = [['dia' => '2024-12-30', 'hora' => 9, 'total' => 1], ['dia' => '2025-01-08', 'hora' => 15, 'total' => 59]];
        $charts = [
            'mapa' => [
                'horas' => MapaActividad::of($hours)->days,
                'fechas' => ['desde' => '2024-12-30', 'hasta' => '2025-01-10', 'dias' => CalendarioActividad::of([['dia' => '2024-12-30', 'accion' => 'crear', 'total' => 1], ['dia' => '2025-01-08', 'accion' => '', 'total' => 59]])],
            ],
            'tiempo' => LineaTiempo::of(['2024-12-30' => 1, '2025-01-08' => 59], '2024-12-30', '2025-01-10')->toArray(),
            'desglose' => ['tipo' => 'modulo', 'cuantos' => 2, 'barras' => [['nombre' => 'Tesoreria', 'total' => 59], ['nombre' => 'Contabilidad', 'total' => 1]]],
            'acciones' => ['cuantos' => 2, 'barras' => [['nombre' => 'Sin clasificar', 'total' => 59], ['nombre' => 'Crear', 'total' => 1]]],
            'usuarios' => ['cuantos' => 2, 'barras' => [['nombre' => 'Ana', 'total' => 59]]],
            'roles' => ActividadPorRol::of([
                ['rol_id' => 1, 'rol' => 'Cajero', 'funcion' => 'Egresos', 'accion' => '', 'total' => 59],
                ['rol_id' => 2, 'rol' => 'Auxiliar', 'funcion' => 'Notas', 'accion' => 'crear', 'total' => 1],
            ], 10),
        ];
        $case = ['fecha' => '08/01/2025', 'usuario' => 'Ana', 'detectado' => '59 operaciones', 'habitual' => 'unas 2 al día', 'motivo' => 'Superó el umbral', 'filtros' => []];
        $indicators = [
            ['clave' => 'volumen', 'titulo' => 'Volumen inusual por usuario', 'cantidad' => 1, 'unidad' => 'día', 'resumen' => '', 'criterio' => 'Criterio', 'aviso' => '', 'casos' => [$case]],
            ['clave' => 'ediciones', 'titulo' => 'Ediciones repetidas', 'cantidad' => null, 'unidad' => '', 'resumen' => '', 'criterio' => 'Criterio', 'aviso' => 'La acción elegida en los filtros no es Editar.', 'casos' => []],
        ];

        return [$charts, $indicators];
    }

    /** El texto como queda en el PDF con las fuentes básicas de TCPDF. */
    private static function encoded(string $text): string
    {
        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    /**
     * @return list<RegistroAuditoria>
     */
    private static function records(int $count): array
    {
        return array_map(
            static fn (int $id): RegistroAuditoria => new RegistroAuditoria($id, 'Tesoreria', 'Egresos', 'Egresos ccpet', '', 'Ana', 'Cajero', '0245', '2026-12-18 15:42:10', '1.1.1.1', false),
            range(1, $count),
        );
    }
}
