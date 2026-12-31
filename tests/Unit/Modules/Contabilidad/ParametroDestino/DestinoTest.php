<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ParametroDestino;

use Modules\Contabilidad\ParametroDestino\Destino;
use Modules\Contabilidad\ParametroDestino\InvalidDestino;
use Modules\Contabilidad\ParametroDestino\ListaDestinos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DestinoTest extends TestCase
{
    /** Como antes: las cuentas se pueden agregar después. */
    public function test_se_puede_guardar_sin_cuentas(): void
    {
        $this->assertSame([], Destino::fromInput(['nombre' => 'GASTO'], ListaDestinos::Compra)->rangos);
    }

    /** El orden es el del plan de cuentas, como texto: 590501 es mayor que 51, y 9 mayor que 10. */
    public function test_el_orden_de_las_cuentas_es_el_del_plan(): void
    {
        $destino = Destino::fromInput(self::entrada('GASTO', [['51', '590501'], ['10', '9'], ['51', '51']]), ListaDestinos::Compra);

        $this->assertSame(['51|590501|', '10|9|', '51|51|'], $destino->claves());
    }

    public function test_las_mismas_cuentas_se_repiten_con_otra_fecha_solo_en_salidas_de_almacen(): void
    {
        $entrada = self::entrada('CONSUMO', [['51', '59', '2026-01-01'], ['51', '59', '2027-01-01']]);

        $this->assertCount(2, Destino::fromInput($entrada, ListaDestinos::SalidaAlmacen)->rangos);
        $this->expectExceptionObject(new InvalidDestino('Las cuentas 51 a 59 están repetidas.'));
        Destino::fromInput($entrada, ListaDestinos::Compra);
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar(array $entrada, ListaDestinos $lista, string $mensaje, string $campo): void
    {
        try {
            Destino::fromInput($entrada, $lista);
            $this->fail('No lo rechazó');
        } catch (InvalidDestino $error) {
            $this->assertSame([$mensaje, $campo], [$error->getMessage(), $error->campo]);
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, ListaDestinos, string, string}>
     */
    public static function rechazados(): array
    {
        return [
            'sin nombre' => [['nombre' => '  '], ListaDestinos::Compra, 'Escriba el nombre.', 'nombre'],
            'nombre largo' => [['nombre' => str_repeat('A', 201)], ListaDestinos::Compra, 'El nombre tiene más de 200 letras.', 'nombre'],
            'sin la última cuenta' => [self::entrada('GASTO', [['51', '']]), ListaDestinos::Compra, 'Escoja la primera y la última cuenta de cada fila.', 'rangos'],
            'una fila que no es' => [['nombre' => 'GASTO', 'rangos' => '["51"]'], ListaDestinos::Compra, 'Escoja la primera y la última cuenta de cada fila.', 'rangos'],
            'al revés' => [self::entrada('GASTO', [['590501', '51']]), ListaDestinos::Compra, 'La cuenta 51 va antes de la 590501: escoja la última después de la primera.', 'rangos'],
            'sin fecha' => [self::entrada('CONSUMO', [['51', '59']]), ListaDestinos::SalidaAlmacen, 'Cuentas 51 a 59: escriba desde qué fecha rigen.', 'rangos'],
            'fecha que no existe' => [self::entrada('CONSUMO', [['51', '59', '2026-02-30']]), ListaDestinos::SalidaAlmacen, 'Cuentas 51 a 59: escriba desde qué fecha rigen.', 'rangos'],
        ];
    }

    /**
     * @param  list<list<string>>  $rangos
     * @return array{nombre: string, rangos: string}
     */
    private static function entrada(string $nombre, array $rangos): array
    {
        return ['nombre' => $nombre, 'rangos' => (string) json_encode(array_map(static fn (array $rango): array => ['desde' => $rango[0], 'hasta' => $rango[1], 'fecha' => $rango[2] ?? ''], $rangos))];
    }
}
