<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\MetaSeguida;
use Modules\Planeacion\SeguimientoPdt\ParteSeguimiento;
use Modules\Planeacion\SeguimientoPdt\ProyectoDeMeta;
use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdt;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtPdf;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtQuery;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtSpreadsheet;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/**
 * Además de la meta 24.1 (30 en 2026) del proyecto, el plan tiene la 24.2, que
 * comparte con ella indicador y fuente, y la 24.3, sin proyecto.
 */
final class SeguimientoPdtQueryTest extends TestCase
{
    use CicloDeProyecto;

    private const string FUENTE = '1.2.4.3.03';

    private const array PLAN = ['id' => 1, 'nombre' => 'PLAN', 'vigencias' => ['2025', '2026']];

    private function preparar(): void
    {
        $this->proyecto();
        $this->db->statement("ALTER TABLE ccpetproductos ADD producto VARCHAR(200) NOT NULL DEFAULT 'Vías'");
        $this->db->table('plan_banco_proyectos')->update(['responsable' => 1]);
        $this->db->table('plan_banco_proyectos_det')->delete();
        foreach (['24.2' => 'Pintar', '24.3' => 'Podar'] as $codigo => $nombre) {
            $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '240900100', 'codigo' => $codigo, 'nombre' => $nombre, 'cantidad' => 9, 'cuatrenio' => '[{"periodo":"2026","cantidad":"9"}]']);
        }
        foreach (['24.1' => 300, '24.2' => 100] as $meta => $valor) {
            $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => $meta, 'fuente' => self::FUENTE, 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => $valor]);
        }
        foreach ([['CE', '24.1', 12], ['N', '24.1', 7], ['CE', '24.2', 18]] as [$estado, $codigo, $cantidad]) {
            $id = $this->db->table('contrasolicitudproyecto')->insertGetId(['estado' => $estado, 'vigencia' => '2026']);
            $this->db->table('plan_certificado_metas')->insert(['cab_id' => $id, 'codigo' => $codigo, 'indicador' => '240900100', 'periodo' => '2026', 'cantidad' => $cantidad, 'banco_proyecto_id' => 1]);
        }
    }

    /**
     * @param  array<string, string>  $filtros
     */
    private function seguimiento(array $filtros = []): SeguimientoPdt
    {
        $gasto = static fn (string $columna, float $valor, string $fuente = self::FUENTE): Movimiento => Movimiento::inversion($columna, $valor, '240900100', self::BPIN, $fuente, '01', '1', 'CSF');
        $proyectos = (new RadiografiaQuery($this->db))->conEjecucion([$gasto('inicial', 400), $gasto('rp', 200), $gasto('cxp', 80), $gasto('inicial', 50, '1.1')], '2026', '2026-12-26');

        return (new SeguimientoPdtQuery($this->db))->conProyectos(SeguimientoSearch::fromInput($filtros, [self::PLAN], '2026-12-26'), self::PLAN, ['2026' => $proyectos]);
    }

    public function test_cada_meta_con_lo_certificado_sin_anulados_y_su_parte_del_presupuesto(): void
    {
        $this->preparar();

        $metas = $this->seguimiento()->metas();

        $this->assertSame([
            ['24.1', 30.0, 12.0, 0.4, 'bajo', 300.0, 60.0],
            ['24.2', 9.0, 18.0, 2.0, 'sobresaliente', 100.0, 20.0],
            ['24.3', 9.0, 0.0, 0.0, 'critico', 0.0, 0.0],
        ], array_map(static fn (MetaSeguida $meta): array => [$meta->meta->codigo, $meta->programado(), $meta->certificado(), $meta->avance(), $meta->rango()->value, $meta->valores()['definitivo'], $meta->valores()['cxp']], $metas));
        $this->assertSame([[self::BPIN, 12.0, true]], array_map(static fn (ProyectoDeMeta $proyecto): array => [$proyecto->bpin, $proyecto->certificado, $proyecto->repartido], $metas[0]->proyectos));
        $this->assertSame(['Secretaría de Obras', '', 'SOCIAL'], [$metas[0]->responsable(), $metas[2]->responsable(), $metas[0]->linea()]);
    }

    public function test_el_resumen_no_deja_que_una_meta_superada_tape_a_las_demas(): void
    {
        $this->preparar();

        $seguimiento = $this->seguimiento();

        // (40 % + 100 % + 0 %) / 3
        $this->assertSame([0.4667, 1, 3], [$seguimiento->total()->avance(), $seguimiento->total()->cumplidas(), $seguimiento->total()->cantidad()]);
        $this->assertSame([['Secretaría de Obras', 2], ['Sin dependencia', 1]], array_map(static fn (ResumenMetas $resumen): array => [$resumen->nombre, $resumen->cantidad()], $seguimiento->resumen(GrupoSeguimiento::Responsable)));
    }

    public function test_los_avisos_son_de_todo_el_plan(): void
    {
        $this->preparar();

        $avisos = $this->seguimiento(['texto' => 'nada']);

        $this->assertSame([], $avisos->metas());
        $textos = implode("\n", $avisos->avisos());
        // Planeación decide a qué metas les asigna recursos: la 24.3, sin proyecto, no se avisa.
        $this->assertStringNotContainsString('24.3', $textos);
        $this->assertStringContainsString('certificadas: 1 (24.2).', $textos);
        $this->assertStringContainsString('no está en ninguna meta de este plan: $50.00.', $textos);
    }

    public function test_los_filtros(): void
    {
        $this->preparar();
        $cuantas = fn (array $filtros): int => count($this->seguimiento($filtros)->metas());

        $this->assertSame([1, 2, 1, 1, 3, 0, 2, 0], [
            $cuantas(['texto' => 'podar']), $cuantas(['texto' => self::BPIN]), $cuantas(['recursos' => 'S']), $cuantas(['estado' => 'bajo']),
            $cuantas(['linea' => '1']), $cuantas(['sector' => '99']), $cuantas(['responsable' => 'Secretaría de Obras']), $cuantas(['programa' => '9999']),
        ]);
        $porEstado = $this->seguimiento(['estado' => 'bajo']);
        $this->assertSame(['critico' => 1, 'bajo' => 1, 'medio' => 0, 'satisfactorio' => 0, 'sobresaliente' => 1, 'sin_programacion' => 0], $porEstado->rangos());
        $this->assertStringContainsString('Rango: Bajo', $porEstado->descripcion());
    }

    public function test_la_vigencia_y_el_plan_que_no_valen_son_los_del_ano_actual(): void
    {
        $elegido = static fn (array $filtros, string $hoy = '2026-12-26'): array => [($search = SeguimientoSearch::fromInput($filtros, [['id' => 7, 'nombre' => '', 'vigencias' => ['2020', '2021']], self::PLAN], $hoy))->plan, $search->vigencia];

        $this->assertSame([1, '2026'], $elegido([]));
        $this->assertSame([1, '2026'], $elegido(['plan' => '99', 'vigencia' => "2026' OR 1"]));
        $this->assertSame([7, '2020'], $elegido(['plan' => '7', 'vigencia' => '2026']));
        $this->assertSame([1, ''], $elegido(['vigencia' => 'todas']));
        $this->assertSame([7, '2020'], $elegido([], '2040-01-01'));
    }

    public function test_un_plan_indicativo_inactivo_no_trae_sus_metas(): void
    {
        $this->preparar();
        $this->db->table('plan_indicativo_cab')->update(['estado' => 'N']);

        $this->assertSame([], $this->seguimiento()->metas());
    }

    public function test_la_fecha_de_corte(): void
    {
        $corte = static fn (array $filtros, string $hoy = '2026-12-26'): string => SeguimientoSearch::fromInput($filtros, [self::PLAN], $hoy)->corte;

        $this->assertSame(['2026-12-26', '2025-12-31', '2026-03-31', '2026-12-26'], [$corte([]), $corte(['vigencia' => '2025']), $corte(['corte' => '2026-03-31']), $corte(['corte' => '2025-03-31'])]);
        // En el cuatrienio vale cualquier día del plan.
        $this->assertSame(['2025-03-31', '2026-12-26', '2026-12-31'], [$corte(['vigencia' => 'todas', 'corte' => '2025-03-31']), $corte(['vigencia' => 'todas', 'corte' => '2024-03-31']), $corte(['vigencia' => 'todas'], '2040-01-01')]);
    }

    public function test_lo_certificado_despues_del_corte_no_cuenta(): void
    {
        $this->preparar();
        $this->db->table('contrasolicitudproyecto')->update(['fecha' => '2026-06-15']);
        $certificado = fn (string $corte): float => $this->seguimiento(['corte' => $corte])->metas()[0]->certificado();

        $this->assertSame([0.0, 12.0], [$certificado('2026-06-14'), $certificado('2026-06-15')]);
        $this->assertStringContainsString('Corte: 14/06/2026', $this->seguimiento(['corte' => '2026-06-14'])->descripcion());
    }

    public function test_una_meta_sin_programacion_no_tiene_avance_ni_baja_el_promedio(): void
    {
        $this->preparar();
        $this->db->table('plan_indicativo_det_metas')->where('codigo', '24.3')->update(['cuatrenio' => '[{"periodo":"2026","cantidad":"0"}]']);

        $seguimiento = $this->seguimiento();

        $this->assertSame([null, RangoAvance::SinProgramacion], [$seguimiento->metas()[2]->avance(), $seguimiento->metas()[2]->rango()]);
        // (40 % + 100 %) / 2
        $this->assertSame(0.7, $seguimiento->total()->avance());
    }

    public function test_el_avance_financiero_es_solo_de_las_metas_con_recursos(): void
    {
        $this->preparar();

        $seguimiento = $this->seguimiento();

        $this->assertSame(['24.1', '24.2'], array_map(static fn (MetaSeguida $meta): string => $meta->meta->codigo, $seguimiento->metasConRecursos()));
        $this->assertSame([2, 3], [$seguimiento->total()->conRecursos(), $seguimiento->total()->cantidad()]);
    }

    public function test_el_excel_lleva_las_dos_partes_y_el_pdf_la_elegida(): void
    {
        $this->preparar();
        $seguimiento = $this->seguimiento();
        $entidad = new Issuer('Municipio', '1');
        $impreso = static function (?GrupoSeguimiento $grupo, ParteSeguimiento $parte) use ($entidad, $seguimiento): string {
            $pdf = (new SeguimientoPdtPdf($entidad, $seguimiento, $grupo, $parte))->build();
            $pdf->setCompression(false);

            return $pdf->render()->Output('', 'S');
        };
        foreach ([[null, '24.3'], [GrupoSeguimiento::Linea, 'SOCIAL']] as [$grupo, $texto]) {
            $hoja = (new SeguimientoPdtSpreadsheet($entidad, $seguimiento, $grupo, '26/12/2026'))->build()->getActiveSheet()->toArray(formatData: false);
            $celdas = implode('|', array_map(strval(...), array_merge(...$hoja)));
            // El total: presupuesto 400, comprometido 200, obligado 80, pagado 0 y por comprometer 200.
            $this->assertStringContainsString('400|', $celdas);
            $this->assertStringContainsString('200|80|0|200', $celdas);
            $this->assertStringContainsString($texto, $celdas);

            $this->assertStringContainsString('46.67', $impreso($grupo, ParteSeguimiento::Fisico));
            $this->assertStringNotContainsString('400.00', $impreso($grupo, ParteSeguimiento::Fisico));
            $this->assertStringContainsString('400.00', $impreso($grupo, ParteSeguimiento::Financiero));
        }
        $this->assertStringContainsString('24.3', $impreso(null, ParteSeguimiento::Fisico));
        $this->assertStringNotContainsString('24.3', $impreso(null, ParteSeguimiento::Financiero));
        $this->assertSame(['seguimiento_pdt_fisico_2026.pdf', 'seguimiento_pdt_por_linea_2026.xlsx'], [$seguimiento->nombreArchivo(null, 'pdf', ParteSeguimiento::desde('x')), $seguimiento->nombreArchivo(GrupoSeguimiento::Linea, 'xlsx')]);
    }
}
