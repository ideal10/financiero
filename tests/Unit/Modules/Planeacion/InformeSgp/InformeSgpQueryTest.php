<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\InformeSgp;

use App\Pdf\Issuer;
use Modules\Planeacion\InformeSgp\FuenteSgp;
use Modules\Planeacion\InformeSgp\InformeSgp;
use Modules\Planeacion\InformeSgp\InformeSgpPdf;
use Modules\Planeacion\InformeSgp\InformeSgpQuery;
use Modules\Planeacion\InformeSgp\InformeSgpSpreadsheet;
use Modules\Planeacion\InformeSgp\LineaSgp;
use Modules\Planeacion\InformeSgp\ModoSgp;
use Modules\Planeacion\InformeSgp\SgpSearch;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/**
 * El proyecto tiene en el banco, además de sus fuentes propias, $300 de
 * Propósito general en la meta 24.1 y $100 en la 24.2, del mismo indicador.
 */
final class InformeSgpQueryTest extends TestCase
{
    use CicloDeProyecto;

    private const string SGP = '1.2.4.3.03';

    private function preparar(): void
    {
        $this->proyecto();
        $this->db->statement("ALTER TABLE ccpetproductos ADD producto VARCHAR(200) NOT NULL DEFAULT 'Vías'");
        $this->db->table('ccpet_fuentes_cuipo')->insert(['codigo_fuente' => self::SGP, 'nombre' => 'SGP libre inversión']);
        $this->db->table('plan_banco_proyectos')->update(['responsable' => 1]);
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '240900100', 'codigo' => '24.2', 'nombre' => 'Pintar', 'cantidad' => 9, 'cuatrenio' => '[{"periodo":"2026","cantidad":"0"}]']);
        foreach (['24.1 ' => 300, '24.2' => 100] as $meta => $valor) {
            $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => $meta, 'fuente' => self::SGP, 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => $valor]);
        }
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<Movimiento>|null  $gastos
     */
    private function informe(array $filtros = [], ?array $gastos = null): InformeSgp
    {
        return (new InformeSgpQuery($this->db))->conMovimientos(SgpSearch::fromInput($filtros + ['vigencia' => '2026'], '2026-12-26'), $gastos ?? [
            self::gasto('inicial', 400),
            self::gasto('rp', 100.01),
            self::gasto('cxp', 80),
            self::gasto('inicial', 50, '1.3.3.8.03'),
            self::gasto('inicial', 900, '1.1'),
            Movimiento::funcionamiento('inicial', 60, '2.1', self::SGP, '01', '1', 'CSF'),
            Movimiento::funcionamiento('rp', 20, '2.1', self::SGP, '01', '1', 'CSF'),
        ], [
            new MovimientoIngreso('inicial', 460, '1.1', '01', '1', self::SGP, 'CSF'),
            new MovimientoIngreso('recaudo', 90, '1.1', '01', '1', self::SGP, 'CSF'),
            new MovimientoIngreso('recaudo', 5, '1.1', '01', '1', '1.3.2.2.08', 'CSF'),
            new MovimientoIngreso('recaudo', 700, '1.1', '01', '1', '1.1', 'CSF'),
        ], '2026-12-26');
    }

    private static function gasto(string $columna, float $valor, string $fuente = self::SGP, string $vigenciaGasto = '1'): Movimiento
    {
        return Movimiento::inversion($columna, $valor, '240900100', self::BPIN, $fuente, '01', $vigenciaGasto, 'CSF');
    }

    public function test_solo_trae_el_sgp_y_reparte_entre_las_metas_lo_que_presupuesto_no_separa(): void
    {
        $this->preparar();

        $lineas = $this->informe()->lineas();

        $this->assertSame([
            ['24.1', self::SGP, true, 300.0, 300.0, 75.01, 60.0],
            ['24.2', self::SGP, true, 100.0, 100.0, 25.0, 20.0],
            ['', '1.3.3.8.03', false, 0.0, 50.0, 0.0, 0.0],
        ], array_map(static fn (LineaSgp $linea): array => [$linea->meta, $linea->fuente, $linea->repartido, ...array_map(static fn (string $campo): float => $linea->valores[$campo], ['banco', 'definitivo', 'rp', 'cxp'])], $lineas));
        $this->assertSame(['VÍAS SEGURAS', 'Secretaría de Obras', 'SOCIAL', 'Transporte', 'Seguridad vial', 'Señalizar vías', 30.0], [$lineas[0]->proyecto, $lineas[0]->responsable, $lineas[0]->linea(), $lineas[0]->nombreSector, $lineas[0]->nombrePrograma, $lineas[0]->nombreMeta, $lineas[0]->programado]);
        $this->assertSame([0.2, 'E', 'N'], [$lineas[0]->ejecucion(), $lineas[0]->estado()->value, $lineas[2]->estado()->value]);
    }

    public function test_el_cumplimiento_no_cuenta_los_certificados_anulados(): void
    {
        $this->preparar();
        foreach (['CE' => 12, 'N' => 7] as $estado => $cantidad) {
            $id = $this->db->table('contrasolicitudproyecto')->insertGetId(['estado' => $estado, 'vigencia' => '2026', 'fecha' => '2026-06-15']);
            $this->db->table('plan_certificado_metas')->insert(['cab_id' => $id, 'codigo' => '24.1', 'indicador' => '240900100', 'periodo' => '2026', 'cantidad' => $cantidad, 'banco_proyecto_id' => 1]);
        }

        [$una, $sinProgramar] = $this->informe()->lineas();

        $this->assertSame([12.0, 0.4], [$una->cantidadCertificada, $una->avance()]);
        $this->assertNull($sinProgramar->avance());
        // Antes del certificado no había nada certificado.
        $this->assertSame([12.0, 0.0], [$this->informe(['corte' => '2026-06-15'])->lineas()[0]->cantidadCertificada, $this->informe(['corte' => '2026-06-14'])->lineas()[0]->cantidadCertificada]);
    }

    public function test_cuenta_las_vigencias_futuras_de_la_vigencia_y_no_las_reservas(): void
    {
        $this->preparar();

        $informe = $this->informe(gastos: [self::gasto('inicial', 400), self::gasto('inicial', 60, vigenciaGasto: '4'), self::gasto('rp', 60, vigenciaGasto: '4'), self::gasto('inicial', 20, vigenciaGasto: '2')]);

        $this->assertSame([460.0, 60.0, 400.0], [$informe->fuentes()[0]->inversion, $informe->fuentes()[0]->rp, $informe->fuentes()[0]->saldo()]);
        // Con ellas, el gasto es igual al ingreso: no hay aviso.
        $this->assertStringNotContainsString('no son iguales', implode(' ', $informe->avisos()));
    }

    public function test_un_bpin_repetido_en_otro_plan_no_cambia_las_metas_del_que_tiene_los_recursos(): void
    {
        $this->preparar();
        $this->db->table('plan_banco_proyectos')->insert(['pdt_id' => 3, 'bpin' => self::BPIN, 'objeto' => 'prueba', 'estado_proyecto' => 'viabilizado', 'sector' => '24', 'programa' => '2409', 'dependencia' => '01']);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 2, 'indicador' => '240900100', 'meta' => '1', 'fuente' => self::SGP, 'medio_pago' => 'CSF', 'vigencia' => '2028', 'valor' => 14]);

        [$linea] = $this->informe()->lineas();

        $this->assertSame(['VÍAS SEGURAS', 'Secretaría de Obras', 'Señalizar vías', 30.0], [$linea->proyecto, $linea->responsable, $linea->nombreMeta, $linea->programado]);
    }

    public function test_avisa_lo_certificado_con_una_fuente_que_el_proyecto_no_tiene(): void
    {
        $this->preparar();
        $solicitud = $this->solicitar(['1.1' => 600]);
        $this->certificar($solicitud);
        $this->db->table('plan_solicitud_proyectos_det')->where('solicitud_id', $solicitud)->update(['fuente' => '1.2.4.2.01']);

        $this->assertContains('Certificado con una fuente que el proyecto no tiene en el banco ni en Presupuesto: '.self::BPIN.', indicador 240900100, 1.2.4.2.01 CSF ($600.00).', $this->informe()->avisos());
    }

    public function test_la_fecha_de_corte(): void
    {
        $corte = static fn (array $filtros): string => SgpSearch::fromInput($filtros, '2026-12-26')->corte;

        $this->assertSame(
            ['2026-12-26', '2025-12-31', '2026-03-31', '2026-12-26', '2026-12-26'],
            [$corte([]), $corte(['vigencia' => '2025']), $corte(['corte' => '2026-03-31']), $corte(['corte' => '2025-03-31']), $corte(['corte' => '2026-02-30'])],
        );
        $this->preparar();
        $this->assertStringContainsString('Corte: 31/03/2026', $this->informe(['corte' => '2026-03-31'])->descripcion(porFuente: true));
    }

    public function test_cada_fuente_con_lo_que_entro_y_se_gasto(): void
    {
        $this->preparar();

        $informe = $this->informe();

        $this->assertSame([[self::SGP, 460.0, 90.0, 400.0, 400.0, 60.0, 120.01, 339.99, -30.01], ['1.3.2.2.08', 0.0, 5.0, 0.0, 0.0, 0.0, 0.0, 0.0, 5.0], ['1.3.3.8.03', 0.0, 0.0, 0.0, 50.0, 0.0, 0.0, 50.0, 0.0]], array_map(
            static fn (FuenteSgp $fuente): array => [$fuente->codigo, $fuente->ingresos, $fuente->recaudo, $fuente->banco, $fuente->inversion, $fuente->funcionamiento, $fuente->rp, $fuente->saldo(), $fuente->disponible()],
            $informe->fuentes(),
        ));
        $this->assertSame([
            'Se comprometió más de lo recaudado: 1.2.4.3.03 ($30.01).',
            'Recaudado sin gasto presupuestado: 1.3.2.2.08 ($5.00).',
            'El presupuesto de ingresos y el de gastos no son iguales: 1.3.3.8.03 ($50.00).',
            'Recursos en Presupuesto que no están en el banco de proyectos, y salen sin meta: 1 ($50.00).',
            'Metas con recursos del SGP sin cantidad programada para 2026: 24.2.',
        ], $informe->avisos());
    }

    public function test_los_filtros(): void
    {
        $this->preparar();
        $cuantas = fn (array $filtros): int => count($this->informe($filtros)->lineas());

        $this->assertSame([3, 0, 1, 2, 1, 2, 0, 1], [
            $cuantas(['participacion' => 'proposito-general']), $cuantas(['participacion' => 'salud']), $cuantas(['recurso' => 'B']), $cuantas(['linea' => '1']),
            $cuantas(['texto' => 'pintar vias']), $cuantas(['estado' => 'E']), $cuantas(['responsable' => 'OTRO']), $cuantas(['estado' => 'N']),
        ]);
        $porEstado = $this->informe(['estado' => 'N']);
        $this->assertSame(['N' => 1, 'E' => 2, 'P' => 0], $porEstado->estados());
        // El resumen por fuente no se reduce con los filtros de los proyectos.
        $this->assertCount(3, $porEstado->fuentes());
        $this->assertStringContainsString('Estado: Sin comprometer', $porEstado->descripcion());
        $this->assertStringNotContainsString('Estado', $porEstado->descripcion(porFuente: true));
        $this->assertSame([['codigo' => '1', 'nombre' => 'SOCIAL']], $porEstado->opciones()['lineas']);
    }

    public function test_el_excel_y_el_pdf_llevan_los_tres_modos(): void
    {
        $this->preparar();
        $informe = $this->informe();
        $entidad = new Issuer('Municipio', '1');
        foreach ([
            // Lo presupuestado sin comprometer: 450 - 100.01.
            [ModoSgp::Resumido, '24.1', '349.99', 'Subtotal del proyecto'],
            [ModoSgp::Detallado, '24.1', '349.99', 'Línea estratégica'],
            [ModoSgp::PorFuente, self::SGP, '-30.01', 'Funcionamiento'],
        ] as [$modo, $codigo, $valor, $texto]) {
            $hoja = (new InformeSgpSpreadsheet($entidad, $informe, $modo, '26/12/2026'))->build()->getActiveSheet()->toArray(formatData: false);
            $celdas = implode('|', array_map(strval(...), array_merge(...$hoja)));
            $pdf = (new InformeSgpPdf($entidad, $informe, $modo))->build();
            $pdf->setCompression(false);
            $impreso = $pdf->render()->Output('', 'S');

            $this->assertStringContainsString($codigo, $celdas);
            $this->assertStringContainsString($valor, $celdas);
            $this->assertStringContainsString($texto, $celdas);
            $this->assertStringContainsString($valor, $impreso);
        }
    }

    public function test_sin_el_sgp_queda_vacio(): void
    {
        $this->proyecto();
        $this->db->statement("ALTER TABLE ccpetproductos ADD producto VARCHAR(200) NOT NULL DEFAULT ''");

        $informe = (new InformeSgpQuery($this->db))->conMovimientos(SgpSearch::fromInput([], '2026-12-26'), [], [], '2026-12-26');

        $this->assertSame([[], [], []], [$informe->lineas(), $informe->fuentes(), $informe->avisos()]);
    }
}
