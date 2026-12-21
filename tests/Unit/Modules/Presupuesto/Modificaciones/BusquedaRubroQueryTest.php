<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use PHPUnit\Framework\TestCase;

/**
 * El buscador de rubros de la modificación, con los filtros de la solicitud
 * de CDP: dependencia, vigencia del gasto, medio de pago y, en inversión,
 * sector, programa y producto.
 */
final class BusquedaRubroQueryTest extends TestCase
{
    use ModificacionDatabase;

    private function query(): BusquedaRubroQuery
    {
        return new BusquedaRubroQuery($this->secciones()[0], $this->catalogo(), '2026');
    }

    /**
     * Cada rubro como cuenta|dependencia|vigencia del gasto|medio de pago.
     *
     * @return list<string>
     */
    private function rubros(string $clase, FiltrosRubro $filtros, string $texto = ''): array
    {
        $resultado = $this->query()->buscar($clase, $texto, '1', '', 1, 25, $filtros);

        return array_map(self::llave(...), $resultado['filas']);
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    private static function llave(array $fila): string
    {
        return implode('|', [$fila['cuenta'], $fila['dependencia'], $fila['vigencia_gasto'], $fila['medio_pago']]);
    }

    private function gastos(): void
    {
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '17', 'nombre' => 'Hacienda']);
        $this->db->table('ccpet_vigenciadelgasto')->insert(['codigo' => '2', 'nombre' => 'Reservas']);
        $base = ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100];
        $this->db->table('ccpetinicialgastosfun')->insert([
            $base,
            [...$base, 'seccion_presupuestal' => '17'],
            [...$base, 'medio_pago' => 'SSF'],
            [...$base, 'cuenta' => '2.1.2.02', 'vigencia_gasto' => '2'],
        ]);
    }

    public function test_sin_filtros_trae_todos_los_rubros_de_gasto(): void
    {
        $this->modificacionDatabase();
        $this->gastos();

        $this->assertCount(4, $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro()));
    }

    public function test_gastos_se_filtran_por_dependencia_vigencia_y_medio_de_pago(): void
    {
        $this->modificacionDatabase();
        $this->gastos();

        $this->assertSame(['2.1.1.01|17|1|CSF'], $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro(dependencia: '17')));
        $this->assertSame(['2.1.1.01|16|1|SSF'], $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro(medioPago: 'SSF')));
        $this->assertSame(['2.1.2.02|16|2|CSF'], $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro(vigenciaGasto: '2')));
        $this->assertSame(['2.1.1.01|16|1|CSF'], $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro('16', '1', 'CSF')));
        $this->assertSame([], $this->rubros(BusquedaRubroQuery::GASTO, new FiltrosRubro('17', '2', 'CSF')));
    }

    public function test_los_filtros_se_suman_al_rubro_escrito_completo(): void
    {
        $this->modificacionDatabase();
        $this->gastos();

        $porCodigo = fn (FiltrosRubro $filtros): array => array_map(self::llave(...), $this->query()->buscar(BusquedaRubroQuery::GASTO, '', '1', '2.1.1.01-1.2.1-16-1-SSF', 1, 25, $filtros)['filas']);

        $this->assertSame(['2.1.1.01|16|1|SSF'], $porCodigo(new FiltrosRubro(medioPago: 'SSF')));
        $this->assertSame([], $porCodigo(new FiltrosRubro(medioPago: 'CSF')));
    }

    public function test_un_rubro_escrito_se_encuentra_como_se_muestra_o_sin_formato(): void
    {
        $this->modificacionDatabase();
        $this->gastos();
        $this->db->table('cuentasccpet')->insert(['codigo' => '2.1.1.01.01.001.01', 'codigo_auxiliar' => '01', 'nombre' => 'Sueldo', 'nombre_auxiliar' => 'Planta', 'dependencia' => '', 'tipo' => 'C']);
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.1.01.01.001.01-01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100]);
        $porCodigo = fn (string $codigo, string $clase = BusquedaRubroQuery::GASTO): array => array_column($this->query()->buscar($clase, '', '1', $codigo, 1, 25)['filas'], 'rubro');

        $this->assertSame(['2.1.1.01.01.001.01-01-1.2.1-16-1-CSF'], $porCodigo('2.1.1.01.01.001.01-01-1.2.1-16-1-CSF'), 'La cuenta con auxiliar lleva un guion propio.');
        $this->assertSame(['2.1.1.01-1.2.1-16-1-SSF'], $porCodigo('2.1.1.01-1.2.1-16-1-ssf'));
        $this->assertSame([], $porCodigo('2.1.1.01-1.2.1-16'), 'Un código incompleto no es un rubro.');

        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 100, 'valorssf' => 0, 'indicador_producto' => '4003017000', 'metas' => '', 'vigencia_gasto' => '1']);
        $esperado = ['40.03.1400.017.000-2026000001-1.2.1-16-1-CSF'];
        $this->assertSame($esperado, $porCodigo('40.03.1400.017.000-2026000001-1.2.1-16-1-CSF', BusquedaRubroQuery::INVERSION));
        $this->assertSame($esperado, $porCodigo('4003017000-2026000001-1.2.1-16-1-CSF', BusquedaRubroQuery::INVERSION));
    }

    public function test_ingresos_se_filtran_por_dependencia(): void
    {
        $this->modificacionDatabase();
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '17', 'nombre' => 'Hacienda']);
        $base = ['cuenta' => '1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 100];
        $this->db->table('ccpetinicialing')->insert([$base, [...$base, 'seccion_presupuestal' => '17']]);

        $this->assertCount(2, $this->rubros(BusquedaRubroQuery::INGRESO, new FiltrosRubro()));
        $this->assertSame(['1.1.01|17|1|CSF'], $this->rubros(BusquedaRubroQuery::INGRESO, new FiltrosRubro(dependencia: '17')));
    }

    public function test_inversion_se_filtra_por_sector_programa_y_producto_del_indicador(): void
    {
        $this->modificacionDatabase();
        $base = ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 100, 'valorssf' => 0, 'metas' => '', 'vigencia_gasto' => '1'];
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            [...$base, 'indicador_producto' => '4003017000'],
            [...$base, 'indicador_producto' => '4003018000'],
            [...$base, 'indicador_producto' => '4501001000'],
        ]);
        $indicadores = fn (FiltrosRubro $filtros): array => array_column(
            $this->query()->buscar(BusquedaRubroQuery::INVERSION, '', '3', '', 1, 25, $filtros)['filas'],
            'indicador',
        );

        $this->assertCount(3, $indicadores(new FiltrosRubro()));
        $this->assertEqualsCanonicalizing(['4003017000', '4003018000'], $indicadores(new FiltrosRubro(sector: '40')));
        $this->assertEqualsCanonicalizing(['4003017000', '4003018000'], $indicadores(new FiltrosRubro(programa: '4003')));
        $this->assertSame(['4003017000'], $indicadores(new FiltrosRubro(producto: '4003017')));
        $this->assertSame([], $indicadores(new FiltrosRubro(sector: '45', programa: '4003')));
        $this->assertSame([], $indicadores(new FiltrosRubro(medioPago: 'SSF')));
    }

    public function test_las_opciones_de_los_filtros_salen_de_la_base_de_la_seccion(): void
    {
        $this->modificacionDatabase();
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '17', 'nombre' => 'Hacienda', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '18', 'nombre' => 'Inactiva', 'estado' => 'N'],
        ]);

        $opciones = $this->query()->opcionesFiltro(BusquedaRubroQuery::GASTO);

        $this->assertSame([['codigo' => '16', 'nombre' => 'Despacho'], ['codigo' => '17', 'nombre' => 'Hacienda']], $opciones['dependencias']);
        $this->assertSame([['codigo' => '1', 'nombre' => 'Vigencia actual']], $opciones['vigencias']);
        $this->assertSame([], $opciones['sectores'], 'Gastos no lleva los filtros del banco de proyectos.');
    }

    public function test_los_filtros_se_leen_del_formulario_y_se_limpian(): void
    {
        $filtros = FiltrosRubro::fromInput([
            'dependencia' => ' 16 ', 'vigencia_gasto' => '1', 'medio_pago' => 'ssf', 'sector' => '40', 'programa' => '4003', 'producto' => '4003017',
        ]);

        $this->assertEquals(new FiltrosRubro('16', '1', 'SSF', '40', '4003', '4003017'), $filtros);
        $this->assertSame('', FiltrosRubro::fromInput(['medio_pago' => 'XYZ'])->medioPago);
        $this->assertEquals(new FiltrosRubro(), FiltrosRubro::fromInput([]));
    }
}
