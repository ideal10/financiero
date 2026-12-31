<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CentroCosto;

use Modules\Contabilidad\CentroCosto\CentroCosto;
use Modules\Contabilidad\CentroCosto\CentroCostoRecorder;
use Modules\Contabilidad\CentroCosto\CentrosCosto;
use Modules\Contabilidad\CodigoNumerico;
use Modules\Contabilidad\InvalidParametro;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class CentroCostoRecorderTest extends TestCase
{
    use ParametrosDatabase;

    public function test_buscar_filtra_por_texto_estado_y_tipo(): void
    {
        $this->centros();
        $centros = new CentrosCosto($this->throwawayConnection());

        $this->assertSame([
            ['id' => 1, 'codigo' => '01', 'nombre' => 'ADMINISTRACION', 'tipo' => 'S', 'cuenta' => '310506001', 'cuenta_nombre' => 'CAPITAL', 'estado' => 'S'],
            ['id' => 5, 'codigo' => '05', 'nombre' => 'CONCEJO', 'tipo' => 'N', 'cuenta' => '399', 'cuenta_nombre' => '', 'estado' => 'N'],
        ], $centros->buscar());
        $this->assertSame(['05'], array_column($centros->buscar('conc'), 'codigo'));
        $this->assertSame([], $centros->buscar('%'));
        $this->assertSame(['05'], array_column($centros->buscar('', 'N'), 'codigo'));
        $this->assertSame(['01'], array_column($centros->buscar('', '', 'S'), 'codigo'));
        $this->assertSame(['codigo' => '05', 'nombre' => 'CONCEJO', 'tipo' => 'N', 'cuenta' => ['code' => '399', 'name' => ''], 'estado' => 'N'], $centros->formulario('05'));
        $this->assertNull($centros->formulario('09'));
    }

    public function test_los_vecinos_son_los_que_existen(): void
    {
        $this->centros();
        $codigos = new CodigoNumerico($this->throwawayConnection(), 'centrocosto', 'id_cc');

        $this->assertSame(['anterior' => null, 'siguiente' => 5], $codigos->vecinos(1));
        $this->assertSame(['anterior' => 5, 'siguiente' => null], $codigos->vecinos(PHP_INT_MAX));
        $this->assertSame(['05', null], [$codigos->codigo(5), $codigos->codigo(2)]);
    }

    public function test_crear_guarda_y_audita(): void
    {
        $con = $this->centros();

        $this->recorder()->crear(CentroCosto::codigo(['codigo' => '7']), $this->centro(' OFICINA   DE SERVICIOS ', 'S', '310506001'), $this->auditoria());

        $this->assertSame([['07', 'OFICINA DE SERVICIOS', 'S', 'S', '310506001']], $this->filas($con, "SELECT * FROM centrocosto WHERE id_cc = '07'"));
        $this->assertSame(['crear', 'Centros de costo', '07', ['Código' => '07', 'Nombre' => 'OFICINA DE SERVICIOS', 'Tipo' => 'Entidad', 'Cuenta de patrimonio' => '310506001'], []], $this->auditado($con));
    }

    public function test_no_crea_uno_repetido_ni_con_una_cuenta_que_no_sirve(): void
    {
        $con = $this->centros();

        foreach ([
            ['01', '310506001', 'Ya existe el centro de costo 01.', 'codigo'],
            ['08', '3105', 'La cuenta 3105 no es auxiliar.', 'cuenta'],
            ['08', '11050101', 'La cuenta 11050101 no es de la clase 3.', 'cuenta'],
            ['08', '999', 'La cuenta 999 no existe o está inactiva.', 'cuenta'],
        ] as [$codigo, $cuenta, $mensaje, $campo]) {
            $this->assertRechaza($mensaje, $campo, fn () => $this->recorder()->crear($codigo, $this->centro('X', 'S', $cuenta), $this->auditoria()));
        }
        $this->assertSame([['2']], $this->filas($con, 'SELECT COUNT(*) FROM centrocosto'));
    }

    /** La 399 no está en el plan: no impide corregir el nombre. */
    public function test_editar_audita_solo_lo_que_cambio(): void
    {
        $con = $this->centros();

        $this->assertTrue($this->recorder()->editar('05', $this->centro('CONCEJO MUNICIPAL', 'N', '399'), $this->auditoria()));
        $this->assertSame(['editar', 'Centros de costo', '05', ['Centro de costo' => '05 - CONCEJO', 'Nombre' => 'CONCEJO → CONCEJO MUNICIPAL'], []], $this->auditado($con));
        $this->assertFalse($this->recorder()->editar('05', $this->centro('CONCEJO MUNICIPAL', 'N', '399'), $this->auditoria()));
        $this->assertSame([['1']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));

        $this->assertTrue($this->recorder()->editar('05', $this->centro('CONCEJO MUNICIPAL', 'S', ''), $this->auditoria()));
        $this->assertSame([['CONCEJO MUNICIPAL', 'N', 'S', '']], $this->filas($con, "SELECT nombre, estado, entidad, cuenta_patrimonio FROM centrocosto WHERE id_cc = '05'"));
        $this->assertRechaza('El centro de costo no existe.', '', fn () => $this->recorder()->editar('', $this->centro('X', 'S', ''), $this->auditoria()));
    }

    public function test_inactivar_y_reactivar_quedan_en_la_auditoria(): void
    {
        $con = $this->centros();

        $this->recorder()->cambiarEstado('01', false, $this->auditoria());
        $this->assertSame(['anular', 'Centros de costo', '01', ['Centro de costo' => '01 - ADMINISTRACION', 'Estado' => 'Activo → Inactivo'], []], $this->auditado($con));
        $this->recorder()->cambiarEstado('05', true, $this->auditoria());
        $this->assertSame(['editar', 'Centros de costo', '05', ['Centro de costo' => '05 - CONCEJO', 'Estado' => 'Inactivo → Activo'], []], $this->auditado($con));
        $this->assertSame([['01', 'N'], ['05', 'S']], $this->filas($con, 'SELECT id_cc, estado FROM centrocosto ORDER BY id_cc'));
        $this->assertRechaza('El registro ya tiene ese estado.', '', fn () => $this->recorder()->cambiarEstado('05', true, $this->auditoria()));
        $this->assertRechaza('El registro no existe.', '', fn () => $this->recorder()->cambiarEstado('', true, $this->auditoria()));
    }

    #[DataProvider('codigosMalos')]
    public function test_el_codigo_va_del_01_al_99(string $codigo): void
    {
        $this->expectExceptionObject(new InvalidParametro('El código va del 01 al 99.'));
        CentroCosto::codigo(['codigo' => $codigo]);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function codigosMalos(): iterable
    {
        yield from [[''], ['0'], ['00'], ['100'], ['A1'], ['-1']];
    }

    private function centros(): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S', '310506001'), ('05', 'CONCEJO', 'N', 'N', '399')",
            "INSERT INTO cuentasnicsp VALUES ('3105', 'CAPITAL FISCAL', 'Mayor', 'S'), ('310506001', 'CAPITAL ', 'Auxiliar', 'S'), ('11050101', 'CAJA', 'Auxiliar', 'S')",
        );
    }

    private function centro(string $nombre, string $tipo, string $cuenta): CentroCosto
    {
        return CentroCosto::fromInput(['nombre' => $nombre, 'tipo' => $tipo, 'cuenta' => $cuenta]);
    }

    private function recorder(): CentroCostoRecorder
    {
        return new CentroCostoRecorder($this->throwawayConnection());
    }
}
