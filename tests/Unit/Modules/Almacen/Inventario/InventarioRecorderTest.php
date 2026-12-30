<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\DocumentoBorrador;
use Modules\Almacen\Inventario\DocumentoGuardado;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\LineaBorrador;
use Modules\Almacen\Inventario\MetodoValoracion;
use Modules\Almacen\Inventario\TipoMovimiento;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use mysqli_sql_exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El mismo caso en cada método, calculado a mano: entran 10 unidades por 1.000
 * y 10 más por 1.600, y salen 15.
 */
final class InventarioRecorderTest extends TestCase
{
    use TablasInventario;

    protected function setUp(): void
    {
        $this->inventario();
    }

    protected function assertPostConditions(): void
    {
        $this->assertElKardexCuadra();
    }

    public function test_el_promedio_da_a_todas_las_unidades_el_mismo_costo(): void
    {
        $articulo = $this->dosEntradas(MetodoValoracion::Promedio);

        // 2.600 / 20 = 130 cada una.
        $this->assertSame('1950.00', $this->costoDe($this->sale($articulo, 15)));
        $this->assertSame('5.0000|650.00', $this->saldoDe($articulo));
    }

    public function test_peps_toma_primero_lo_que_entro_primero(): void
    {
        $articulo = $this->dosEntradas(MetodoValoracion::Peps);

        // 10 a 100 y 5 a 160.
        $this->assertSame('1800.00', $this->costoDe($this->sale($articulo, 15)));
        $this->assertSame('5.0000|800.00', $this->saldoDe($articulo));
    }

    public function test_la_identificacion_especifica_toma_la_que_alguien_escogio(): void
    {
        $articulo = $this->dosEntradas(MetodoValoracion::Especifica);
        $segunda = (int) $this->valor("SELECT id FROM inventario_capas WHERE referencia = 'L2'");
        $salida = $this->sale($articulo, 4, capa: $segunda);

        $this->assertSame('640.00', $this->costoDe($salida));
        $this->assertSame('L2', $this->valor("SELECT referencia FROM inventario_lineas WHERE documento_id = {$salida->id}"));
        $this->assertRechaza('escoja la serie o el lote', fn () => $this->sale($articulo, 1));
        $this->assertRechaza('no alcanza', fn () => $this->sale($articulo, 7, capa: $segunda));
        $this->assertRechaza('escriba la serie o el lote', fn () => $this->entra($articulo, 1, 10, '2026-01-25'));
    }

    #[DataProvider('metodos')]
    public function test_lo_que_vacia_la_existencia_se_lleva_todos_los_centavos(MetodoValoracion $metodo): void
    {
        $articulo = $this->articulo($metodo);
        $this->entra($articulo, 3, 100, referencia: 'L1');
        $capa = $this->primeraCapa();

        $this->assertSame(['33.33', '33.34', '33.33'], array_map(fn (): string => $this->costoDe($this->sale($articulo, 1, capa: $capa)), range(1, 3)));
        $this->assertSame('0.0000|0.00', $this->saldoDe($articulo));
    }

    #[DataProvider('metodos')]
    public function test_reversar_una_salida_devuelve_lo_que_tomo(MetodoValoracion $metodo): void
    {
        $articulo = $this->dosEntradas($metodo);
        $salida = $this->sale($articulo, 7, capa: $this->primeraCapa());
        $reversion = $this->reversa($salida);

        $this->assertSame('20.0000|2600.00', $this->saldoDe($articulo));
        $this->assertSame([TipoMovimiento::Consumo, 2], [$reversion->tipo, $reversion->numero]);
        $this->assertRechaza('ya está reversado', fn () => $this->reversa($salida));
        $this->assertRechaza('ya es una reversión', fn () => $this->reversa($reversion));
        // Y lo que sigue cuesta lo mismo que si nunca hubiera salido.
        $this->assertSame($this->costoDe($salida), $this->costoDe($this->sale($articulo, 7, self::HOY, $this->primeraCapa())));
    }

    #[DataProvider('metodos')]
    public function test_una_entrada_solo_se_reversa_mientras_no_haya_salido_nada_de_ella(MetodoValoracion $metodo): void
    {
        $articulo = $this->articulo($metodo);
        $entrada = $this->entra($articulo, 10, 1000, referencia: 'L1');
        $salida = $this->sale($articulo, 1, capa: $this->primeraCapa());

        $this->assertRechaza('ya salió parte', fn () => $this->reversa($entrada));
        $this->reversa($salida);
        $this->reversa($entrada);

        $this->assertSame('0.0000|0.00', $this->saldoDe($articulo));
    }

    #[DataProvider('metodos')]
    public function test_un_traslado_conserva_el_costo_se_puede_deshacer_y_no_hace_comprobante(MetodoValoracion $metodo): void
    {
        $articulo = $this->dosEntradas($metodo);
        $traslado = $this->documento(TipoMovimiento::Traslado, [new LineaBorrador($articulo, 100_000, capaId: $this->primeraCapa())], '2026-01-20', destino: 2);
        $costo = $this->costoDe($traslado);

        $this->assertSame($metodo === MetodoValoracion::Promedio ? '1300.00' : '1000.00', $costo);
        $this->assertSame("10.0000|{$costo}", $this->saldoDe($articulo, 2));
        $this->assertNull($traslado->comprobante);

        $this->reversa($traslado);
        $this->assertSame(['20.0000|2600.00', '0.0000|0.00'], [$this->saldoDe($articulo), $this->saldoDe($articulo, 2)]);
    }

    public function test_en_peps_un_traslado_conserva_aparte_cada_entrada(): void
    {
        $articulo = $this->dosEntradas(MetodoValoracion::Peps);
        $this->documento(TipoMovimiento::Traslado, [new LineaBorrador($articulo, 150_000)], '2026-01-20', destino: 2);

        $this->assertSame('10.0000|1000.00,5.0000|800.00', $this->valor("SELECT GROUP_CONCAT(c.cantidad, '|', c.costo ORDER BY c.id) FROM inventario_capas c JOIN inventario_existencias e ON e.id = c.existencia_id WHERE e.bodega_id = 2"));
    }

    public function test_la_existencia_nunca_es_negativa_y_un_documento_rechazado_no_deja_nada(): void
    {
        $articulo = $this->articulo();
        $otro = $this->articulo(nombre: 'TINTA');
        $this->entra($articulo, 5, 500);
        $linea = static fn (int $id, int $cantidad): LineaBorrador => new LineaBorrador($id, $cantidad, null, '', null, '01', '511114001');

        $this->assertRechaza('solo hay 5 en la bodega', fn () => $this->documento(TipoMovimiento::Consumo, [$linea($articulo, 50_001)], '2026-01-20'));
        $this->assertRechaza('TINTA: solo hay 0', fn () => $this->documento(TipoMovimiento::Consumo, [$linea($articulo, 10_000), $linea($otro, 10_000)], '2026-01-20'));
        // El mismo artículo dos veces cuenta dos veces.
        $this->assertRechaza('solo hay 2', fn () => $this->documento(TipoMovimiento::Consumo, [$linea($articulo, 30_000), $linea($articulo, 30_000)], '2026-01-20'));

        $this->assertSame(['1', '1', '1', '5.0000|500.00'], array_map(strval(...), [
            $this->valor('SELECT COUNT(*) FROM inventario_documentos'), $this->valor('SELECT COUNT(*) FROM comprobante_cab'), $this->valor('SELECT COUNT(*) FROM auditoria'), $this->saldoDe($articulo),
        ]));
    }

    public function test_quien_pide_la_ultima_unidad_espera_a_quien_la_tiene_bloqueada(): void
    {
        $articulo = $this->articulo();
        $this->entra($articulo, 1, 100);
        $rival = new \mysqli((string) getenv('PROPERTY_TAX_TEST_DB_HOST'), (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), (string) $this->database, (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
        $rival->begin_transaction();
        $rival->query("SELECT * FROM inventario_existencias WHERE articulo_id = {$articulo} FOR UPDATE");
        $this->con->query('SET innodb_lock_wait_timeout = 1');

        try {
            $this->sale($articulo, 1);
            $this->fail('No esperó.');
        } catch (mysqli_sql_exception $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        } finally {
            $rival->close();
        }

        $this->sale($articulo, 1);
        $this->assertRechaza('solo hay 0', fn () => $this->sale($articulo, 1));
    }

    public function test_nada_va_antes_del_ultimo_movimiento_ni_despues_de_hoy_ni_en_un_periodo_cerrado(): void
    {
        $articulo = $this->articulo();
        $entrada = $this->entra($articulo, 5, 500);

        $this->assertRechaza('su último movimiento es del 10/01/2026', fn () => $this->sale($articulo, 1, '2026-01-09'));
        $this->assertRechaza('su último movimiento es del 10/01/2026', fn () => $this->recorder()->reversar($entrada->id, '2026-01-09', 'Error'));
        $this->assertRechaza('posterior a hoy', fn () => $this->sale($articulo, 1, '2026-02-01'));

        $this->expectException(InvalidComprobanteWrite::class);
        $this->entra($articulo, 5, 500, '2025-12-31', control: Control::Administrativo);
    }

    public function test_lo_contable_y_lo_administrativo_no_se_mezclan_y_solo_lo_contable_hace_comprobante(): void
    {
        $articulo = $this->articulo();
        $this->entra($articulo, 5, 500);

        $this->assertNull($this->entra($articulo, 2, 900, control: Control::Administrativo)->comprobante);
        $this->assertSame(['5.0000|500.00', '2.0000|900.00'], [$this->saldoDe($articulo), $this->saldoDe($articulo, control: Control::Administrativo)]);
        $this->assertRechaza('solo hay 2', fn () => $this->sale($articulo, 3, control: Control::Administrativo));
    }

    public function test_el_comprobante_toma_el_numero_que_sigue_y_va_contra_la_cuenta_escogida(): void
    {
        $this->con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES (43, 65, '2025-05-01', 'De antes', '1')");
        $articulo = $this->articulo();
        $entrada = $this->entra($articulo, 4, 1000);
        $salida = $this->sale($articulo, 1);

        $this->assertSame(['50 1', '65 44', 1], [$entrada->comprobante->lineVoucherId(), $salida->comprobante->lineVoucherId(), $salida->numero]);
        $this->assertSame([['151490001', '123', '1000', '0'], ['240101001', '123', '0', '1000']], $this->asientos(50, 1));
        // Una salida para consumo no tiene tercero: va a nombre de la entidad.
        $this->assertSame([['511114001', '800', '250', '0'], ['151490001', '800', '0', '250']], $this->asientos(65, 44));

        $reversion = $this->reversa($salida);
        $this->assertSame('2065 44', $reversion->comprobante->lineVoucherId());
        $this->assertSame([['511114001', '800', '0', '250'], ['151490001', '800', '250', '0']], $this->asientos(2065, 44));
    }

    public function test_sin_cuentas_no_se_guarda_ni_el_kardex_ni_el_comprobante(): void
    {
        $articulo = $this->articulo();
        $linea = static fn (string $centro, string $cuenta): array => [new LineaBorrador($articulo, 10_000, 100, '', null, $centro, $cuenta)];

        $this->assertRechaza('centro de costo', fn () => $this->documento(TipoMovimiento::Compra, $linea('03', '240101001'), '2026-01-10'));
        $this->assertRechaza('cuenta auxiliar', fn () => $this->documento(TipoMovimiento::Compra, $linea('01', '5111'), '2026-01-10'));
        $this->con->query("UPDATE inventario_grupos SET concepto = ''");
        $this->assertRechaza('El grupo 1001 no tiene cuenta', fn () => $this->documento(TipoMovimiento::Compra, $linea('01', '240101001'), '2026-01-10'));

        $this->assertSame('0', (string) $this->valor('SELECT (SELECT COUNT(*) FROM inventario_movimientos) + (SELECT COUNT(*) FROM comprobante_cab)'));
    }

    public function test_un_documento_sin_sentido_se_rechaza(): void
    {
        $articulo = $this->articulo();
        $linea = static fn (int $cantidad, ?int $costo): array => [new LineaBorrador($articulo, $cantidad, $costo, '', null, '01', '240101001')];
        $compra = fn (array $lineas) => $this->documento(TipoMovimiento::Compra, $lineas, '2026-01-10');

        $this->assertRechaza('al menos un artículo', fn () => $compra([]));
        $this->assertRechaza('mayor que cero', fn () => $compra($linea(0, 100)));
        $this->assertRechaza('el valor no es válido', fn () => $compra($linea(1, null)));
        $this->assertRechaza('el valor no es válido', fn () => $compra($linea(1, -1)));
        $this->assertRechaza('el valor no es válido', fn () => $this->documento(TipoMovimiento::Consumo, $linea(1, 1), '2026-01-10'));
        $this->assertRechaza('bodega de destino', fn () => $this->documento(TipoMovimiento::Traslado, $linea(1, null), '2026-01-10'));
        $this->assertRechaza('bodega de destino', fn () => $this->documento(TipoMovimiento::Traslado, $linea(1, null), '2026-01-10', destino: 1));
        $this->assertRechaza('bodega de destino', fn () => $this->documento(TipoMovimiento::Compra, $linea(1, 1), '2026-01-10', destino: 2));
        $this->assertRechaza('no existe', fn () => $compra([new LineaBorrador(99, 1, 1)]));
        $this->assertRechaza('El tercero no existe', fn () => $this->recorder()->registrar(new DocumentoBorrador(TipoMovimiento::Compra, Control::Contable, '2026-01-10', 1, 'X', $linea(1, 1), tercero: '999', soporte: 'F1')));

        $this->con->query('UPDATE inventario_bodegas SET activo = 0');
        $this->assertRechaza('bodega activa', fn () => $compra($linea(1, 1)));
    }

    public function test_un_articulo_inactivo_solo_sale(): void
    {
        $articulo = $this->articulo();
        $this->entra($articulo, 5, 500);
        $this->con->query('UPDATE inventario_articulos SET activo = 0');

        $this->assertRechaza('está inactivo', fn () => $this->entra($articulo, 1, 100, '2026-01-15'));
        $this->assertSame('500.00', $this->costoDe($this->sale($articulo, 5)));
    }

    public function test_cada_tipo_numera_sus_documentos(): void
    {
        $articulo = $this->articulo();

        $this->assertSame([1, 2, 1, 1], [
            $this->entra($articulo, 5, 500)->numero, $this->entra($articulo, 5, 500)->numero,
            $this->entra($articulo, 5, 500, tipo: TipoMovimiento::Donacion)->numero, $this->sale($articulo, 1)->numero,
        ]);
    }

    public function test_registrar_y_reversar_dejan_su_auditoria(): void
    {
        $articulo = $this->articulo();
        $this->reversa($this->entra($articulo, 5, 500));

        $this->assertSame([
            ['crear', 'Inventario: Entrada por compra', '1', '{"cabecera":["Documento|Entrada por compra 1","Fecha|2026-01-10","Control|Contable","Bodega|01","Tercero|123","Soporte|ACTA 1","Descripción|Prueba","Comprobante|50 1"],"detalle":{"columnas":["Artículo","Cantidad","Costo","Centro de costo","Cuenta"],"contenido":["100100001 RESMA|5|500.00|01|240101001"]}}'],
            ['reversar', 'Inventario: Entrada por compra', '1', '{"cabecera":["Documento|Entrada por compra 1","Estado|Registrado → Reversado","Reversado con|Entrada por compra 2","Fecha|2026-01-31","Motivo|Error","Comprobante|2050 1"],"detalle":{"columnas":[],"contenido":[]}}'],
        ], $this->con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria ORDER BY id')->fetch_all());
    }

    /**
     * @return array<string, array{MetodoValoracion}>
     */
    public static function metodos(): array
    {
        return array_combine(array_column(MetodoValoracion::cases(), 'value'), array_map(static fn (MetodoValoracion $metodo): array => [$metodo], MetodoValoracion::cases()));
    }

    private function dosEntradas(MetodoValoracion $metodo): int
    {
        $articulo = $this->articulo($metodo);
        $this->entra($articulo, 10, 1000, '2026-01-10', 'L1');
        $this->entra($articulo, 10, 1600, '2026-01-15', 'L2');

        return $articulo;
    }

    private function primeraCapa(): ?int
    {
        return ((int) $this->valor('SELECT MIN(id) FROM inventario_capas')) ?: null;
    }

    private function reversa(DocumentoGuardado $documento): DocumentoGuardado
    {
        return $this->recorder()->reversar($documento->id, self::HOY, 'Error');
    }

    /**
     * @return list<array{string, string, string, string}>
     */
    private function asientos(int $tipo, int $numero): array
    {
        return array_map(static fn (array $fila): array => array_map(strval(...), $fila), $this->con->query("SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = {$tipo} AND numerotipo = {$numero} ORDER BY id_det")->fetch_all());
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

    /**
     * Haga lo que haga una prueba, los movimientos, la existencia y las capas dicen lo mismo.
     */
    private function assertElKardexCuadra(): void
    {
        $descuadres = $this->con->query(
            "SELECT e.id, e.cantidad, e.costo FROM inventario_existencias e
               JOIN inventario_articulos a ON a.id = e.articulo_id JOIN inventario_grupos g ON g.id = a.grupo_id
               LEFT JOIN (SELECT existencia_id, SUM(cantidad) q, SUM(costo) c, MAX(id) ultimo FROM inventario_movimientos GROUP BY existencia_id) m ON m.existencia_id = e.id
               LEFT JOIN inventario_movimientos u ON u.id = m.ultimo
               LEFT JOIN (SELECT existencia_id, SUM(cantidad) q, SUM(costo) c FROM inventario_capas GROUP BY existencia_id) k ON k.existencia_id = e.id
              WHERE e.cantidad < 0 OR e.costo < 0 OR (e.cantidad = 0 AND e.costo <> 0)
                 OR e.cantidad <> COALESCE(m.q, 0) OR e.costo <> COALESCE(m.c, 0) OR e.cantidad <> COALESCE(u.saldo_cantidad, 0) OR e.costo <> COALESCE(u.saldo_costo, 0)
                 OR (g.metodo <> 'promedio' AND (e.cantidad <> COALESCE(k.q, 0) OR e.costo <> COALESCE(k.c, 0)))"
        )->fetch_all();
        $this->assertSame([], $descuadres);
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM (SELECT 1 FROM comprobante_det GROUP BY tipo_comp, numerotipo HAVING ROUND(SUM(valdebito) - SUM(valcredito), 2) <> 0) d'));
    }
}
