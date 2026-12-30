<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use Modules\Almacen\Inventario\Decimales;
use PHPUnit\Framework\TestCase;

final class DecimalesTest extends TestCase
{
    public function test_lee_y_escribe_sin_perder_cifras(): void
    {
        $this->assertSame([125000, -5, 0, 1234567], [Decimales::leer('12.5', 4), Decimales::leer('-0.0005', 4), Decimales::leer('0', 2), Decimales::leer(' 12345.6700 ', 2)]);
        $this->assertSame([null, null, null, null, null], array_map(static fn (string $texto): ?int => Decimales::leer($texto, 2), ['', '1,5', '1.005', '1e3', str_repeat('9', 15)]));
        $this->assertSame(['-0.0005', '12.5000', '0.07'], [Decimales::texto(-5, 4), Decimales::texto(125000, 4), Decimales::texto(7, 2)]);
        $this->assertSame(['12.5', '100', '0'], array_map(Decimales::cantidad(...), [125000, 1000000, 0]));
    }

    public function test_reparte_el_costo_al_centavo_mas_cercano(): void
    {
        $this->assertSame([3333, 6667, 10000, 0], [Decimales::proporcion(10000, 1, 3), Decimales::proporcion(10000, 2, 3), Decimales::proporcion(10000, 3, 3), Decimales::proporcion(0, 1, 3)]);
        // La mitad exacta sube.
        $this->assertSame(1, Decimales::proporcion(1, 1, 2));
    }

    public function test_reparte_valores_cuyo_producto_no_cabe_en_un_entero(): void
    {
        // 10 billones entre 3 millones de unidades, por 1 millón: 10^15 × 10^10 desborda.
        $this->assertSame(333_333_333_333_333, Decimales::proporcion(1_000_000_000_000_000, 10_000_000_000, 30_000_000_000));
    }

    public function test_el_costo_de_una_unidad(): void
    {
        $this->assertSame([13000, 3333, 0, 6667], [Decimales::unitario(260000, 200000), Decimales::unitario(10000, 30000), Decimales::unitario(0, 0), Decimales::unitario(20000, 30000)]);
        $this->assertSame(20000, Decimales::unitario(10000, 5000));
    }
}
