<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConstitucionCierre;

use Modules\Presupuesto\ConstitucionCierre\SaldosCierreQuery;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\EjecucionGastos\EjecucionGastosDatabase;

/**
 * La apropiación con que se comparan las reservas es la definitiva de la
 * ejecución de gastos.
 */
final class ApropiacionCierreTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
    }

    public function test_es_la_definitiva_de_la_ejecucion_sin_la_deuda(): void
    {
        $esperada = ['funcionamiento' => 0.0, 'inversion' => 0.0];
        foreach ((new EjecucionGastosQuery($this->db, []))->movimientos($this->db, new FiltrosEjecucion('2025-01-01', '2025-12-31')) as $movimiento) {
            if (! str_starts_with($movimiento->cuenta, '2.2')) {
                $esperada[$movimiento->clase] += match ($movimiento->columna) {
                    'inicial', 'adicion', 'credito' => $movimiento->valor,
                    'reduccion', 'contracredito' => -$movimiento->valor,
                    default => 0.0,
                };
            }
        }

        $apropiacion = (new SaldosCierreQuery($this->db))->apropiacion('2025');

        $this->assertSame($esperada, $apropiacion);
        $this->assertGreaterThan(0.0, $apropiacion['funcionamiento']);
        $this->assertGreaterThan(0.0, $apropiacion['inversion']);
    }
}
