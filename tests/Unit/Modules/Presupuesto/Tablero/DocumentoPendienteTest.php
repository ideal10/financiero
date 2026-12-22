<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Tablero;

use Modules\Presupuesto\Tablero\DocumentoPendiente;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentoPendienteTest extends TestCase
{
    private static function documento(int $dias, float $valor, float $ejecutado = 0.0, string $tercero = '123'): DocumentoPendiente
    {
        return new DocumentoPendiente('1', '2025', '2025-01-01', $dias, $tercero, $tercero === '9' ? '' : 'JUAN', 'Objeto', $valor, $ejecutado);
    }

    /**
     * @return list<array{int, int}>
     */
    public static function bordes(): array
    {
        return [[0, 0], [30, 0], [31, 1], [90, 1], [91, 2], [180, 2], [181, 3], [270, 3], [271, 4], [900, 4]];
    }

    #[DataProvider('bordes')]
    public function test_el_rango_de_cada_edad(int $dias, int $rango): void
    {
        $this->assertSame($rango, self::documento($dias, 1)->rango());
    }

    public function test_la_edad_es_a_la_fecha_de_corte(): void
    {
        $this->assertSame(0, DocumentoPendiente::edad('2025-06-30', '2025-06-30'));
        $this->assertSame(180, DocumentoPendiente::edad('2025-01-01 00:00:00', '2025-06-30'));
    }

    public function test_suma_el_saldo_por_edad_con_todos_los_rangos(): void
    {
        $this->assertSame([
            ['nombre' => '0 a 30 días', 'cantidad' => 2, 'saldo' => 100.3],
            ['nombre' => '31 a 90 días', 'cantidad' => 0, 'saldo' => 0.0],
            ['nombre' => '91 a 180 días', 'cantidad' => 0, 'saldo' => 0.0],
            ['nombre' => '181 a 270 días', 'cantidad' => 0, 'saldo' => 0.0],
            ['nombre' => 'Más de 270 días', 'cantidad' => 1, 'saldo' => 50.0],
        ], DocumentoPendiente::porEdad([self::documento(1, 100.1), self::documento(30, 0.3, 0.1), self::documento(271, 80, 30)]));
    }

    public function test_junta_los_terceros_de_mayor_a_menor_saldo(): void
    {
        $this->assertSame([
            ['documento' => '9', 'nombre' => 'Sin nombre registrado', 'cantidad' => 1, 'saldo' => 70.0],
            ['documento' => '123', 'nombre' => 'JUAN', 'cantidad' => 2, 'saldo' => 30.0],
        ], DocumentoPendiente::porTercero([self::documento(1, 10), self::documento(1, 70, 0, '9'), self::documento(1, 25, 5)]));
    }
}
