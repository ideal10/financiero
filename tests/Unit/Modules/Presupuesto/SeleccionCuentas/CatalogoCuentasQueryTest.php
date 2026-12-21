<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeleccionCuentas;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\SeleccionCuentas\CuentaCatalogo;
use PHPUnit\Framework\TestCase;

/**
 * Lo que lee la pantalla, como SeleccionCuentasGastosModel /
 * SeleccionCuentasIngresosModel.
 */
final class CatalogoCuentasQueryTest extends TestCase
{
    use SeleccionCuentasDatabase;

    protected function setUp(): void
    {
        $this->seleccionDatabase();
    }

    public function test_dependencias_son_las_secciones_activas_por_id(): void
    {
        self::assertSame([
            ['codigo' => '16', 'nombre' => 'Administración central'],
            ['codigo' => '21', 'nombre' => 'Concejo'],
        ], $this->query()->dependencias());
    }

    public function test_cuentas_de_la_ultima_version_con_los_auxiliares_de_la_dependencia_por_codigo(): void
    {
        $cuentas = $this->query()->cuentas(CatalogoPresupuestal::Gastos, '16');

        self::assertSame(['2.1', '2.1.1', '2.1.1.01', '2.1.1.01-01', '2.1.1.02', '2.1.10'], array_map(fn (CuentaCatalogo $c): string => $c->rubro(), $cuentas));
        self::assertSame('Cuenta 2.1.1.01 - Planta', $cuentas[3]->nombreCompleto());
        self::assertSame(1, $cuentas[2]->auxiliares);
        self::assertSame(0, $cuentas[4]->auxiliares);
    }

    public function test_marca_las_seleccionadas_de_la_dependencia(): void
    {
        $this->db->table('cuentasgastosccpetseleccionadas')->insert([
            ['codigo' => '2.1.1.02', 'nombre' => 'x', 'tipo' => 'C', 'nivel' => 4, 'user' => 'u', 'dependencia' => '16'],
            ['codigo' => '2.1.1.01', 'nombre' => 'x', 'tipo' => 'C', 'nivel' => 4, 'user' => 'u', 'dependencia' => '21'],
        ]);

        $seleccionadas = array_map(
            fn (CuentaCatalogo $c): string => $c->rubro(),
            array_filter($this->query()->cuentas(CatalogoPresupuestal::Gastos, '16'), fn (CuentaCatalogo $c): bool => $c->seleccionada),
        );

        self::assertSame(['2.1.1.02'], array_values($seleccionadas));
    }

    public function test_el_catalogo_de_ingresos_es_otra_tabla(): void
    {
        self::assertSame(['1.1.01'], array_map(fn (CuentaCatalogo $c): string => $c->rubro(), $this->query()->cuentas(CatalogoPresupuestal::Ingresos, '16')));
    }

    public function test_auxiliares_de_la_cuenta_en_la_dependencia(): void
    {
        self::assertSame(['cpc' => false, 'auxiliares' => [['codigo_auxiliar' => '01', 'nombre' => 'Del concejo']]], $this->query()->auxiliares(CatalogoPresupuestal::Gastos, '2.1.1.01', '21'));
        self::assertSame(['cpc' => false, 'auxiliares' => []], $this->query()->auxiliares(CatalogoPresupuestal::Gastos, '2.1.1.02', '16'));
    }

    public function test_auxiliar_en_uso_si_tiene_presupuesto_en_la_dependencia(): void
    {
        $this->db->table('ccpet_traslados')->insert(['cuenta' => '2.1.1.01-01', 'seccion_presupuestal' => '16']);
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.1.01-02', 'seccion_presupuestal' => '21']);

        self::assertSame(['01'], $this->query()->auxiliaresEnUso(CatalogoPresupuestal::Gastos, '2.1.1.01', '16', ['01', '02']));
    }

    public function test_seleccionadas_con_sus_cuentas_de_agrupacion(): void
    {
        $this->db->table('cuentasgastosccpetseleccionadas')->insert(['codigo' => '2.1.1.02', 'nombre' => 'Cuenta 2.1.1.02', 'tipo' => 'C', 'nivel' => 4, 'user' => 'u', 'dependencia' => '16']);

        // 2.1.10 no es prefijo de 2.1.1.02; la legacy comparaba igual (prefijo de texto).
        self::assertSame(['2.1', '2.1.1', '2.1.1.02'], array_column($this->query()->seleccionadas(CatalogoPresupuestal::Gastos, '16'), 'codigo'));
        self::assertSame([], $this->query()->seleccionadas(CatalogoPresupuestal::Gastos, '21'));
    }

    public function test_cpc_son_los_grupos_de_servicios_de_la_ultima_version(): void
    {
        $pagina = $this->query()->cpc('', 1, 1);

        self::assertSame([['codigo' => '83111', 'nombre' => 'Servicios de consultoria']], $pagina['filas']);
        self::assertSame(2, $pagina['total']);
        self::assertSame(2, $pagina['paginas']);
        self::assertSame(['83112'], array_column($this->query()->cpc('audit', 1, 25)['filas'], 'codigo'));
    }
}
