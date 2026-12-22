<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeccionesPresupuestales;

use Modules\Presupuesto\SeccionesPresupuestales\FiltrosSecciones;
use Modules\Presupuesto\SeccionesPresupuestales\InvalidSeccionPresupuestal;
use Modules\Presupuesto\SeccionesPresupuestales\SeccionPresupuestal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SeccionPresupuestalTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function envio(array $cambios = []): array
    {
        return $cambios + ['codigo' => '30', 'nombre' => 'Fondo de salud', 'tipo' => 'S', 'estado' => 'S'];
    }

    /** Sin tildes, eñes ni comas, como la legacy; las mayúsculas son nuevas. */
    public function test_lee_el_formulario_con_el_nombre_limpio(): void
    {
        $seccion = SeccionPresupuestal::fromInput(self::envio(['codigo' => ' a1 ', 'nombre' => "  Personería,  niñez \n y educación; "]));

        $this->assertSame(['codigo' => 'A1', 'nombre' => 'PERSONERIA NINEZ Y EDUCACION', 'tipo' => 'S', 'estado' => 'S'], $seccion->toArray());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): iterable
    {
        yield 'sin código' => [['codigo' => ''], 'codigo'];
        yield 'código de tres' => [['codigo' => '160'], 'codigo'];
        yield 'código con signos' => [['codigo' => '1-'], 'codigo'];
        yield 'código que no es texto' => [['codigo' => ['16']], 'codigo'];
        yield 'sin nombre' => [['nombre' => '  '], 'nombre'];
        yield 'nombre solo con comas' => [['nombre' => ' , ; '], 'nombre'];
        yield 'nombre de 101' => [['nombre' => str_repeat('Ñ', 101)], 'nombre'];
        yield 'sin tipo' => [['tipo' => ''], 'tipo'];
        yield 'estado desconocido' => [['estado' => 'X'], 'estado'];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidos')]
    public function test_rechaza(array $cambios, string $campo): void
    {
        try {
            SeccionPresupuestal::fromInput(self::envio($cambios));
            $this->fail('Se esperaba un error.');
        } catch (InvalidSeccionPresupuestal $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    public function test_los_filtros_desconocidos_no_filtran(): void
    {
        $this->assertEquals(new FiltrosSecciones(), FiltrosSecciones::fromInput(['texto' => ['x'], 'tipo' => 'Z', 'estado' => 'Z', 'pagina' => '-3']));
        $this->assertEquals(new FiltrosSecciones('a', 'N', 'S', 0, 2), FiltrosSecciones::fromInput(['texto' => ' a ', 'tipo' => 'N', 'estado' => 'S', 'por_pagina' => '0', 'pagina' => '2']));
    }
}
