<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\LineasEstrategicas;

use Modules\Planeacion\LineasEstrategicas\FiltrosLineas;
use Modules\Planeacion\LineasEstrategicas\InvalidLineaEstrategica;
use Modules\Planeacion\LineasEstrategicas\LineaEstrategica;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LineaEstrategicaTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function envio(array $cambios = []): array
    {
        return $cambios + ['plan' => '1', 'nombre' => 'Social', 'descripcion' => 'Lo social', 'prioridad' => '2', 'color' => '#255290'];
    }

    public function test_conserva_el_numeral_del_color(): void
    {
        $linea = LineaEstrategica::fromInput(self::envio(['color' => '#25529A']));

        $this->assertSame('#25529a', $linea->columnas()['color_representativo']);
        $this->assertSame(['SOCIAL', 'LO SOCIAL', '2 - Alta'], [$linea->nombre, $linea->descripcion, $linea->nombrePrioridad()]);
    }

    /** La pantalla anterior le quitaba el "#" al guardar. */
    public function test_recupera_el_numeral_de_un_color_ya_guardado_sin_el(): void
    {
        $fila = (object) ['pdt_id' => 1, 'nombre' => 'X', 'descripcion' => 'X', 'prioridad' => 1, 'color_representativo' => '255290', 'estado' => 'S'];

        $this->assertSame('#255290', LineaEstrategica::fromRow($fila)->color);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): iterable
    {
        yield 'sin plan' => [['plan' => ''], 'plan'];
        yield 'sin nombre' => [['nombre' => ''], 'nombre'];
        yield 'nombre largo' => [['nombre' => str_repeat('a', 101)], 'nombre'];
        yield 'prioridad fuera de rango' => [['prioridad' => '6'], 'prioridad'];
        yield 'prioridad con decimales' => [['prioridad' => '1.5'], 'prioridad'];
        yield 'color sin numeral' => [['color' => '255290'], 'color'];
        yield 'sin descripción' => [['descripcion' => ' '], 'descripcion'];
        yield 'descripción que no cabe' => [['descripcion' => str_repeat('a', 65536)], 'descripcion'];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_lo_que_falta_o_no_cabe(array $cambios, string $campo): void
    {
        try {
            LineaEstrategica::fromInput(self::envio($cambios));
            $this->fail('Se esperaba un error.');
        } catch (InvalidLineaEstrategica $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    public function test_el_filtro_acepta_el_codigo_con_su_prefijo(): void
    {
        $this->assertSame('12', FiltrosLineas::fromInput(['codigo' => 'le-12'])->codigo);
        $this->assertSame('12', FiltrosLineas::fromInput(['codigo' => '12'])->codigo);
    }
}
