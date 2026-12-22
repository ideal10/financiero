<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\BusquedaRubroCdp;
use Modules\Presupuesto\Cdp\SaldoRubroFilters;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\Modificaciones\ModificacionDatabase;

/**
 * El buscador de rubros del CDP: el de las modificaciones, con cada fila
 * como línea del CDP y el saldo disponible para CDP.
 */
final class BusquedaRubroCdpTest extends TestCase
{
    use ModificacionDatabase;

    /** @var list<SaldoRubroFilters> */
    private array $consultados = [];

    private function busqueda(): BusquedaRubroCdp
    {
        return new BusquedaRubroCdp($this->db, $this->catalogo(), '2026', function (SaldoRubroFilters $filtros): float {
            $this->consultados[] = $filtros;

            return 750.5;
        });
    }

    public function test_un_rubro_de_funcionamiento_llena_la_linea_y_trae_el_saldo_para_cdp(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100]);

        $resultado = $this->busqueda()->buscar('1', '', '', 1, 25, new FiltrosRubro());

        $this->assertSame(1, $resultado['total']);
        $fila = $resultado['filas'][0];
        $this->assertSame(['1', '16', '1', 'CSF', '2.1.1.01', '1.2.1', '', ''], [$fila['expense_type'], $fila['budget_section'], $fila['expense_validity'], $fila['payment_method'], $fila['account'], $fila['source'], $fila['project'], $fila['program']]);
        $this->assertSame('Sueldo basico', $fila['nombre_cuenta']);
        $this->assertSame('Ingresos corrientes', $fila['nombre_fuente']);
        $this->assertSame(750.5, $fila['saldo']);
        $this->assertSame(['2.1.1.01', '1.2.1', '2026', '1', '16', 'CSF', '1'], [$this->consultados[0]->account, $this->consultados[0]->source, $this->consultados[0]->fiscalYear, $this->consultados[0]->expenseType, $this->consultados[0]->budgetSection, $this->consultados[0]->paymentMethod, $this->consultados[0]->expenseValidity]);
    }

    public function test_un_rubro_de_inversion_trae_proyecto_e_indicador_sin_cuenta(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 100, 'valorssf' => 0, 'metas' => '', 'vigencia_gasto' => '1', 'indicador_producto' => '4003017000']);

        $fila = $this->busqueda()->buscar(SaldoRubroFilters::INVESTMENT, '', '', 1, 25, new FiltrosRubro())['filas'][0];

        $this->assertSame(['3', '', '2026000001', '4003017000'], [$fila['expense_type'], $fila['account'], $fila['project'], $fila['program']]);
        $this->assertSame('Acueducto rural', $fila['nombre_proyecto']);
        $this->assertSame('Acueductos construidos', $fila['nombre_indicador']);
        $this->assertSame(['2026000001', '4003017000'], [$this->consultados[0]->project, $this->consultados[0]->program]);
    }

    public function test_las_filas_que_solo_difieren_en_la_meta_son_un_solo_rubro(): void
    {
        $this->modificacionDatabase();
        $base = ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 100, 'valorssf' => 0, 'vigencia_gasto' => '1', 'indicador_producto' => '4003017000'];
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([[...$base, 'metas' => '1'], [...$base, 'metas' => '2']]);

        $this->assertCount(1, $this->busqueda()->buscar(SaldoRubroFilters::INVESTMENT, '', '', 1, 25, new FiltrosRubro())['filas']);
    }

    public function test_se_filtra_y_busca_como_en_las_modificaciones(): void
    {
        $this->modificacionDatabase();
        $base = ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100];
        $this->db->table('ccpetinicialgastosfun')->insert([$base, [...$base, 'medio_pago' => 'SSF'], [...$base, 'cuenta' => '2.1.2.02']]);
        $cuentas = fn (array $filas): array => array_map(fn (array $fila): string => $fila['account'].'|'.$fila['payment_method'], $filas);

        $this->assertSame(['2.1.1.01|SSF'], $cuentas($this->busqueda()->buscar('1', '', '', 1, 25, new FiltrosRubro(medioPago: 'SSF'))['filas']));
        $this->assertSame(['2.1.2.02|CSF'], $cuentas($this->busqueda()->buscar('1', '2.1.2', '', 1, 25, new FiltrosRubro())['filas']));
        $this->assertSame(['2.1.1.01|SSF'], $cuentas($this->busqueda()->buscar('1', '', '2.1.1.01-1.2.1-16-1-SSF', 1, 25, new FiltrosRubro())['filas']));
        $this->assertSame([], $this->busqueda()->buscar('2', '', '', 1, 25, new FiltrosRubro())['filas']);
    }

    public function test_las_opciones_de_los_filtros_de_funcionamiento_no_traen_las_de_inversion(): void
    {
        $this->modificacionDatabase();

        $opciones = $this->busqueda()->opcionesFiltro('1');

        $this->assertSame([['codigo' => '16', 'nombre' => 'Despacho']], $opciones['dependencias']);
        $this->assertSame([['codigo' => '1', 'nombre' => 'Vigencia actual']], $opciones['vigencias']);
        $this->assertSame([], $opciones['sectores']);
    }
}
