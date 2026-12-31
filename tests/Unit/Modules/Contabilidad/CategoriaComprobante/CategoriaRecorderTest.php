<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CategoriaComprobante;

use Modules\Contabilidad\CategoriaComprobante\CategoriaRecorder;
use Modules\Contabilidad\CategoriaComprobante\Categorias;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class CategoriaRecorderTest extends TestCase
{
    use ParametrosDatabase;

    public function test_buscar_dice_cuantos_tipos_tiene_cada_una(): void
    {
        $this->categorias();
        $categorias = new Categorias($this->throwawayConnection());

        $this->assertSame([
            ['id' => 1, 'codigo' => '1', 'nombre' => 'TESORERIA', 'tipos' => 2, 'estado' => 'S'],
            ['id' => 4, 'codigo' => '4', 'nombre' => 'ACTIVOS', 'tipos' => 0, 'estado' => 'N'],
        ], $categorias->buscar());
        $this->assertSame(['4'], array_column($categorias->buscar('acti'), 'codigo'));
        $this->assertSame(['1'], array_column($categorias->buscar('', 'S'), 'codigo'));
        $this->assertSame([['codigo' => '1', 'nombre' => 'TESORERIA', 'activo' => true], ['codigo' => '4', 'nombre' => 'ACTIVOS', 'activo' => false]], $categorias->opciones());
        $this->assertSame(['5 - RECIBOS', '10 - TRASLADOS'], $categorias->tiposDe(1));
        $this->assertSame(['codigo' => '4', 'nombre' => 'ACTIVOS', 'estado' => 'N'], $categorias->formulario(4));
        $this->assertNull($categorias->formulario(2));
    }

    public function test_crear_editar_e_inactivar_quedan_en_la_auditoria(): void
    {
        $con = $this->categorias();
        $recorder = $this->recorder();

        $this->assertSame(5, $recorder->crear(['nombre' => ' SERVICIOS  PUBLICOS '], $this->auditoria()));
        $this->assertSame(['crear', 'Categorías de comprobantes', '5', ['Código' => '5', 'Nombre' => 'SERVICIOS PUBLICOS'], []], $this->auditado($con));

        $this->assertTrue($recorder->editar(5, ['nombre' => 'SERVICIOS'], $this->auditoria()));
        $this->assertSame(['editar', 'Categorías de comprobantes', '5', ['Categoría' => '5 - SERVICIOS PUBLICOS', 'Nombre' => 'SERVICIOS PUBLICOS → SERVICIOS'], []], $this->auditado($con));
        $this->assertFalse($recorder->editar(5, ['nombre' => 'SERVICIOS'], $this->auditoria()));

        $recorder->cambiarEstado(5, false, $this->auditoria());
        $this->assertSame(['anular', 'Categorías de comprobantes', '5', ['Categoría' => '5 - SERVICIOS', 'Estado' => 'Activo → Inactivo'], []], $this->auditado($con));
        $this->assertSame([['5', 'SERVICIOS', 'N']], $this->filas($con, 'SELECT * FROM categoria_compro WHERE id = 5'));
        $this->assertSame([['3']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_el_nombre_es_obligatorio_y_no_se_repite(): void
    {
        $this->categorias();

        $this->assertRechaza('Escriba el nombre.', 'nombre', fn () => $this->recorder()->crear(['nombre' => ' '], $this->auditoria()));
        $this->assertRechaza('Ya existe una categoría con ese nombre.', 'nombre', fn () => $this->recorder()->crear(['nombre' => 'tesoreria'], $this->auditoria()));
        $this->assertRechaza('Ya existe una categoría con ese nombre.', 'nombre', fn () => $this->recorder()->editar(4, ['nombre' => 'TESORERIA'], $this->auditoria()));
        $this->assertRechaza('La categoría no existe.', '', fn () => $this->recorder()->editar(2, ['nombre' => 'X'], $this->auditoria()));
    }

    private function categorias(): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO categoria_compro VALUES (1, 'TESORERIA', 'S'), (4, 'ACTIVOS', 'N')",
            "INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('TRASLADOS', 'S', '10', 'S', '1', 0), ('RECIBOS', 'S', '5', 'S', '1', 0)",
        );
    }

    private function recorder(): CategoriaRecorder
    {
        return new CategoriaRecorder($this->throwawayConnection());
    }
}
