<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablesGenerales;

use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;
use PHPUnit\Framework\TestCase;

final class VariablesGeneralesRepositoryTest extends TestCase
{
    use VariablesGeneralesTables;

    /** Antes el total se contaba con el LIMIT de la página, y desde la segunda salía en cero. */
    public function test_buscar_cuenta_todas_las_vigencias_en_cualquier_pagina(): void
    {
        $this->variablesDatabase();
        $repository = $this->repository();

        $segunda = $repository->buscar(porPagina: 1, pagina: 2);

        $this->assertSame([[2025], 2, 2, 2], [array_column($segunda['filas'], 'vigencia'), $segunda['total'], $segunda['paginas'], $segunda['pagina']]);
        $this->assertSame([2026, 2025], array_column($repository->buscar(porPagina: 0)['filas'], 'vigencia'));
        $this->assertSame([2025], array_column($repository->buscar('2025')['filas'], 'vigencia'));
        $this->assertSame([], $repository->buscar('%')['filas']);
    }

    public function test_las_flechas_siguen_los_anios_y_no_el_orden_en_que_se_crearon(): void
    {
        $this->variablesDatabase();
        $repository = $this->repository();

        $this->assertSame(['anterior' => 2, 'siguiente' => 0], $repository->vecinos(1));
        $this->assertSame(['anterior' => 0, 'siguiente' => 1], $repository->vecinos(2));
        $this->assertSame(['anterior' => 1, 'siguiente' => 0], $repository->vecinos(PHP_INT_MAX));
    }

    public function test_los_terceros_llevan_su_nombre_o_vacio_si_no_existen(): void
    {
        $this->variablesDatabase();
        $repository = $this->repository();

        $terceros = $repository->terceros($repository->encontrar(1));

        $this->assertSame(['code' => '860', 'name' => 'POSITIVA'], $terceros['arl']);
        $this->assertSame(['code' => '604', 'name' => ''], $terceros['inst']);
        $this->assertNull($repository->encontrar(9));
    }

    private function repository(): VariablesGeneralesRepository
    {
        return new VariablesGeneralesRepository($this->throwawayConnection());
    }
}
