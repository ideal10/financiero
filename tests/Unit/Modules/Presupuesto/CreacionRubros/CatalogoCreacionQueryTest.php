<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\CreacionRubros;

use Modules\Presupuesto\CreacionRubros\CatalogoCreacionQuery;
use Modules\Presupuesto\CreacionRubros\InvalidCreacionRubro;
use PHPUnit\Framework\TestCase;

/**
 * Las listas para elegir las partes de un rubro nuevo, como las buscaban
 * los modales de la pantalla legacy.
 */
final class CatalogoCreacionQueryTest extends TestCase
{
    use CreacionRubrosDatabase;

    /**
     * @param  array<string, mixed>  $filtros
     * @return list<string>
     */
    private function codigos(string $lista, string $texto = '', array $filtros = [], int $pagina = 1, int $porPagina = 25): array
    {
        return array_column((new CatalogoCreacionQuery($this->db))->buscar($lista, $texto, $filtros, '2026', $pagina, $porPagina)['filas'], 'codigo');
    }

    public function test_cuentas_de_gastos_marcadas_para_la_dependencia_de_tipo_c_de_la_ultima_version_con_su_auxiliar(): void
    {
        $this->creacionDatabase();

        $this->assertSame(['2.1.1.01', '2.1.1.01-01'], $this->codigos('cuentas_gastos', '', ['dependencia' => '16']), 'Sin la de otra versión ni el auxiliar de otra dependencia, aunque esté marcado.');
        $this->assertSame(['2.1.1.01', '2.1.1.01-01'], $this->codigos('cuentas_gastos', 'Suel', ['dependencia' => '16']));
        $this->assertSame([], $this->codigos('cuentas_gastos', 'basico', ['dependencia' => '16']));
        $this->assertSame(['2.1.1.02', '2.1.1.02-01'], $this->codigos('cuentas_gastos', '', ['dependencia' => '21']));
        $this->assertSame([], $this->codigos('cuentas_gastos', '', ['dependencia' => '30']), 'Una dependencia sin cuentas marcadas no ve ninguna.');
    }

    public function test_cuentas_de_gastos_piden_la_dependencia(): void
    {
        $this->creacionDatabase();

        $this->expectException(InvalidCreacionRubro::class);
        $this->expectExceptionMessage('Primero elija la dependencia');
        $this->codigos('cuentas_gastos');
    }

    public function test_cuentas_de_ingresos_solo_las_seleccionadas(): void
    {
        $this->creacionDatabase();

        $this->assertSame(['1.1.01'], $this->codigos('cuentas_ingresos'));
    }

    public function test_fuentes_de_la_version_1_por_cualquier_parte_del_codigo_o_del_nombre(): void
    {
        $this->creacionDatabase();

        $this->assertSame(['1.2.1', '1.3.2'], $this->codigos('fuentes'));
        $this->assertSame(['1.3.2'], $this->codigos('fuentes', 'educa'));
    }

    public function test_proyectos_inscritos_filtrados_por_sector_programa_bpin_u_objeto(): void
    {
        $this->creacionDatabase();

        $this->assertSame(['2026000003', '2026000001'], $this->codigos('proyectos'));
        $this->assertSame(['2026000001'], $this->codigos('proyectos', '', ['sector' => '40']));
        $this->assertSame(['2026000003'], $this->codigos('proyectos', '', ['programa' => '2201']));
        $this->assertSame(['2026000003'], $this->codigos('proyectos', 'Colegio'));
    }

    public function test_indicadores_del_proyecto_de_cualquier_vigencia(): void
    {
        $this->creacionDatabase();

        $this->assertSame(['400301700', '400302000'], $this->codigos('indicadores', '', ['proyecto' => 1]));
        $this->assertSame(['400302000'], $this->codigos('indicadores', 'Pozos', ['proyecto' => 1]));
    }

    public function test_metas_del_indicador_en_la_vigencia_con_su_nombre(): void
    {
        $this->creacionDatabase();

        $filas = (new CatalogoCreacionQuery($this->db))->buscar('metas', '', ['proyecto' => 1, 'indicador' => '400301700'], '2026', 1, 25)['filas'];

        $this->assertSame([['codigo' => 'M1', 'nombre' => 'Construir 2 acueductos']], $filas);
    }

    public function test_pagina_los_resultados(): void
    {
        $this->creacionDatabase();

        $resultado = (new CatalogoCreacionQuery($this->db))->buscar('fuentes', '', [], '2026', 2, 1);

        $this->assertSame(['1.3.2'], array_column($resultado['filas'], 'codigo'));
        $this->assertSame(2, $resultado['total']);
        $this->assertSame(2, $resultado['paginas']);
    }

    public function test_listas_dependencias_activas_de_la_vigencia_y_vigencias_del_gasto(): void
    {
        $this->creacionDatabase();

        $listas = (new CatalogoCreacionQuery($this->db))->listas('2026');

        $this->assertSame([['codigo' => '16', 'nombre' => 'Despacho']], $listas['dependencias']);
        $this->assertSame(['1', '2'], array_column($listas['vigencias'], 'codigo'));
        $this->assertSame(['22', '40'], array_column($listas['sectores'], 'codigo'));
        $this->assertSame([['sector' => '22', 'codigo' => '2201', 'nombre' => 'Calidad educativa'], ['sector' => '40', 'codigo' => '4003', 'nombre' => 'Acceso al agua']], $listas['programas']);
    }
}
