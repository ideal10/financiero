<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use PHPUnit\Framework\TestCase;

/**
 * El código del rubro según la "Visualización de rubro" de
 * parametrizacion/presupuesto/parametros/rubro (ccpet_parametros_rubro) y
 * su código sin formato.
 */
final class CatalogoRubrosTest extends TestCase
{
    use ModificacionDatabase;

    private static function gasto(string $cuenta = '2.1.1.01', string $tipo = LineaModificacion::GASTO): LineaModificacion
    {
        return new LineaModificacion('16', $tipo, '1', '16', '1', 'CSF', $cuenta, '1.2.1', '', '', '', 0.0);
    }

    private static function inversion(string $meta = ''): LineaModificacion
    {
        return new LineaModificacion('16', LineaModificacion::GASTO, '3', '16', '1', 'CSF', '', '1.2.1', '2026000001', '4003017000', $meta, 0.0);
    }

    /**
     * @param  array<string, int>  $cambios
     */
    private function parametros(string $tipo, array $cambios): void
    {
        $this->db->table('ccpet_parametros_rubro')->where('tipo', $tipo)->update($cambios);
    }

    private function rubro(LineaModificacion $linea): string
    {
        return (new CatalogoRubros($this->db))->describir($linea)->nombre('rubro');
    }

    public function test_funcionamiento_con_todas_las_partes_incluye_la_vigencia_del_gasto(): void
    {
        $this->modificacionDatabase();

        $descrita = (new CatalogoRubros($this->db))->describir(self::gasto());

        $this->assertSame('2.1.1.01-1.2.1-16-1-CSF', $descrita->nombre('rubro'));
        $this->assertSame('2.1.1.01-1.2.1-16-1-CSF', $descrita->nombre('rubro_sin_formato'));
    }

    public function test_solo_se_muestran_las_partes_prendidas_y_la_cuenta_lleva_su_auxiliar(): void
    {
        $this->modificacionDatabase();
        $this->parametros('funcionamiento', ['dependencia' => 0, 'vigencia' => 0]);

        $descrita = (new CatalogoRubros($this->db))->describir(self::gasto('2.1.1.01.01.001.01-01'));

        $this->assertSame('2.1.1.01.01.001.01-01-1.2.1-CSF', $descrita->nombre('rubro'));
        $this->assertSame('2.1.1.01.01.001.01-01-1.2.1-16-1-CSF', $descrita->nombre('rubro_sin_formato'), 'Sin formato lleva todas las partes.');
    }

    public function test_los_ingresos_usan_su_propia_fila_de_parametros_o_la_de_funcionamiento(): void
    {
        $this->modificacionDatabase();
        $ingreso = self::gasto('1.1.01', LineaModificacion::INGRESO);

        $this->assertSame('1.1.01-1.2.1-16-1-CSF', $this->rubro($ingreso), 'Sin fila de ingreso, la de funcionamiento.');

        $this->db->table('ccpet_parametros_rubro')->insert(['tipo' => 'ingreso', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0]);
        $this->assertSame('1.1.01-1.2.1-CSF', $this->rubro($ingreso));
        $this->assertSame('2.1.1.01-1.2.1-16-1-CSF', $this->rubro(self::gasto()));
    }

    public function test_inversion_lleva_el_indicador_con_puntos_con_o_sin_subprograma(): void
    {
        $this->modificacionDatabase();

        $descrita = (new CatalogoRubros($this->db))->describir(self::inversion());
        $this->assertSame('40.03.1400.017.000-2026000001-1.2.1-16-1-CSF', $descrita->nombre('rubro'));
        $this->assertSame('4003017000-2026000001-1.2.1-16-1-CSF', $descrita->nombre('rubro_sin_formato'));

        $this->parametros('inversion', ['subprograma' => 0]);
        $this->assertSame('40.03.017.000-2026000001-1.2.1-16-1-CSF', $this->rubro(self::inversion()));
    }

    public function test_la_meta_solo_va_si_la_entidad_maneja_metas(): void
    {
        $this->modificacionDatabase();
        $this->assertSame('40.03.1400.017.000-2026000001-1.2.1-16-1-CSF', $this->rubro(self::inversion('M1')), 'configbasica.meta apagada.');
        $this->assertSame(
            ['gasto' => 'cuenta-fuente-dependencia-vigencia-medio', 'ingreso' => 'cuenta-fuente-dependencia-vigencia-medio', 'inversion' => 'indicador-bpin-fuente-dependencia-vigencia-medio'],
            (new CatalogoRubros($this->db))->formatos(),
        );

        $this->db->table('configbasica')->update(['meta' => 1]);
        $this->assertSame('indicador-bpin-meta-fuente-dependencia-vigencia-medio', (new CatalogoRubros($this->db))->formatos()['inversion']);
    }

    public function test_un_codigo_escrito_coincide_con_el_formato_o_sin_formato(): void
    {
        $this->modificacionDatabase();
        $descrita = (new CatalogoRubros($this->db))->describir(self::inversion());

        $this->assertTrue(CatalogoRubros::coincideCon($descrita, '40.03.1400.017.000-2026000001-1.2.1-16-1-CSF'));
        $this->assertTrue(CatalogoRubros::coincideCon($descrita, ' 4003017000-2026000001-1.2.1-16-1-csf '));
        $this->assertFalse(CatalogoRubros::coincideCon($descrita, '4003017000-2026000001-1.2.1-16-1-SSF'));
        $this->assertFalse(CatalogoRubros::coincideCon($descrita, ''));
    }
}
