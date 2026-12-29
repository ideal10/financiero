<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\RadiografiaProyecto;

use Modules\Planeacion\RadiografiaProyecto\FichaQuery;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/** El proyecto tiene en el banco $1.000 de la fuente 1.1 y $500 de la 1.2. */
final class RadiografiaQueryTest extends TestCase
{
    use CicloDeProyecto;

    public function test_junta_el_banco_con_la_ejecucion_sin_mirar_la_meta(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.2', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 200]);

        [$proyecto] = $this->leer([self::movimiento('inicial', 900), self::movimiento('adicion', 100), self::movimiento('cdp', 300), self::movimiento('inicial', 70, fuente: '1.9')]);

        $this->assertSame([1, self::BPIN, '2409 - Seguridad vial', true, true], [$proyecto->id, $proyecto->bpin, $proyecto->programa, $proyecto->activo, $proyecto->inscrito]);
        $this->assertSame([['1.1', 1200.0, 1000.0, 200.0], ['1.2', 500.0, 0.0, 500.0], ['1.9', null, 70.0, -70.0]], array_map(
            static fn ($rubro): array => [$rubro->fuente, $rubro->proyectado, $rubro->presupuesto->definitivo(), $rubro->diferencia()],
            $proyecto->rubros,
        ));
        $this->assertSame(['24.1 - Señalizar vías', '24.2'], $proyecto->rubros[0]->metas);
        $this->assertSame([630.0, 770.0], [$proyecto->totales()['diferencia'], $proyecto->descuadre()]);
        // 700 de la 1.1; lo que no está en el banco no se puede solicitar.
        $this->assertSame(700.0, $proyecto->disponible());
    }

    public function test_un_bpin_que_solo_esta_en_presupuesto_tambien_sale(): void
    {
        $this->proyecto();
        $this->db->table('ccpproyectospresupuesto')->insert(['idunidadej' => '01', 'codigo' => '999', 'vigencia' => 2026, 'nombre' => 'VIEJO']);

        $proyectos = $this->leer([self::movimiento('inicial', 50, '999'), self::movimiento('inicial', 0, '888'), Movimiento::funcionamiento('inicial', 10, '2.1', '1.1', '01', '1', 'CSF')]);

        $this->assertSame([self::BPIN, '999'], array_map(static fn (Radiografia $proyecto): string => $proyecto->bpin, $proyectos));
        $this->assertSame([0, 'VIEJO', '2409 - Seguridad vial', false], [$proyectos[1]->id, $proyectos[1]->nombre, $proyectos[1]->programa, $proyectos[1]->activo]);
    }

    public function test_el_presupuesto_del_ano_lleva_las_vigencias_futuras_y_no_las_reservas(): void
    {
        $gasto = static fn (string $vigencia): Movimiento => Movimiento::inversion('inicial', 1, '240900100', self::BPIN, '1.1', '01', $vigencia, 'CSF');

        $this->assertSame(['1', '4 '], array_column(RadiografiaQuery::delPresupuesto(array_map($gasto, ['1', '2', '3', '4 ', '5', '6', '7'])), 'vigenciaGasto'));
    }

    public function test_las_solicitudes_y_los_certificados_con_su_estado(): void
    {
        $this->proyecto();
        $certificada = $this->solicitar(['1.1' => 600]);
        $this->certificar($certificada);
        $devuelta = $this->solicitar(['1.1' => 100, '1.2' => 50]);
        $this->certificados()->anular($this->certificar($devuelta), '2026', self::auditoria(), 'p');
        $this->solicitudes()->anular($this->solicitar(['1.2' => 10]), self::auditoria(), 'p');

        [$proyecto] = $this->leer([self::movimiento('inicial', 1000)]);

        $this->assertSame([[3, 'N', 0, []], [2, 'S', 0, [2]], [1, 'A', 1, []]], array_map(static fn ($s): array => [$s->numero, $s->estado->value, $s->certificado, $s->anulados], $proyecto->solicitudes));
        $this->assertSame([600.0, 150.0], [$proyecto->certificado(), $proyecto->solicitado()]);
        $this->assertSame(EstadoSolicitud::Vencida, $this->leer([], '2027-06-01')[0]->solicitudes[1]->estado);
    }

    public function test_las_modificaciones_de_los_dos_lados_sin_las_anuladas(): void
    {
        $this->proyecto();
        $acto = $this->db->table('plan_acuerdos')->insertGetId(['consecutivo' => 7, 'numero_acuerdo' => 'Dec. 7', 'fecha' => '2026-03-01', 'vigencia' => '2026', 'estado' => 'S']);
        $anulado = $this->db->table('plan_acuerdos')->insertGetId(['consecutivo' => 8, 'fecha' => '2026-03-02', 'vigencia' => '2026', 'estado' => 'N']);
        $enPresupuesto = $this->db->table('ccpetacuerdos')->insertGetId(['consecutivo' => 90, 'fecha' => '2026-04-01', 'estado' => 'F', 'plan_acuerdo_id' => $acto]);
        $rubro = ['bpim' => self::BPIN, 'seccion_presupuestal' => '01', 'vigencia' => '2026', 'codigo_vigenciag' => '1', 'programatico' => '240900100', 'fuente' => '1.1', 'medio_pago' => 'CSF'];
        $this->db->table('plan_traslados')->insert(['id_acuerdo' => $acto, 'valor' => 40, 'tipo' => 'R'] + $rubro);
        $this->db->table('plan_adiciones')->insert(['id_acuerdo' => $anulado, 'valor' => 99] + $rubro);
        $this->db->table('ccpet_traslados')->insert(['id_acuerdo' => $enPresupuesto, 'valor' => 30, 'tipo' => 'R'] + $rubro);

        [$proyecto] = $this->leer([]);

        $this->assertSame([['Contracrédito', -40.0, '7', true, 0], ['Contracrédito', -30.0, '90', false, $acto]], array_map(
            static fn ($m): array => [$m->nombre(), $m->movimiento(), $m->consecutivo, $m->planeacion, $m->actoPlaneacion],
            $proyecto->modificaciones,
        ));
    }

    public function test_con_un_registro_anulado_y_otro_activo_vale_el_activo(): void
    {
        $this->proyecto();
        $anulado = $this->db->table('plan_banco_proyectos')->insertGetId(['pdt_id' => 1, 'bpin' => self::BPIN, 'objeto' => 'ANULADO', 'estado_proyecto' => '', 'estado' => 'N', 'dependencia' => '01']);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => $anulado, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 5000]);

        [$proyecto] = $this->leer([]);

        $this->assertSame([1, 1500.0], [$proyecto->id, $proyecto->proyectado()]);
    }

    public function test_la_ficha_trae_lo_registrado_en_planeacion(): void
    {
        $this->proyecto();
        $this->db->table('pptouniejecu')->insert(['id_cc' => '01', 'nombre' => 'Alcaldía']);
        $this->db->table('plan_banco_proyectos_det_actividades')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'descripcion' => 'Pintar']);
        $this->db->table('plan_inscripcion_proyectos')->insert(['banco_proyecto_id' => 1, 'valor' => 1500, 'fecha' => '2026-01-10', 'vigencia' => 2026]);

        $ficha = (new FichaQuery($this->db))->deProyecto(1, '2026');

        $this->assertSame(['PLAN UNO', '24 - Transporte', '01 - Alcaldía'], [$ficha['plan'], $ficha['sector'], $ficha['dependencia']]);
        $this->assertSame([['24.1', 30.0, 1500.0]], array_map(static fn (array $meta): array => [$meta['codigo'], $meta['programada'], $meta['valor']], $ficha['metas']));
        $this->assertSame([1, 'Pintar'], [count($ficha['inscripciones']), $ficha['actividades'][0]['descripcion']]);
        $this->assertNull((new FichaQuery($this->db))->deProyecto(9, '2026'));
    }

    private static function movimiento(string $columna, float $valor, string $bpin = self::BPIN, string $fuente = '1.1'): Movimiento
    {
        return Movimiento::inversion($columna, $valor, '240900100', $bpin, $fuente, '01', '1', 'CSF');
    }

    /**
     * @param  list<Movimiento>  $movimientos
     * @return list<Radiografia>
     */
    private function leer(array $movimientos, string $hoy = '2026-12-23'): array
    {
        return (new RadiografiaQuery($this->db))->conEjecucion($movimientos, '2026', $hoy);
    }
}
