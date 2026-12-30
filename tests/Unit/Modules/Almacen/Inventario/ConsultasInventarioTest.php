<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\CatalogoRepository;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\DocumentoRepository;
use Modules\Almacen\Inventario\DocumentoSearch;
use Modules\Almacen\Inventario\KardexReport;
use Modules\Almacen\Inventario\Lado;
use Modules\Almacen\Inventario\LineaBorrador;
use Modules\Almacen\Inventario\MetodoValoracion;
use Modules\Almacen\Inventario\TipoMovimiento;
use PHPUnit\Framework\TestCase;

final class ConsultasInventarioTest extends TestCase
{
    use TablasInventario;

    protected function setUp(): void
    {
        $this->inventario();
    }

    public function test_el_kardex_de_un_articulo_parte_de_lo_que_habia_antes(): void
    {
        $articulo = $this->articulo();
        $this->entra($articulo, 10, 1000, '2026-01-05');
        $this->entra($articulo, 10, 1600, '2026-01-15');
        $salida = $this->sale($articulo, 15, '2026-01-20');
        $this->recorder()->reversar($salida->id, '2026-01-25', 'Error');
        $kardex = $this->kardex()->articulo($articulo, 1, Control::Contable, '2026-01-10', '2026-01-31');

        $this->assertSame(['cantidad' => 10.0, 'unitario' => 100.0, 'costo' => 1000.0], $kardex['inicial']);
        $this->assertSame([
            ['2026-01-15', 'Entrada por compra 2', 160.0, 10.0, 1600.0, null, null, 20.0, 130.0, 2600.0],
            ['2026-01-20', 'Salida para consumo 1', 130.0, null, null, 15.0, 1950.0, 5.0, 130.0, 650.0],
            ['2026-01-25', 'Salida para consumo 2 (reversa el 1)', 130.0, 15.0, 1950.0, null, null, 20.0, 130.0, 2600.0],
        ], array_map(static fn (array $fila): array => [
            $fila['fecha'], $fila['documento'], (float) $fila['unitario'], self::numero($fila['entra_cantidad']), self::numero($fila['entra_costo']), self::numero($fila['sale_cantidad']), self::numero($fila['sale_costo']),
            (float) $fila['saldo_cantidad'], (float) $fila['saldo_unitario'], (float) $fila['saldo_costo'],
        ], $kardex['filas']));
        $this->assertEquals(['entra_cantidad' => 25, 'entra_costo' => 3550, 'sale_cantidad' => 15, 'sale_costo' => 1950], $kardex['totales']);
    }

    public function test_las_existencias_a_una_fecha_dicen_el_movimiento_que_las_dejo_asi(): void
    {
        $resma = $this->articulo();
        $tinta = $this->articulo(nombre: 'TINTA');
        $this->entra($resma, 10, 1000, '2026-01-05');
        $this->entra($tinta, 2, 300, '2026-01-06');
        $this->sale($resma, 4, '2026-01-20');
        $this->sale($tinta, 2, '2026-01-20');
        $a = fn (string $fecha, string $texto = ''): array => $this->kardex()->existencias($fecha, $texto, null, null, Control::Contable, 25, 1);

        $this->assertEquals([1300, 2], [$a('2026-01-19')['costo'], $a('2026-01-19')['paginacion']->total]);
        // Lo que quedó en cero no es una existencia.
        $hoy = $a('2026-01-31')['filas'];
        $this->assertCount(1, $hoy);
        $this->assertEquals(['RESMA', 6, 100, 600, 'Salida', 'Salida para consumo 1', '2026-01-20'], array_values(array_intersect_key(
            array_merge(array_flip(['nombre', 'cantidad', 'unitario', 'costo', 'movimiento', 'documento', 'fecha']), $hoy[0]),
            array_flip(['nombre', 'cantidad', 'unitario', 'costo', 'movimiento', 'documento', 'fecha']),
        )));
        $this->assertSame([], $a('2026-01-31', 'TINTA')['filas']);
        $this->assertSame([], $this->kardex()->existencias('2026-01-31', '', null, null, Control::Administrativo, null, 1)['filas']);
    }

    public function test_buscar_filtra_y_cuenta_por_estado(): void
    {
        $articulo = $this->articulo();
        $this->recorder()->reversar($this->entra($articulo, 1, 100, '2026-01-05')->id, '2026-01-10', 'Repetida');
        $this->entra($articulo, 2, 250, '2026-01-12');
        $this->sale($articulo, 1);
        $buscar = fn (array $input, Lado $lado = Lado::Entrada): array => array_map(static fn (array $fila): string => "{$fila['numero']} {$fila['estado']}", $this->documentos()->search(DocumentoSearch::fromInput($lado, $input))['filas']);

        $this->assertSame(['3 registrado', '2 reversion', '1 reversado'], $buscar([]));
        $this->assertSame(['1 registrado'], $buscar([], Lado::Salida));
        $this->assertSame(['1 reversado'], $buscar(['numero' => '1', 'fecha_inicial' => '2026-01-12']));
        $this->assertSame(['3 registrado'], $buscar(['fecha_inicial' => '2026-01-12']));
        $this->assertSame(['3 registrado', '1 reversado'], $buscar(['texto' => 'prueba', 'fecha_inicial' => '2026-01-12']));
        $this->assertSame(['3 registrado', '2 reversion', '1 reversado'], $buscar(['texto' => 'papeleria']));
        $this->assertSame(['3 registrado', '2 reversion', '1 reversado'], $buscar(['texto' => 'resma']));
        $this->assertSame(['3 registrado'], $buscar(['valor' => '250']));
        $this->assertSame(['2 reversion'], $buscar(['estado' => 'reversion']));
        $this->assertSame([], $buscar(['bodega' => '2']));
        $this->assertEquals(
            ['registrado' => ['count' => 1, 'amount' => 250], 'reversado' => ['count' => 1, 'amount' => 100], 'reversion' => ['count' => 1, 'amount' => 100]],
            $this->documentos()->statusTotals(DocumentoSearch::fromInput(Lado::Entrada, ['estado' => 'reversado'])),
        );
    }

    public function test_un_documento_dice_todo_lo_suyo_y_sus_vecinos(): void
    {
        $articulo = $this->articulo();
        $primera = $this->entra($articulo, 3, 100, '2026-01-05');
        $reversion = $this->recorder()->reversar($primera->id, '2026-01-10', 'Repetida');
        $documento = $this->documentos()->find(Lado::Entrada, $primera->id);

        $this->assertSame(
            ['Entrada por compra', 1, 'PAPELERIA SAS', 'GENERAL', '50 - 1', 'ALMACENISTA', null, ['id' => $reversion->id, 'numero' => 2], null, 2],
            [$documento['tipo_nombre'], $documento['numero'], $documento['tercero_nombre'], $documento['bodega'], $documento['comprobante'], $documento['usuario'], $documento['reversa'], $documento['reversion'], $documento['anterior'], $documento['siguiente']],
        );
        $this->assertSame(['RESMA', 3.0, 33.33, 'ADMINISTRACION', 'Bienes'], [$documento['lineas'][0]['nombre'], $documento['lineas'][0]['cantidad'], $documento['lineas'][0]['unitario'], $documento['lineas'][0]['centro_nombre'], $documento['lineas'][0]['cuenta_nombre']]);
        $this->assertNull($this->documentos()->find(Lado::Salida, $primera->id));
        $this->assertSame([$reversion->id, null], [$this->documentos()->idDe(TipoMovimiento::Compra, 2), $this->documentos()->idDe(TipoMovimiento::Compra, 9)]);
    }

    public function test_un_documento_ofrece_los_articulos_que_puede_mover(): void
    {
        $resma = $this->articulo();
        $equipo = $this->articulo(MetodoValoracion::Especifica, 'PORTATIL');
        $this->entra($equipo, 1, 900, referencia: 'S1');
        $this->con->query("UPDATE inventario_articulos SET activo = 0 WHERE id = {$equipo}");
        $articulos = fn (Lado $lado, int $bodega = 1): array => array_column($this->catalogos()->articulosPara($lado, $bodega, Control::Contable, '', 25, 1)['filas'], 'nombre');

        $this->assertSame([['RESMA'], ['PORTATIL'], []], [$articulos(Lado::Entrada), $articulos(Lado::Salida), $articulos(Lado::Traslado, 2)]);
        $this->assertSame([['S1', 1.0]], array_map(static fn (array $capa): array => [$capa['referencia'], $capa['cantidad']], $this->catalogos()->capas($equipo, 1, Control::Contable)));
        $this->assertSame([], $this->catalogos()->capas($resma, 1, Control::Contable));
    }

    public function test_avisa_cual_articulo_esta_en_la_cuenta_de_lo_que_se_distribuye(): void
    {
        $this->articulo();
        $paraDistribuir = fn (): bool => $this->catalogos()->articulosPara(Lado::Entrada, 1, Control::Contable, '', null, 1)['filas'][0]['para_distribuir'];

        $this->assertFalse($paraDistribuir());
        $this->con->query("INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES ('23', 'AE', 'N', '151090001', '01', 'S', 'N', 'S', '5', '2026-01-01')");
        $this->assertTrue($paraDistribuir());
    }

    public function test_cada_tipo_ofrece_las_cuentas_de_sus_conceptos(): void
    {
        $this->assertSame([['codigo' => '04', 'nombre' => 'MATERIALES Y SUMINISTROS', 'cuenta' => '511114001']], $this->catalogos()->contrapartidas(TipoMovimiento::Consumo));
        $this->assertSame([[], []], [$this->catalogos()->contrapartidas(TipoMovimiento::Compra), $this->catalogos()->contrapartidas(TipoMovimiento::Donacion)]);
        $this->assertSame('151490001', $this->catalogos()->buscar(Catalogo::Grupos, 'ASEO')['filas'][0]['cuenta']);
        $this->articulo();
        $this->assertSame(['RESMA', null], [$this->catalogos()->articulo((string) $this->valor('SELECT codigo FROM inventario_articulos'))['nombre'], $this->catalogos()->articulo('RESMA')]);
        $this->assertSame([1, 'GENERAL'], [count($this->catalogos()->buscar(Catalogo::Bodegas, '', 1)['filas']), $this->catalogos()->opciones()['bodegas'][0]['nombre']]);
    }

    public function test_un_traslado_sale_en_el_kardex_de_las_dos_bodegas(): void
    {
        $articulo = $this->articulo();
        $this->entra($articulo, 10, 1000);
        $this->documento(TipoMovimiento::Traslado, [new LineaBorrador($articulo, 40_000)], '2026-01-20', destino: 2);
        $saldo = fn (int $bodega): float => (float) $this->kardex()->articulo($articulo, $bodega, Control::Contable, '2026-01-01', '2026-01-31')['filas'][2 - $bodega]['saldo_costo'];

        $this->assertSame([600.0, 400.0], [$saldo(1), $saldo(2)]);
    }

    private static function numero(int|float|null $valor): ?float
    {
        return $valor === null ? null : (float) $valor;
    }

    private function kardex(): KardexReport
    {
        return new KardexReport($this->throwawayConnection());
    }

    private function documentos(): DocumentoRepository
    {
        return new DocumentoRepository($this->throwawayConnection());
    }

    private function catalogos(): CatalogoRepository
    {
        return new CatalogoRepository($this->throwawayConnection(), self::HOY);
    }
}
