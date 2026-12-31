<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CentroCostoSeccion;

use Modules\Contabilidad\CentroCostoSeccion\Uniones;
use Modules\Contabilidad\CentroCostoSeccion\UnionRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class UnionRecorderTest extends TestCase
{
    use ParametrosDatabase;

    /** La sección 01 se guarda como 1; la 99 ya no existe y antes no se veía. */
    public function test_lee_todas_con_el_codigo_del_catalogo(): void
    {
        $this->uniones();
        $uniones = new Uniones($this->throwawayConnection());

        $this->assertSame([
            ['id' => 2, 'seccion' => '16', 'centro' => '01'],
            ['id' => 3, 'seccion' => '01', 'centro' => '02'],
            ['id' => 7, 'seccion' => '99', 'centro' => '01'],
        ], $uniones->todas());
        $this->assertSame([
            ['codigo' => '01', 'nombre' => 'CONCEJO', 'activo' => true],
            ['codigo' => '16', 'nombre' => 'ADMINISTRACION', 'activo' => true],
            ['codigo' => '21', 'nombre' => 'SALUD', 'activo' => false],
        ], $uniones->secciones());
        $this->assertSame(['01', '02', '03'], array_column($uniones->centros(), 'codigo'));
    }

    /** Varios procesos toman la primera: las que siguen conservan su lugar. */
    public function test_guardar_quita_y_agrega_sin_mover_las_demas(): void
    {
        $con = $this->uniones();

        $this->assertTrue($this->guardar([['16', '02'], ['01', '02'], ['16', '01']]));

        $this->assertSame([['2', '16', '01'], ['3', '1', '02'], ['8', '16', '02']], $this->filas($con, 'SELECT * FROM centrocostos_seccionpresupuestal ORDER BY id'));
        $this->assertSame(['editar', 'Unión centro de costo y sección presupuestal', '', [], [
            'Eliminada|99|01 - ADMINISTRACION', 'Agregada|16 - ADMINISTRACION|02 - CONCEJO',
        ]], $this->auditado($con));
    }

    public function test_guardar_sin_cambios_no_escribe_ni_audita(): void
    {
        $con = $this->uniones();

        $this->assertFalse($this->guardar([['16', '01'], ['01', '02'], ['99', '01']]));
        $this->assertSame([['0']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_se_puede_dejar_sin_uniones(): void
    {
        $con = $this->uniones();

        $this->assertTrue($this->guardar([]));
        $this->assertSame([], $this->filas($con, 'SELECT * FROM centrocostos_seccionpresupuestal'));
    }

    public function test_lo_que_no_se_deja_guardar(): void
    {
        $con = $this->uniones();

        $this->assertRechaza('Complete cada fila o quítela.', 'uniones', fn () => $this->guardar([['16', '']]));
        $this->assertRechaza('La sección 16 con el centro 01 está repetida.', 'uniones', fn () => $this->guardar([['16', '01'], ['16', '01']]));
        $this->assertRechaza('La sección presupuestal 21 no existe o no está en uso.', 'uniones', fn () => $this->guardar([['21', '01']]));
        $this->assertRechaza('El centro de costo 03 no existe o no está en uso.', 'uniones', fn () => $this->guardar([['16', '03']]));
        $this->assertRechaza('No llegaron las filas. Vuelva a intentarlo.', 'uniones', fn () => (new UnionRecorder($this->throwawayConnection()))->guardar([], $this->auditoria()));
        $this->assertSame([['3']], $this->filas($con, 'SELECT COUNT(*) FROM centrocostos_seccionpresupuestal'));
    }

    private function uniones(): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S', ''), ('02', 'CONCEJO', 'S', 'S', ''), ('03', 'VIEJO', 'N', 'S', '')",
            "INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, nombre, estado, vigencia) VALUES ('16', 'ADMINISTRACION', 'S', 2026), ('16', 'ADMON', 'S', 2025), ('01', 'CONCEJO', 'S', 2026), ('21', 'SALUD', 'N', 2026)",
            "INSERT INTO centrocostos_seccionpresupuestal VALUES (2, 16, '01'), (3, 1, '02'), (7, 99, '01')",
        );
    }

    /**
     * @param  list<array{string, string}>  $filas  [seccion, centro]
     */
    private function guardar(array $filas): bool
    {
        return (new UnionRecorder($this->throwawayConnection()))->guardar(['uniones' => json_encode(array_map(static fn (array $fila): array => ['seccion' => $fila[0], 'centro' => $fila[1]], $filas))], $this->auditoria());
    }
}
