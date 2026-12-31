<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TipoComprobante;

use Modules\Contabilidad\InvalidParametro;
use Modules\Contabilidad\TipoComprobante\TipoComprobante;
use Modules\Contabilidad\TipoComprobante\TipoComprobanteRecorder;
use Modules\Contabilidad\TipoComprobante\TiposComprobante;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class TipoComprobanteRecorderTest extends TestCase
{
    use ParametrosDatabase;

    /** El 19 tiene el estado en minúscula, como en la base real; el 16 no tiene categoría. */
    public function test_buscar_separa_los_que_reversan(): void
    {
        $this->tipos();
        $tipos = new TiposComprobante($this->throwawayConnection());

        $this->assertSame([
            ['id' => 5, 'codigo' => '5', 'nombre' => 'RECIBOS', 'categoria' => 'TESORERIA', 'movimiento' => 'Sin definir', 'manual' => false, 'estado' => 'S'],
            ['id' => 16, 'codigo' => '16', 'nombre' => 'MANUAL', 'categoria' => '', 'movimiento' => 'Entrada', 'manual' => true, 'estado' => 'N'],
            ['id' => 19, 'codigo' => '19', 'nombre' => 'AGREGACION', 'categoria' => 'CERRADA', 'movimiento' => 'Sin definir', 'manual' => false, 'estado' => 'S'],
        ], $tipos->buscar());
        $this->assertSame(['2005'], array_column($tipos->buscar(reversiones: true), 'codigo'));
        $this->assertSame(['5', '19'], array_column($tipos->buscar(estado: 'S'), 'codigo'));
        $this->assertSame(['5'], array_column($tipos->buscar(categoria: '1'), 'codigo'));
        $this->assertSame(['16'], array_column($tipos->buscar('manu'), 'codigo'));
    }

    public function test_el_formulario_dice_cual_lo_reversa(): void
    {
        $this->tipos();
        $tipos = new TiposComprobante($this->throwawayConnection());

        $this->assertSame(['codigo' => '5', 'nombre' => 'RECIBOS', 'categoria' => '1', 'movimiento' => '0', 'manual' => false, 'pareja' => '2005 - REVERSION RECIBOS', 'estado' => 'S'], $tipos->formulario('5'));
        $this->assertSame('5 - RECIBOS', $tipos->formulario('2005')['pareja'] ?? null);
        $this->assertNull($tipos->formulario('16')['pareja'] ?? null);
        $this->assertNull($tipos->formulario(''));
    }

    public function test_crear_agrega_tambien_el_que_lo_reversa(): void
    {
        $con = $this->tipos();

        $this->recorder()->crear(TipoComprobante::codigo(['codigo' => '090']), $this->tipo('Pagos electronicos', '1', '2'), $this->auditoria());

        $this->assertSame([
            ['Pagos electronicos', 'S', '90', 'S', '1', '2'],
            ['Reversion Pagos electronicos', 'S', '2090', 'S', '1', '2'],
        ], $this->filas($con, "SELECT nombre, estado, codigo, fijo, id_cat, tipo_movimiento FROM tipo_comprobante WHERE codigo LIKE '%90' ORDER BY id_tipo"));
        $this->assertSame(['crear', 'Tipos de comprobante', '90', [
            'Código' => '90', 'Nombre' => 'Pagos electronicos', 'Categoría' => '1 - TESORERIA', 'Movimiento' => 'Salida', 'Se reversa con' => '2090 - Reversion Pagos electronicos',
        ], []], $this->auditado($con));
    }

    public function test_no_crea_si_el_codigo_o_el_de_su_reversion_ya_existe(): void
    {
        $con = $this->tipos("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('SUELTA', 'S', '2008', 'S', '1', 0)");

        $this->assertRechaza('Ya existe el tipo de comprobante 5.', 'codigo', fn () => $this->recorder()->crear(5, $this->tipo('X', '1', '1'), $this->auditoria()));
        $this->assertRechaza('Ya existe el tipo de comprobante 2008.', 'codigo', fn () => $this->recorder()->crear(8, $this->tipo('X', '1', '1'), $this->auditoria()));
        $this->assertRechaza('La categoría no existe o está inactiva.', 'categoria', fn () => $this->recorder()->crear(9, $this->tipo('X', '3', '1'), $this->auditoria()));
        $this->assertSame([['5']], $this->filas($con, 'SELECT COUNT(*) FROM tipo_comprobante'));
    }

    /** La categoría que ya tenía puede estar inactiva; la página anterior cambiaba "Sin definir" por Entrada al guardar. */
    public function test_editar_no_toca_la_reversion_ni_lo_que_no_cambio(): void
    {
        $con = $this->tipos();

        $this->assertTrue($this->recorder()->editar('19', $this->tipo('COMPROBANTE DE AGREGACION', '3', '0'), $this->auditoria()));
        $this->assertSame([['COMPROBANTE DE AGREGACION', 's', '19', 'S', '3', '0']], $this->filas($con, "SELECT nombre, estado, codigo, fijo, id_cat, tipo_movimiento FROM tipo_comprobante WHERE codigo = '19'"));
        $this->assertSame(['editar', 'Tipos de comprobante', '19', ['Tipo de comprobante' => '19 - AGREGACION', 'Nombre' => 'AGREGACION → COMPROBANTE DE AGREGACION'], []], $this->auditado($con));

        $this->assertTrue($this->recorder()->editar('5', $this->tipo('RECIBOS DE CAJA', '1', '1'), $this->auditoria()));
        $this->assertSame([['REVERSION RECIBOS', '0']], $this->filas($con, "SELECT nombre, tipo_movimiento FROM tipo_comprobante WHERE codigo = '2005'"));
        $this->assertFalse($this->recorder()->editar('5', $this->tipo('RECIBOS DE CAJA', '1', '1'), $this->auditoria()));
        $this->assertRechaza('La categoría no existe o está inactiva.', 'categoria', fn () => $this->recorder()->editar('5', $this->tipo('RECIBOS DE CAJA', '3', '1'), $this->auditoria()));
        $this->assertRechaza('El tipo de comprobante no existe.', '', fn () => $this->recorder()->editar('', $this->tipo('X', '1', '1'), $this->auditoria()));
    }

    public function test_inactivar_no_toca_la_reversion(): void
    {
        $con = $this->tipos();

        $this->recorder()->cambiarEstado('5', false, $this->auditoria());

        $this->assertSame([['5', 'N'], ['2005', 'S']], $this->filas($con, "SELECT codigo, estado FROM tipo_comprobante WHERE codigo IN ('5', '2005') ORDER BY id_tipo"));
        $this->assertSame(['anular', 'Tipos de comprobante', '5', ['Tipo de comprobante' => '5 - RECIBOS', 'Estado' => 'Activo → Inactivo'], []], $this->auditado($con));
    }

    #[DataProvider('codigosMalos')]
    public function test_el_codigo_deja_lugar_al_de_la_reversion(string $codigo): void
    {
        $this->expectExceptionObject(new InvalidParametro('El código va del 1 al 1999.'));
        TipoComprobante::codigo(['codigo' => $codigo]);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function codigosMalos(): iterable
    {
        yield from [[''], ['0'], ['2000'], ['12a'], ['10000']];
    }

    public function test_el_nombre_de_uno_nuevo_deja_lugar_al_de_la_reversion(): void
    {
        $this->assertSame(300, mb_strlen(TipoComprobante::fromInput(['nombre' => str_repeat('A', 290), 'categoria' => '1', 'movimiento' => '1'], TipoComprobante::LARGO_NUEVO)->reversion()->nombre));

        $this->expectExceptionObject(new InvalidParametro('El nombre tiene más de 290 letras.'));
        TipoComprobante::fromInput(['nombre' => str_repeat('A', 291), 'categoria' => '1', 'movimiento' => '1'], TipoComprobante::LARGO_NUEVO);
    }

    private function tipos(string ...$mas): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO categoria_compro VALUES (1, 'TESORERIA', 'S'), (3, 'CERRADA', 'N')",
            "INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('AGREGACION', 's', '19', 'S', '3', 0), ('RECIBOS', 'S', '5', 'S', '1', 0), ('REVERSION RECIBOS', 'S', '2005', 'S', '1', 0), ('MANUAL', 'N', '16', 'N', '', 1)",
            ...$mas,
        );
    }

    private function tipo(string $nombre, string $categoria, string $movimiento): TipoComprobante
    {
        return TipoComprobante::fromInput(['nombre' => $nombre, 'categoria' => $categoria, 'movimiento' => $movimiento]);
    }

    private function recorder(): TipoComprobanteRecorder
    {
        return new TipoComprobanteRecorder($this->throwawayConnection());
    }
}
