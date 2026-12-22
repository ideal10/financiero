<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Tablero;

use Modules\Presupuesto\Tablero\FiltrosTablero;
use Modules\Presupuesto\Tablero\InvalidTablero;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FiltrosTableroTest extends TestCase
{
    public function test_lee_las_listas_sin_vacios_ni_repetidos(): void
    {
        $filtros = FiltrosTablero::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-06-30', 'dependencias' => ['16', '', '16'], 'fuentes' => '1.2.1', 'vigencias_gasto' => [['x']]]);

        $this->assertSame(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-06-30', 'dependencias' => ['16'], 'fuentes' => ['1.2.1'], 'vigencias_gasto' => []], $filtros->toArray());
        $this->assertSame('Del 01/01/2025 al 30/06/2025', $filtros->rango());
        $this->assertSame('30 de junio', $filtros->corte());
        $this->assertFalse($filtros->sinFiltros());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function fechasMalas(): array
    {
        return [
            'inicial inválida' => ['2025-02-30', '2025-06-30', 'fecha_inicial'],
            'final vacía' => ['2025-01-01', '', 'fecha_final'],
            'al revés' => ['2025-06-30', '2025-01-01', 'fecha_final'],
            'de dos años' => ['2024-12-01', '2025-01-31', 'fecha_final'],
        ];
    }

    #[DataProvider('fechasMalas')]
    public function test_rechaza_las_fechas_que_no_sirven(string $inicial, string $final, string $campo): void
    {
        try {
            FiltrosTablero::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final]);
            $this->fail('Debió rechazarlas.');
        } catch (InvalidTablero $error) {
            $this->assertSame([$campo], array_keys($error->errors));
        }
    }

    public function test_la_fuente_se_compara_sin_sufijo_y_lo_vacio_es_todo(): void
    {
        $filtros = new FiltrosTablero('2025-01-01', '2025-12-31', ['16'], ['1.2.1'], ['1']);

        $this->assertTrue($filtros->incluye('16', '1.2.1_01', '1'));
        $this->assertFalse($filtros->incluye('160', '1.2.1', '1'));
        $this->assertFalse($filtros->incluye('16', '1.2.10', '1'));
        $this->assertFalse($filtros->incluye('16', '1.2.1', '2'));
        $this->assertTrue((new FiltrosTablero('2025-01-01', '2025-12-31'))->incluye('160', '', ''));
    }

    public function test_los_mismos_dias_en_otro_anio(): void
    {
        $this->assertSame(['2023-01-01', '2023-02-28'], (new FiltrosTablero('2024-01-01', '2024-02-29'))->rangoEn(2023));
        $this->assertSame(['2024-03-01', '2024-12-21'], (new FiltrosTablero('2026-03-01', '2026-12-21'))->rangoEn(2024));
    }
}
