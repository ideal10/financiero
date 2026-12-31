<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\ProgramacionContable\CuentasSector;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CuentasSectorTest extends TestCase
{
    use ProgramacionDatabase;

    public function test_lista_los_sectores_y_las_cuentas(): void
    {
        $this->sectores();

        $this->assertSame([['sector' => '04', 'nombre' => 'ESTADISTICA', 'cuentas' => []], ['sector' => '17', 'nombre' => 'AGRICULTURA', 'cuentas' => ['5507']], ['sector' => '22', 'nombre' => 'EDUCACION', 'cuentas' => ['5501', '5423']]], $this->cuentasSector()->sectores());
        $this->assertSame(['5501', '5507'], array_column($this->cuentasSector()->cuentas(), 'codigo'));
    }

    public function test_guarda_solo_los_que_cambian(): void
    {
        $con = $this->sectores();

        $this->assertTrue($this->guardar(['sector' => '04', 'cuentas' => ['5507']], ['sector' => '17', 'cuentas' => []], ['sector' => '22', 'cuentas' => ['5501', '5423']]));

        $this->assertSame([['22', '5501'], ['22', '5423'], ['04', '5507']], $this->filas($con, 'SELECT id_sector, id_cuenta FROM ccpet_cuentasectores ORDER BY id'));
        $this->assertSame(['editar', 'Cuentas de los sectores', '', ['Sectores que cambiaron' => '2'], ['04 - ESTADISTICA|(vacío)|5507', '17 - AGRICULTURA|5507|(vacío)']], $this->auditado($con));
        $this->assertFalse($this->guardar(['sector' => '04', 'cuentas' => ['5507']]));
    }

    public function test_un_sector_lleva_varias_cuentas_en_el_orden_escogido(): void
    {
        $con = $this->sectores();

        $this->assertTrue($this->guardar(['sector' => '17', 'cuentas' => ['5507', '5501', '5507', '']]));

        $this->assertSame([['5507'], ['5501']], $this->filas($con, "SELECT id_cuenta FROM ccpet_cuentasectores WHERE id_sector = '17' ORDER BY id"));
        $this->assertSame(['17 - AGRICULTURA|5507|5507, 5501'], $this->auditado($con)[4]);
        $this->assertTrue($this->guardar(['sector' => '17', 'cuentas' => ['5501', '5507']]), 'Cambiar cuál va primero cambia la que usa la nómina');
        $this->assertSame(['5501', '5507'], $this->cuentasSector()->sectores()[1]['cuentas']);
    }

    public function test_ofrece_tambien_las_de_otro_grupo_que_ya_usa_un_sector(): void
    {
        $con = $this->sectores();
        $con->query("INSERT INTO cuentasnicsp VALUES ('5423', 'TRANSFERENCIAS', 'Mayor', 'S', 'DEBITO')");

        $this->assertSame(['5423', '5501', '5507'], array_column($this->cuentasSector()->cuentas(), 'codigo'));
    }

    public function test_sin_la_lista_de_cuentas_no_borra_las_que_hay(): void
    {
        $this->sectores();

        $this->assertRechaza('No llegaron todos los datos. Vuelva a intentarlo.', 'cuentas', fn () => $this->guardar(['sector' => '17']));
        $this->assertSame(['5507'], $this->cuentasSector()->sectores()[1]['cuentas']);
    }

    public function test_solo_acepta_cuentas_del_grupo_55(): void
    {
        $this->sectores();

        $this->assertRechaza('La cuenta 5111 no es una de cuatro cifras del grupo 55.', 'filas', fn () => $this->guardar(['sector' => '04', 'cuentas' => ['5111']]));
        $this->assertRechaza('El sector 99 no existe.', 'filas', fn () => $this->guardar(['sector' => '99', 'cuentas' => ['5501']]));
    }

    private function sectores(): mysqli
    {
        return $this->programacionDatabase(
            "INSERT INTO ccpetsectores (codigo, nombre, version) VALUES ('22', 'EDUCACION', 1), ('04', 'ESTADISTICA', 1), ('17', 'AGRICULTURA', 1)",
            "INSERT INTO ccpet_cuentasectores (id_sector, id_cuenta) VALUES ('17', '5507'), ('22', '5501'), ('22', '5423')",
        );
    }

    /**
     * @param  array<string, string|list<string>>  ...$filas
     */
    private function guardar(array ...$filas): bool
    {
        return $this->cuentasSector()->guardar(['filas' => json_encode($filas)], $this->auditoria());
    }

    private function cuentasSector(): CuentasSector
    {
        return new CuentasSector($this->throwawayConnection());
    }
}
