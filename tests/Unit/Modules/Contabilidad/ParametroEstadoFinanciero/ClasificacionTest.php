<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ParametroEstadoFinanciero;

use Modules\Contabilidad\ParametroEstadoFinanciero\Clasificacion;
use Modules\Contabilidad\ParametroEstadoFinanciero\EstadoFinanciero;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class ClasificacionTest extends TestCase
{
    use ParametrosDatabase;

    public function test_cada_estado_tiene_su_ruta(): void
    {
        $this->assertSame(['situacion-financiera', 'resultados'], array_map(static fn (EstadoFinanciero $estado): string => $estado->ruta(), EstadoFinanciero::cases()));
        $this->assertSame(EstadoFinanciero::SituacionFinanciera, EstadoFinanciero::fromRuta('situacion-financiera'));
        $this->assertSame(EstadoFinanciero::Resultados, EstadoFinanciero::fromRuta('RESULTADOS'));
        $this->assertNull(EstadoFinanciero::fromRuta('otro'));
    }

    /** Se clasifican las de 6 cifras en situación financiera y las de 4 en resultados; las inactivas también. */
    public function test_lista_las_cuentas_de_cada_estado(): void
    {
        $this->plan();

        $this->assertSame([
            ['cuenta' => '1', 'nombre' => 'ACTIVOS', 'clasifica' => false],
            ['cuenta' => '1105', 'nombre' => 'CAJA', 'clasifica' => false],
            ['cuenta' => '110501', 'nombre' => 'PRINCIPAL', 'clasifica' => true],
            ['cuenta' => '110502', 'nombre' => 'MENOR', 'clasifica' => true],
            ['cuenta' => '240101', 'nombre' => 'BIENES', 'clasifica' => true],
        ], $this->clasificacion()->cuentas());
        $this->assertSame(['4', '4105', '5101', '6305'], array_column($this->clasificacion(EstadoFinanciero::Resultados)->cuentas(), 'cuenta'));
        $this->assertSame(['c110501' => 'corriente', 'c110502' => '', 'c240101' => 'no_corriente'], $this->clasificacion()->clases());
        $this->assertSame(['c4105' => 'ingresos_operacionales', 'c5101' => '', 'c6305' => ''], $this->clasificacion(EstadoFinanciero::Resultados)->clases());
    }

    public function test_guarda_solo_las_que_cambian(): void
    {
        $con = $this->plan();

        $this->assertTrue($this->clasificacion()->guardar(['c110501' => 'corriente', 'c110502' => 'corriente', 'c240101' => ''], $this->auditoria()));

        $this->assertSame([['1', '110501', '1', '0'], ['4', '110502', '1', '0']], $this->filas($con, "SELECT id, cuenta, corriente, no_corriente FROM param_cuentas_reporte WHERE tipo_reporte = 'situacion_financiera' ORDER BY id"));
        $this->assertSame([['1']], $this->filas($con, "SELECT COUNT(*) FROM param_cuentas_reporte WHERE tipo_reporte = 'resultados'"));
        $this->assertSame(['editar', 'Cuentas del estado de situación financiera', '', ['Cuentas que cambiaron' => '2'], [
            'Sin clasificar → Corriente|110502', 'No corriente → Sin clasificar|240101',
        ]], $this->auditado($con));

        $this->assertFalse($this->clasificacion()->guardar(['c110502' => 'corriente'], $this->auditoria()));
        $this->assertFalse($this->clasificacion()->guardar([], $this->auditoria()));
        $this->assertSame([['1']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_guarda_en_la_columna_de_su_clase(): void
    {
        $con = $this->plan();

        $this->assertTrue($this->clasificacion(EstadoFinanciero::Resultados)->guardar(['c5101' => 'gastos_no_operacionales', 'c6305' => 'costos_venta'], $this->auditoria()));

        $this->assertSame([['4105', '1', '0', '0'], ['5101', '0', '1', '0'], ['6305', '0', '0', '1']], $this->filas($con, "SELECT cuenta, ingresos_operacionales, gastos_no_operacionales, costos_venta FROM param_cuentas_reporte WHERE tipo_reporte = 'resultados' ORDER BY cuenta"));
    }

    public function test_no_acepta_cuentas_ni_clases_de_otro_estado(): void
    {
        $con = $this->plan();

        $this->assertRechaza('La cuenta 1105 no se clasifica en este estado.', 'clases', fn () => $this->clasificacion()->guardar(['c1105' => 'corriente'], $this->auditoria()));
        $this->assertRechaza('La clasificación de la cuenta 110502 no existe.', 'clases', fn () => $this->clasificacion()->guardar(['c110502' => 'costos_venta'], $this->auditoria()));
        $this->assertRechaza('La clasificación de la cuenta 110502 no existe.', 'clases', fn () => $this->clasificacion()->guardar(['c110502' => ['x']], $this->auditoria()));
        $this->assertSame([['3']], $this->filas($con, 'SELECT COUNT(*) FROM param_cuentas_reporte'));
    }

    private function plan(): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO cuentasnicsp VALUES ('1', 'ACTIVOS', 'Mayor', 'S'), ('1105', 'CAJA', 'Mayor', 'S'), ('110501', 'PRINCIPAL ', 'Mayor', 'S'), ('110502', 'MENOR', 'Mayor', 'N'), ('110501001', 'CAJA', 'Auxiliar', 'S'), ('240101', 'BIENES', 'Mayor', 'S'), ('310506', 'CAPITAL', 'Mayor', 'S'), ('4', 'INGRESOS', 'Mayor', 'S'), ('4105', 'IMPUESTOS', 'Mayor', 'S'), ('410507', 'PREDIAL', 'Mayor', 'S'), ('5101', 'SUELDOS', 'Mayor', 'S'), ('6305', 'VENTAS', 'Mayor', 'S')",
            "INSERT INTO param_cuentas_reporte VALUES (1, '110501', 'situacion_financiera', 1, 0, 0, 0, 0, 0, 0), (2, '240101', 'situacion_financiera', 0, 1, 0, 0, 0, 0, 0), (3, '4105', 'resultados', 0, 0, 1, 0, 0, 0, 0)",
        );
    }

    private function clasificacion(EstadoFinanciero $estado = EstadoFinanciero::SituacionFinanciera): Clasificacion
    {
        return new Clasificacion($this->throwawayConnection(), $estado);
    }
}
