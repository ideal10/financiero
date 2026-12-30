<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablesGenerales;

use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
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
        $this->assertSame([2, 1], array_column($repository->vigencias(), 'id'));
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

    /** Antes la liquidación tomaba las del último año creado: crear 2026 cambiaba la nómina de 2025. */
    public function test_cada_vigencia_usa_las_suyas(): void
    {
        $this->variablesDatabase();
        $repository = $this->repository();

        $anterior = $repository->deVigencia(2025);

        $this->assertSame(2025, $anterior->vigencia);
        $this->assertNotSame($repository->deVigencia(2026)->valores['salario'], $anterior->valores['salario']);
        $this->assertSame([2025 => $anterior->valores['salario'], 2026 => $repository->deVigencia(2026)->valores['salario']], $repository->salariosMinimos());
    }

    public function test_sin_las_de_la_vigencia_dice_cual_falta_y_no_usa_otras(): void
    {
        $this->variablesDatabase();

        $this->expectExceptionObject(new SinVariablesGenerales(2027));
        $this->expectExceptionMessage('No existen las variables generales de 2027.');

        $this->repository()->deVigencia(2027);
    }

    private function repository(): VariablesGeneralesRepository
    {
        return new VariablesGeneralesRepository($this->throwawayConnection());
    }
}
