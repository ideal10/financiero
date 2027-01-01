<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use Modules\Almacen\Kardex\DatosDocumento;
use Modules\Almacen\Kardex\DocumentoRepository;
use Modules\Almacen\Kardex\DocumentoSearch;
use Modules\Almacen\Kardex\InvalidKardex;
use PHPUnit\Framework\TestCase;

/**
 * Lo que se exige para guardar y confirmar un documento.
 */
final class DocumentoRecorderTest extends TestCase
{
    use TablasKardex;

    public function test_el_borrador_no_mueve_el_kardex_y_se_puede_cambiar_y_descartar(): void
    {
        $id = $this->documentos()->save(null, $this->datos('COM', '2026-02-01', [self::linea(1, 2, 10, 1000)], ['tercero' => '', 'soporte' => '']), false);
        $this->assertSaldo(0, 0, 2);
        $this->documentos()->save($id, $this->datos('COM', '2026-02-02', [self::linea(1, 2, 4, 1000)], ['tercero' => '', 'soporte' => '']), false);
        $detalle = (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle');
        $this->assertStringContainsString('2026-02-01 → 2026-02-02', $detalle);
        $this->assertStringContainsString('Eliminada', $detalle);

        $this->assertRechaza('Escoja el tercero', fn () => $this->documentos()->save($id, $this->datos('COM', '2026-02-02', [self::linea(1, 2, 4, 1000)], ['tercero' => '']), true));
        $this->documentos()->discard($id, 'No era');
        $this->assertSame(0, $this->db->table('kardex_movimientos')->count());
        $this->assertRechaza('ya no es un borrador', fn () => $this->documentos()->save($id, $this->datos('COM', '2026-02-02', [self::linea(1, 2, 4, 1000)]), true));
    }

    public function test_confirmado_no_cambia(): void
    {
        $id = $this->mover('COM', 2, 10, 1000);
        $this->assertRechaza('ya no es un borrador', fn () => $this->documentos()->save($id, $this->datos('COM', '2026-02-02', [self::linea(1, 2, 4, 1000)]), true));
        $this->assertRechaza('ya no es un borrador', fn () => $this->documentos()->discard($id, 'X'));
    }

    public function test_las_fechas_que_no_se_admiten(): void
    {
        $this->mover('COM', 2, 10, 1000, '2026-03-10');
        $this->assertRechaza('no puede ser futura', fn () => $this->mover('CON', 2, 1, fecha: '2026-07-01'));
        $this->assertRechaza('cerrado en Contabilidad', fn () => $this->mover('CON', 2, 1, fecha: '2025-12-31'));
        $this->assertRechaza('ya tiene movimientos del 10/03/2026', fn () => $this->mover('CON', 2, 1, fecha: '2026-03-09'));
    }

    public function test_el_soporte_no_se_repite_salvo_que_se_acepte_el_aviso(): void
    {
        $campos = ['soporte' => 'FV-1', 'soporteFecha' => '2026-02-01'];
        $primera = $this->mover('COM', 2, 1, 1000, campos: $campos);
        $this->assertSame('', $this->assertRechaza('ya está en Compra 1', fn () => $this->mover('COM', 2, 1, 1000, campos: $campos))->warning);

        $this->parametro('soporte_duplicado', 'advertir');
        $this->assertSame(InvalidKardex::SOPORTE, $this->assertRechaza('ya está en Compra 1', fn () => $this->mover('COM', 2, 1, 1000, campos: $campos))->warning);
        $this->mover('COM', 2, 1, 1000, campos: $campos, avisos: [InvalidKardex::SOPORTE]);

        $this->parametro('soporte_duplicado', 'bloquear');
        $this->anular($primera);
        $this->assertSaldo(1, 1000, 2);
    }

    public function test_el_doble_clic_guarda_una_sola_compra(): void
    {
        $datos = $this->datos('COM', '2026-02-01', [self::linea(1, 2, 10, 1000)]);
        $this->assertSame($this->documentos()->save(null, $datos, true), $this->documentos()->save(null, $datos, true));
        $this->assertSaldo(10, 10000, 2);
    }

    public function test_el_costo_de_una_salida_lo_pone_el_sistema(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $this->assertSame(-1000.0, $this->valorDe($this->mover('CON', 2, 1, 1)));
    }

    public function test_los_articulos_que_no_se_admiten(): void
    {
        $this->assertRechaza('es un servicio', fn () => $this->mover('COM', 2, 1, 1000, articulo: 3));
        $this->assertRechaza('sin decimales', fn () => $this->mover('COM', 2, 1.5, 1000));
        $this->db->table('kardex_bodegas')->where('id', 2)->update(['activo' => 0]);
        $this->assertRechaza('bodega activa', fn () => $this->mover('COM', 2, 1, 1000));
    }

    public function test_el_inventario_inicial_solo_va_primero(): void
    {
        $this->mover('INI', 2, 10, 1000);
        $this->assertRechaza('solo puede ser el primero', fn () => $this->mover('INI', 2, 10, 1000));
    }

    public function test_lo_que_entra_sin_costo_se_explica(): void
    {
        $this->assertRechaza('entra sin costo', fn () => $this->mover('COM', 1, 2));
        $entrada = $this->mover('COM', 1, 2, campos: ['observacion' => 'Muestra gratis']);
        $this->assertSaldo(2, 0, 1);
        $this->anular($entrada);
        $this->assertSaldo(0, 0, 1);
    }

    public function test_un_articulo_contable_no_queda_con_dos_metodos_si_el_parametro_lo_impide(): void
    {
        $this->parametro('metodos_distintos', 'bloquear');
        $this->mover('COM', 1, 10, 1000);
        $this->assertRechaza('otro método de valuación', fn () => $this->mover('COM', 2, 10, 1000));
        $this->mover('COM', 2, 10, 1000, campos: ['flujo' => 'no_contable']);
        $this->assertSaldo(10, 10000, 1);
    }

    public function test_dos_salidas_a_la_vez_no_sacan_mas_de_lo_que_hay(): void
    {
        $this->mover('COM', 2, 10, 1000);
        // Otra conexión tiene el artículo: la salida espera y no pasa.
        $otra = new \mysqli((string) getenv('PROPERTY_TAX_TEST_DB_HOST'), (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), (string) $this->database, (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
        $otra->begin_transaction();
        $otra->query('SELECT id FROM kardex_articulos WHERE id = 1 FOR UPDATE');
        $this->db->statement('SET SESSION innodb_lock_wait_timeout = 1');
        try {
            $this->mover('CON', 2, 8);
            $this->fail('No esperó al otro.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        }
        $otra->rollback();
        $otra->close();
        $this->mover('CON', 2, 8);
        $this->assertRechaza('hay 2 y se piden 8', fn () => $this->mover('CON', 2, 8));
    }

    public function test_lee_el_formulario(): void
    {
        $input = ['tipo' => (string) $this->tipos['COM'], 'fecha' => '2026-02-01', 'llave' => str_repeat('a', 32), 'lineas' => '[{"articulo":1,"bodega":2,"cantidad":"1,000.5","unitario":1200,"impuesto":19,"suma_impuesto":true}]'];
        $linea = DatosDocumento::fromInput($input)->lineas[0];
        $this->assertSame([10_005_000, 120_000, 19.0, true], [$linea->cantidad, $linea->unitario, $linea->impuesto, $linea->sumaImpuesto]);
        $this->assertRechaza('al menos un artículo', static fn () => DatosDocumento::fromInput(['lineas' => '[]'] + $input));
        $this->assertRechaza('mayor que cero', static fn () => DatosDocumento::fromInput(['lineas' => '[{"articulo":1,"bodega":2,"cantidad":0}]'] + $input));
        $this->assertRechaza('número válido', static fn () => DatosDocumento::fromInput(['lineas' => '[{"articulo":1,"bodega":2,"cantidad":-5}]'] + $input));
        $this->assertRechaza('Escriba la fecha', static fn () => DatosDocumento::fromInput(['fecha' => '2026-02-30'] + $input));
    }

    public function test_busca(): void
    {
        $compra = $this->mover('COM', 2, 10, 1000);
        $traslado = $this->mover('TRA', 2, 4, destino: 4);
        $this->revertir($compra, 1);
        $repository = new DocumentoRepository($this->db);

        $todos = $repository->search(new DocumentoSearch());
        $this->assertSame([3, 3, 0], [$todos['total'], $todos['estados']['confirmado']['count'], $todos['estados']['borrador']['count']]);
        $this->assertSame([$traslado], array_column($repository->search(new DocumentoSearch(bodega: 4))['filas'], 'id'));
        $this->assertSame([4000.0], array_column($repository->search(new DocumentoSearch(valor: '4000'))['filas'], 'total'));
        $porTexto = $repository->search(new DocumentoSearch(texto: 'papeleria', desde: '2026-06-01'));
        $this->assertSame(2, $porTexto['total']);
        $this->assertTrue($repository->search(new DocumentoSearch(numero: 1, tipo: $this->tipos['COM']))['filas'][0]['revertido']);
        $this->assertSame(['previous' => null, 'next' => null], $repository->neighbours($this->tipos['COM'], 1));
        $this->assertSame($compra, $repository->idOf($this->tipos['COM'], 1));
        $porDevolver = $repository->returnables('salida', 'contable', 'compra', 10, 1)['filas'];
        $this->assertSame([9.0, 1000.0], [$porDevolver[0]['pendiente'], $porDevolver[0]['unitario']]);
        $this->assertSame(['4 de Compra 1 a $1,000.00'], $repository->find($traslado)['movimientos'][0]['capas']);
    }

    public function test_la_auditoria_muestra_el_costo_que_calculo_el_sistema(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $this->mover('CON', 2, 4);
        $this->assertStringContainsString('|4|||4,000.00', $this->ultimoDetalle());
        $this->documentos()->save(null, $this->datos('CON', '2026-02-01', [self::linea(1, 2, 1)]), false);
        $this->assertStringContainsString('Por calcular', $this->ultimoDetalle());
    }

    private function ultimoDetalle(): string
    {
        return (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle');
    }

    public function test_cada_escritura_queda_auditada_con_detalle(): void
    {
        $compra = $this->mover('COM', 2, 10, 1000);
        $this->revertir($compra, 1);
        $this->anular($compra);
        $filas = $this->db->table('auditoria')->orderBy('id')->get(['accion', 'consecutivo', 'detalle']);
        $this->assertSame(['crear', 'reversar', 'anular'], $filas->pluck('accion')->all());
        $this->assertSame(['Compra 1'], $filas->pluck('consecutivo')->unique()->all());
        $this->assertStringContainsString('CUADERNO', $filas[0]->detalle);
        $this->assertStringContainsString('Reversión 1', $filas[1]->detalle);
        $this->assertStringContainsString('Confirmado → Anulado', $filas[2]->detalle);
    }
}
