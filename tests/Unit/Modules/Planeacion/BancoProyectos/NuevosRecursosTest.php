<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use Modules\Planeacion\BancoProyectos\NuevosRecursos;
use PHPUnit\Framework\TestCase;

final class NuevosRecursosTest extends TestCase
{
    private const array FUENTE = ['indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026'];

    public function test_el_vigente_sale_de_las_partes_y_no_del_que_llega(): void
    {
        $recursos = NuevosRecursos::fromInput([self::FUENTE + ['inicial' => '1,000', 'adicion' => 500.55, 'reduccion' => 100, 'credito' => 50, 'contracredito' => 20, 'valor' => 9]]);

        $this->assertSame(['2026|240900100|24.1|1.1|CSF' => self::FUENTE + ['inicial' => 1000.0, 'adicion' => 500.55, 'reduccion' => 100.0, 'credito' => 50.0, 'contracredito' => 20.0, 'valor' => 1430.55]], $recursos);
    }

    public function test_no_acepta_una_fuente_incompleta_ni_repetida(): void
    {
        $con = static fn (array $cambios): array => $cambios + self::FUENTE;
        foreach ([
            [[$con(['medio_pago' => 'XX'])], 'Está incompleta'],
            [[$con(['vigencia' => '26'])], 'Está incompleta'],
            [[$con(['fuente' => ''])], 'Está incompleta'],
            [['texto'], 'formato válido'],
            [[self::FUENTE, $con(['meta' => '24.1 '])], 'Está repetida la fuente 1.1 (CSF) de la meta 24.1 en 2026'],
        ] as [$filas, $mensaje]) {
            $this->rechaza($filas, $mensaje);
        }
    }

    public function test_no_acepta_partes_negativas_ni_un_vigente_negativo(): void
    {
        foreach ([[['inicial' => -1], 'no pueden ser negativos'], [['inicial' => 'x'], 'Revise los valores'], [['inicial' => 10, 'contracredito' => 11], 'suman más que lo que tiene']] as [$partes, $mensaje]) {
            $this->rechaza([self::FUENTE + $partes], $mensaje);
        }
    }

    /** @param  list<mixed>  $filas */
    private function rechaza(array $filas, string $mensaje): void
    {
        try {
            NuevosRecursos::fromInput($filas);
            $this->fail('Se esperaba un error.');
        } catch (InvalidProyecto $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
            $this->assertSame('recursos', $error->campo);
        }
    }
}
