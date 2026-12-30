<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use App\Audit\AuditContext;
use Modules\Almacen\Inventario\CatalogoRecorder;
use Modules\Almacen\Inventario\InvalidInventario;
use PHPUnit\Framework\TestCase;

final class CatalogoRecorderTest extends TestCase
{
    use TablasInventario;

    private const array ARTICULO = ['grupo' => '1', 'nombre' => 'RESMA', 'unspsc' => '14111507', 'unidad' => 'UNIDAD', 'clase' => 'consumo'];

    protected function setUp(): void
    {
        $this->inventario();
    }

    public function test_un_articulo_toma_el_codigo_que_sigue_en_su_grupo(): void
    {
        $this->catalogo()->guardarArticulo(null, self::ARTICULO);
        $segundo = $this->catalogo()->guardarArticulo(null, self::ARTICULO);
        $this->catalogo()->guardarArticulo(null, ['grupo' => '2'] + self::ARTICULO);

        $this->assertSame('100100001,100100002,100200001', $this->valor('SELECT GROUP_CONCAT(codigo ORDER BY codigo) FROM inventario_articulos'));

        $this->catalogo()->guardarArticulo($segundo, ['grupo' => '2', 'nombre' => 'RESMA OFICIO', 'activo' => 'N'] + self::ARTICULO);
        $this->assertSame('100100002|1|RESMA OFICIO|0', $this->valor("SELECT CONCAT_WS('|', codigo, grupo_id, nombre, activo) FROM inventario_articulos WHERE id = {$segundo}"));
        $this->assertSame(
            ['editar', 'Artículos del inventario', '100100002', '{"cabecera":["Código|100100002","Nombre|RESMA → RESMA OFICIO","Activo|Sí → No"],"detalle":{"columnas":[],"contenido":[]}}'],
            $this->con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria ORDER BY id DESC LIMIT 1')->fetch_row(),
        );
    }

    public function test_el_metodo_y_la_unidad_quedan_fijos_con_el_primer_movimiento(): void
    {
        $grupo = ['nombre' => 'PAPELERIA', 'metodo' => 'peps', 'concepto' => '23'];
        $this->catalogo()->guardarGrupo(1, $grupo);
        $this->catalogo()->guardarGrupo(1, ['metodo' => 'promedio'] + $grupo);
        $articulo = $this->catalogo()->guardarArticulo(null, self::ARTICULO);
        $this->entra($articulo, 1, 100);

        $this->assertRechaza('El método no se puede cambiar', fn () => $this->catalogo()->guardarGrupo(1, $grupo));
        $this->assertRechaza('La unidad no se puede cambiar', fn () => $this->catalogo()->guardarArticulo($articulo, ['unidad' => 'CAJA'] + self::ARTICULO));
        // Lo demás sí cambia.
        $this->catalogo()->guardarGrupo(1, ['metodo' => 'promedio', 'nombre' => 'PAPEL'] + $grupo);
        $this->assertSame('PAPEL', $this->valor('SELECT nombre FROM inventario_grupos WHERE id = 1'));
    }

    public function test_la_unidad_por_definir_se_puede_corregir_aunque_se_haya_movido(): void
    {
        $articulo = $this->articulo();
        $this->con->query("UPDATE inventario_articulos SET unidad = 'Por definir' WHERE id = {$articulo}");
        $this->entra($articulo, 1, 100);
        $this->catalogo()->guardarArticulo($articulo, ['unidad' => 'CAJA'] + self::ARTICULO);

        $this->assertSame('CAJA', $this->valor("SELECT unidad FROM inventario_articulos WHERE id = {$articulo}"));
    }

    public function test_una_bodega_con_existencias_no_se_desactiva(): void
    {
        $this->entra($this->articulo(), 1, 100);
        $this->catalogo()->guardarBodega(2, ['nombre' => 'AUXILIAR', 'activo' => 'N']);

        $this->assertRechaza('todavía tiene existencias', fn () => $this->catalogo()->guardarBodega(1, ['nombre' => 'GENERAL', 'activo' => 'N']));
    }

    public function test_lo_que_no_sirve_no_se_guarda(): void
    {
        $this->assertRechaza('Ya existe el código 01', fn () => $this->catalogo()->guardarBodega(null, ['codigo' => '01', 'nombre' => 'X']));
        $this->assertRechaza('Escriba el nombre', fn () => $this->catalogo()->guardarBodega(null, ['codigo' => '03']));
        $this->assertRechaza('no existe', fn () => $this->catalogo()->guardarBodega(99, ['nombre' => 'X']));
        $this->assertRechaza('cuatro cifras', fn () => $this->catalogo()->guardarGrupo(null, ['codigo' => '12', 'nombre' => 'X', 'metodo' => 'peps']));
        $this->assertRechaza('método de valoración', fn () => $this->catalogo()->guardarGrupo(null, ['codigo' => '1234', 'nombre' => 'X', 'metodo' => 'ueps']));
        $this->assertRechaza('concepto contable no existe', fn () => $this->catalogo()->guardarGrupo(null, ['codigo' => '1234', 'nombre' => 'X', 'metodo' => 'peps', 'concepto' => '99']));
        $this->assertRechaza('grupo activo', fn () => $this->catalogo()->guardarArticulo(null, ['grupo' => '99'] + self::ARTICULO));
        $this->assertRechaza('ocho cifras', fn () => $this->catalogo()->guardarArticulo(null, ['unspsc' => '14'] + self::ARTICULO));
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM auditoria'));
    }

    private function catalogo(): CatalogoRecorder
    {
        return new CatalogoRecorder($this->throwawayConnection(), new AuditContext(5, 9, 7, '10.0.0.1', '2026-01-31 08:00:00'));
    }

    private function assertRechaza(string $mensaje, callable $accion): void
    {
        try {
            $accion();
        } catch (InvalidInventario $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());

            return;
        }
        $this->fail("No se rechazó: {$mensaje}.");
    }
}
