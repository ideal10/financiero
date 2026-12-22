<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Dependencias;

use Modules\Presupuesto\Dependencias\Dependencia;
use Modules\Presupuesto\Dependencias\FiltrosDependencias;
use Modules\Presupuesto\Dependencias\InvalidDependencia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DependenciaTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function envio(array $cambios = []): array
    {
        return $cambios + ['codigo' => '16', 'nombre' => 'Administración central', 'seccion' => '05', 'vigencia' => '2026', 'entidad' => '', 'estado' => 'S'];
    }

    public function test_lee_el_formulario_con_el_nombre_en_mayusculas_y_la_seccion_como_texto(): void
    {
        $dependencia = Dependencia::fromInput(self::envio(['codigo' => ' a1 ', 'nombre' => "  Administración \n central "]));

        $this->assertSame(
            ['codigo' => 'A1', 'nombre' => 'ADMINISTRACIÓN CENTRAL', 'seccion' => '05', 'vigencia' => '2026', 'entidad' => '', 'estado' => 'S'],
            $dependencia->toArray(),
        );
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
        yield 'nombre de 51' => [['nombre' => str_repeat('Ñ', 51)], 'nombre'];
        yield 'sin sección' => [['seccion' => ''], 'seccion'];
        yield 'vigencia corta' => [['vigencia' => '26'], 'vigencia'];
        yield 'vigencia fuera de siglo' => [['vigencia' => '1999'], 'vigencia'];
        yield 'estado desconocido' => [['estado' => 'X'], 'estado'];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidos')]
    public function test_dice_en_que_campo_esta_el_error(array $cambios, string $campo): void
    {
        try {
            Dependencia::fromInput(self::envio($cambios));
            $this->fail('Se esperaba un error.');
        } catch (InvalidDependencia $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    public function test_un_nombre_de_50_letras_con_tilde_cabe(): void
    {
        $this->assertSame(str_repeat('Ñ', 50), Dependencia::fromInput(self::envio(['nombre' => str_repeat('ñ', 50)]))->nombre);
    }

    public function test_los_filtros_ignoran_lo_que_no_se_entiende(): void
    {
        $filtros = FiltrosDependencias::fromInput(['texto' => ['x'], 'estado' => 'Z', 'por_pagina' => '-5', 'pagina' => '0']);

        $this->assertSame(['', '', 0, 1], [$filtros->texto, $filtros->estado, $filtros->porPagina, $filtros->pagina]);
        $this->assertSame(FiltrosDependencias::POR_PAGINA, FiltrosDependencias::fromInput([])->porPagina);
    }
}
