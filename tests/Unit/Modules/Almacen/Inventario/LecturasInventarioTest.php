<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\DocumentoBorrador;
use Modules\Almacen\Inventario\EntradasPorRp;
use Modules\Almacen\Inventario\EntregasActivos;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\LineaBorrador;
use Modules\Almacen\Inventario\TipoMovimiento;
use PHPUnit\Framework\TestCase;

/**
 * Las compras por RP y las entregas a activos fijos.
 */
final class LecturasInventarioTest extends TestCase
{
    use TablasInventario;

    protected function setUp(): void
    {
        $this->inventario();
    }

    public function test_una_entidad_sin_las_tablas_no_tiene_nada_que_leer(): void
    {
        $this->con->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->con->query('DROP TABLE inventario_documentos');
        $db = $this->throwawayConnection();

        $this->assertSame([], (new EntregasActivos($db))->hasta('2026-01-31'));
        $this->assertSame(0.0, (new EntradasPorRp($db))->total(7));
    }

    public function test_las_compras_de_un_rp_sin_las_reversadas(): void
    {
        $this->con->query("INSERT INTO ccpetrp VALUES ('2026', 7, 'S', '123', '201', 'PAPELERIA'), ('2026', 8, 'N', '123', '201', 'ANULADO'), ('2025', 7, 'S', '999', '201', 'OTRO'), ('2026', 9, 'S', '123', '201', 'SERVICIO')");
        $this->con->query("INSERT INTO ccpetdc_detalle VALUES (7, '2026', '01', 5000), (7, '2026', '01', 1000), (8, '2026', '01', 10), (7, '2025', '01', 300), (9, '2026', '02', 40)");
        $this->con->query("INSERT INTO almginventario (fecha, tipomov, tiporeg, codmov, valortotal, estado, consec, vigenciadoc) VALUES ('2026-01-02', 1, '01', '7', 500, 'S', 1, 2026)");
        $articulo = $this->articulo();
        $this->compra($articulo, 1000, 7);
        $this->entra($articulo, 1, 90);
        $this->recorder()->reversar($this->compra($articulo, 700, 7), '2026-01-20', 'Error');
        $entradas = new EntradasPorRp($this->throwawayConnection());

        $this->assertSame([1000.0, 1000.0, 0.0], [$entradas->total(7), $entradas->total(7, 2026), $entradas->total(7, 2025)]);
        $this->assertSame([['numero' => 1, 'fecha' => '2026-01-10', 'costo' => 1000.0]], $entradas->documentos(7, 2026));
        $this->assertEquals([[1, 7, 1000], [2, null, 90]], $entradas->entre('2026-01-01', '2026-01-31')->get()->map(static fn (object $fila): array => [$fila->numero, $fila->rp, $fila->costo])->all());

        $registros = $entradas->buscarRp('', 10, 1);
        $this->assertSame([[7, 2026, 6000.0, 4500.0, 'PAPELERIA SAS'], [7, 2025, 300.0, 300.0, '']], array_map(static fn (array $fila): array => [$fila['rp'], $fila['vigencia'], $fila['valor'], $fila['saldo'], $fila['tercero_nombre']], $registros['filas']));
        $this->assertSame(['OTRO'], array_column($entradas->buscarRp('otr', 10, 1)['filas'], 'detalle'));
    }

    public function test_las_entregas_a_activos_siguen_la_numeracion_de_antes_y_no_se_reversan_ya_activadas(): void
    {
        $this->con->query("INSERT INTO alm_salida_activos_cab VALUES (25, 'S')");
        $articulo = $this->articulo();
        $this->entra($articulo, 10, 1000);
        $entrega = fn (string $fecha) => $this->documento(TipoMovimiento::EntregaActivos, [new LineaBorrador($articulo, 10_000, null, '', null, '01', '511114001')], $fecha);
        $primera = $entrega('2026-01-20');
        $this->recorder()->reversar($entrega('2026-01-21')->id, '2026-01-22', 'Error');
        $entregas = new EntregasActivos($this->throwawayConnection());

        $this->assertSame(26, $primera->numero);
        $this->assertSame([['numero' => 26, 'descripcion' => 'Prueba', 'fecha' => '2026-01-20', 'costo' => 100.0]], $entregas->hasta('2026-01-31'));
        $this->assertSame([], $entregas->hasta('2026-01-19'));

        $this->con->query("INSERT INTO acticrearact VALUES (1, '4', '26', 100, 'S')");
        $this->expectException(InvalidInventario::class);
        $this->expectExceptionMessage('ya tiene una orden de activación');
        $this->recorder()->reversar($primera->id, '2026-01-25', 'Error');
    }

    private function compra(int $articulo, int $costo, int $rp): int
    {
        return $this->recorder()->registrar(new DocumentoBorrador(TipoMovimiento::Compra, Control::Contable, '2026-01-10', 1, 'Prueba', [new LineaBorrador($articulo, 10_000, $costo * 100, '', null, '01', '240101001')], null, '123', null, 'ACTA 1', $rp, 2026))->id;
    }
}
