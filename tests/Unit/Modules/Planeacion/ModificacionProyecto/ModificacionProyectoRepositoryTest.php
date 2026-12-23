<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ModificacionProyecto;

use App\Pdf\Issuer;
use Modules\Planeacion\ModificacionProyecto\ListadoModificacionesSpreadsheet;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoPdf;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoSearch;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoSpreadsheet;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class ModificacionProyectoRepositoryTest extends TestCase
{
    use ProyectosEnBanco;

    public function test_un_acto_sale_una_vez_por_modificacion_con_lo_que_le_falta(): void
    {
        $this->acto(3, ['valoradicion' => 100, 'valortraslado' => 50, 'numero_acuerdo' => 'Regalías'], planeacion: true);
        $this->acto(4, ['valorreduccion' => 70, 'estado' => 'F', 'fecha' => '2026-05-01'], planeacion: true);
        $this->acto(5, ['valoradicion' => 10, 'estado' => 'N'], planeacion: true);
        $this->guardar(1, 1, [self::rubro(100)]);
        // Del traslado cuenta el lado que lleva menos.
        $this->guardar(3, 1, [self::rubro(50, ['tipo' => 'R'])]);

        $this->assertSame(['2/2' => 'F', '1/1' => 'C', '3/1' => 'S'], $this->buscar([]));
        $this->assertSame(['1/1' => 'C', '3/1' => 'S'], $this->buscar(['numero' => '3', 'estado' => 'F']));
        $this->assertSame(['3/1' => 'S'], $this->buscar(['texto' => 'regal', 'modificacion' => '3', 'fecha_inicial' => '2026-12-01']));
        $this->assertSame(['2/2' => 'F'], $this->buscar(['fecha_inicial' => '2026-04-01']));
        $this->assertSame(['3/1' => 'S'], $this->buscar(['valor' => '50']));
        $this->assertSame(['3/1' => 'S'], $this->buscar(['estado' => 'S']));
        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 50.0], 'C' => ['count' => 1, 'amount' => 100.0], 'F' => ['count' => 1, 'amount' => 70.0]],
            $this->repository()->statusTotals(ModificacionProyectoSearch::fromInput(['estado' => 'F'])),
        );
        $this->assertSame(['tipo' => 2, 'acto' => 2], $this->repository()->ultima());
        $this->assertSame([['id' => 1]], $this->repository()->ids(TipoModificacion::Adicion));
        $this->assertSame([[1, 100.0]], array_map(static fn (array $acto): array => [$acto['id'], $acto['registrado']], $this->repository()->pendientes(TipoModificacion::Adicion)));
        $this->assertSame([], $this->repository()->pendientes(TipoModificacion::Reduccion));
        $this->assertNull($this->repository()->acto(TipoModificacion::Adicion, 3));
        $this->assertNull($this->repository()->acto(TipoModificacion::Reduccion, 1));
    }

    public function test_un_rubro_guardado_en_dos_filas_se_lee_como_uno(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 100], planeacion: true);
        foreach ([30, 20.5] as $valor) {
            $this->filaDetalle($this->db, 'plan_adiciones', $acto, ['cuenta' => '', 'bpim' => '2026000001', 'programatico' => '4003017000', 'meta' => '7', 'valor' => $valor]);
        }

        $lineas = $this->repository()->lineas(TipoModificacion::Adicion, $acto);

        $this->assertSame([[50.5, '7']], array_map(static fn ($linea): array => [$linea->valor, $linea->meta], $lineas));
    }

    public function test_los_rubros_del_banco_salen_una_vez_con_sus_nombres_su_meta_y_su_saldo(): void
    {
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'valor' => 9, 'indicador' => '4003017000', 'meta' => '7', 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'vigencia' => '2027']);
        $this->db->table('plan_banco_proyectos')->insert(['id' => 2, 'bpin' => '2026000002', 'objeto' => 'Sin inscribir', 'inscrito' => 0]);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 2, 'valor' => 9, 'indicador' => '4003017000', 'meta' => '7', 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'vigencia' => '2026']);

        $encontrado = $this->rubros()->buscar('acueducto', '2026', 'R', 1, 25);

        $this->assertSame(2, $encontrado['total']);
        $this->assertSame(['1.2.1', 1000.0, '7', 'R', 'Acueducto rural', 'Acueductos construidos', 'Ingresos corrientes'], [
            $encontrado['rows'][0]['fuente'], $encontrado['rows'][0]['saldo'], $encontrado['rows'][0]['meta'], $encontrado['rows'][0]['tipo'],
            $encontrado['rows'][0]['nombre_proyecto'], $encontrado['rows'][0]['nombre_indicador'], $encontrado['rows'][0]['nombre_fuente'],
        ]);
        $this->assertSame([1, 0], [$this->rubros()->buscar('1.3.2', '2026', 'G', 1, 25)['total'], $this->rubros()->buscar('%', '2026', 'G', 1, 25)['total']]);
        $this->assertCount(1, $this->rubros()->buscar('', '2026', 'G', 2, 1)['rows']);
    }

    public function test_el_pdf_y_los_excel_llevan_los_rubros_y_los_totales(): void
    {
        $id = $this->acto(3, ['valortraslado' => 50], planeacion: true);
        $this->guardar(3, $id, [self::rubro(50, ['tipo' => 'R']), self::rubro(50, ['tipo' => 'C', 'fuente' => '1.3.2'])]);
        $acto = $this->repository()->acto(TipoModificacion::Traslado, $id);
        $this->assertNotNull($acto);
        $lineas = array_map($this->rubros()->describir(...), $this->repository()->lineas(TipoModificacion::Traslado, $id));
        $entidad = new Issuer('MUNICIPIO', '800');

        $pdf = (new ModificacionProyectoPdf($entidad, $acto, TipoModificacion::Traslado, $lineas))->render();
        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF', $pdf->Output('', 'S'));

        $excel = new ModificacionProyectoSpreadsheet($entidad, $acto, TipoModificacion::Traslado, $lineas, '23/12/2026 10:00');
        $this->assertSame('traslado_proyecto_3.xlsx', $excel->fileName());
        $texto = self::celdas($excel->build());
        foreach (['Traslado al proyecto', 'Contracrédito', 'Acueducto rural', '4003017000'] as $esperado) {
            $this->assertStringContainsStringIgnoringCase($esperado, $texto);
        }

        $search = ModificacionProyectoSearch::fromInput(['por_pagina' => '', 'modificacion' => '3']);
        $listado = self::celdas((new ListadoModificacionesSpreadsheet($entidad, $search, $this->repository()->search($search)['rows'], '23/12/2026 10:00'))->build());
        $this->assertStringContainsString('Modificación: Traslado', $listado);
        $this->assertStringContainsString('PENDIENTE DE FINALIZAR', $listado);
    }

    private static function celdas(Spreadsheet $libro): string
    {
        return (string) json_encode($libro->getActiveSheet()->toArray(formatData: false), JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>  documento => estado
     */
    private function buscar(array $input): array
    {
        return array_column($this->repository()->search(ModificacionProyectoSearch::fromInput($input))['rows'], 'status', 'id');
    }
}
