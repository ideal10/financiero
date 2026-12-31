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

        $this->assertSame([['sector' => '04', 'nombre' => 'ESTADISTICA', 'cuenta' => ''], ['sector' => '17', 'nombre' => 'AGRICULTURA', 'cuenta' => '5507'], ['sector' => '22', 'nombre' => 'EDUCACION', 'cuenta' => '5501, 5423']], $this->cuentasSector()->sectores());
        $this->assertSame(['5501', '5507'], array_column($this->cuentasSector()->cuentas(), 'codigo'));
    }

    public function test_guarda_solo_los_que_cambian(): void
    {
        $con = $this->sectores();

        $this->assertTrue($this->guardar(['sector' => '04', 'cuenta' => '5507'], ['sector' => '17', 'cuenta' => ''], ['sector' => '22', 'cuenta' => '5501, 5423']));

        $this->assertSame([['22', '5501'], ['22', '5423'], ['04', '5507']], $this->filas($con, 'SELECT id_sector, id_cuenta FROM ccpet_cuentasectores ORDER BY id'));
        $this->assertSame(['editar', 'Cuentas de los sectores', '', ['Sectores que cambiaron' => '2'], ['04 - ESTADISTICA|(vacío)|5507', '17 - AGRICULTURA|5507|(vacío)']], $this->auditado($con));
        $this->assertFalse($this->guardar(['sector' => '04', 'cuenta' => '5507']));
    }

    public function test_solo_acepta_cuentas_del_grupo_55(): void
    {
        $this->sectores();

        $this->assertRechaza('La cuenta 5111 no es una de cuatro cifras del grupo 55.', 'filas', fn () => $this->guardar(['sector' => '04', 'cuenta' => '5111']));
        $this->assertRechaza('El sector 99 no existe.', 'filas', fn () => $this->guardar(['sector' => '99', 'cuenta' => '5501']));
    }

    private function sectores(): mysqli
    {
        return $this->programacionDatabase(
            "INSERT INTO ccpetsectores (codigo, nombre, version) VALUES ('22', 'EDUCACION', 1), ('04', 'ESTADISTICA', 1), ('17', 'AGRICULTURA', 1)",
            "INSERT INTO ccpet_cuentasectores (id_sector, id_cuenta) VALUES ('17', '5507'), ('22', '5501'), ('22', '5423')",
        );
    }

    /**
     * @param  array<string, string>  ...$filas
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
