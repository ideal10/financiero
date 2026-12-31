<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ParametrosCierre;

use Modules\Contabilidad\CierreResultados\CierreResultadosCalculator;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\ParametrosCierre\CuentaCierre;
use Modules\Contabilidad\ParametrosCierre\CuentasCierre;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class CuentasCierreTest extends TestCase
{
    use ParametrosDatabase;

    public function test_el_formulario_agrupa_las_doce_cuentas(): void
    {
        $grupos = CuentaCierre::formulario();

        $this->assertSame(['Ajuste a miles' => 1, 'Cierre de cuentas de resultado' => 3, 'Cierre de predial' => 6, 'Cierre de cuentas de reversión' => 2], array_combine(array_column($grupos, 'titulo'), array_map(count(...), array_column($grupos, 'cuentas'))));
        $this->assertSame(['campo' => 'CUENTA_EXCEDENTE', 'nombre' => 'Excedente del ejercicio'], $grupos[1]['cuentas'][0]);
    }

    /** Hay dos filas de miles: rige la última. La 13056201 no está en el plan. */
    public function test_lee_la_cuenta_que_toman_los_cierres(): void
    {
        $this->cuentas();
        $formulario = $this->cierre()->formulario();

        $this->assertCount(12, $formulario);
        $this->assertSame(['code' => '580490002', 'name' => 'REDONDEO'], $formulario['CUENTA_MILES']);
        $this->assertSame(['code' => '13056201', 'name' => ''], $formulario['CUENTA_EMISORA_BOMBERIL']);
        $this->assertSame(['code' => '', 'name' => ''], $formulario['CUENTA_DEFICIT']);
    }

    /** Lo que no cambia no se revisa ni se escribe, y los demás dominios quedan igual. */
    public function test_guarda_solo_las_que_cambian(): void
    {
        $con = $this->cuentas();

        $this->assertTrue($this->cierre()->guardar(['CUENTA_MILES' => '580490001', 'CUENTA_EMISORA_BOMBERIL' => '13056201', 'CUENTA_EXCEDENTE' => '', 'CUENTA_CAJA' => '1'], $this->auditoria()));

        $this->assertSame([
            ['11050101', 'S', null, 'CUENTA_CAJA', null, null],
            ['13056201', '', 'Bomberil', 'CUENTA_EMISORA_BOMBERIL', '', 'x'],
            ['', '', '', 'CUENTA_EXCEDENTE', '', 'Cuenta EXCEDENTE DEL EJERCICIO'],
            ['580490001', '', 'AJUSTE', 'CUENTA_MILES', '', 'Cuenta ajuste a los miles'],
        ], $this->filas($con, 'SELECT * FROM dominios ORDER BY nombre_dominio'));
        $this->assertSame(['editar', 'Parámetros de cierre', '', [
            'Ajuste a miles: Ajuste a miles' => '580490002 REDONDEO → 580490001 AJUSTE',
            'Cierre de cuentas de resultado: Excedente del ejercicio' => '311001001 EXCEDENTE → (vacío)',
        ], []], $this->auditado($con));

        $this->assertFalse($this->cierre()->guardar(['CUENTA_MILES' => '580490001'], $this->auditoria()));
        $this->assertSame([['1']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_el_cierre_de_resultados_toma_la_que_se_guarda(): void
    {
        $con = $this->cuentas('CREATE TABLE configbasica (nit VARCHAR(20))');
        $this->cierre()->guardar(['CUENTA_DEFICIT' => '311001001'], $this->auditoria());

        $this->assertSame('311001001', (new CierreResultadosCalculator($this->throwawayConnection(), new LegacyNames($con)))->settings()->deficitAccount);
    }

    public function test_un_error_no_deja_nada_a_medias(): void
    {
        $con = $this->cuentas();

        $this->assertRechaza('La cuenta 3110 no es auxiliar.', 'CUENTA_DEFICIT', fn () => $this->cierre()->guardar(['CUENTA_MILES' => '580490001', 'CUENTA_DEFICIT' => '3110'], $this->auditoria()));
        $this->assertRechaza('La cuenta 999 no existe o está inactiva.', 'CUENTA_CIERRE_EJERCICIO', fn () => $this->cierre()->guardar(['CUENTA_CIERRE_EJERCICIO' => '999'], $this->auditoria()));
        $this->assertSame('580490002', $this->cierre()->todas()['CUENTA_MILES']);
        $this->assertSame([['5']], $this->filas($con, 'SELECT COUNT(*) FROM dominios'));
    }

    private function cuentas(string ...$mas): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO dominios VALUES ('11050101', 'S', NULL, 'CUENTA_CAJA', NULL, NULL), ('1', '', '', 'CUENTA_MILES', '', ''), ('580490002', '', 'VIEJO', 'CUENTA_MILES', '', ''), ('311001001', '', 'EXCEDENTE', 'CUENTA_EXCEDENTE', '', ''), ('13056201', '', 'Bomberil', 'CUENTA_EMISORA_BOMBERIL', '', 'x')",
            "INSERT INTO cuentasnicsp VALUES ('3110', 'RESULTADO', 'Mayor', 'S'), ('311001001', 'EXCEDENTE', 'Auxiliar', 'S'), ('580490001', 'AJUSTE', 'Auxiliar', 'S'), ('580490002', 'REDONDEO', 'Auxiliar', 'S')",
            ...$mas,
        );
    }

    private function cierre(): CuentasCierre
    {
        return new CuentasCierre($this->throwawayConnection());
    }
}
