<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RubroIngreso;

use Modules\Tesoreria\RubroIngreso\BusquedaRubroIngreso;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\Modificaciones\ModificacionDatabase;

/**
 * Los rubros de ingresos que escogen las pantallas de tesorería: los del
 * presupuesto de la vigencia, como en la modificación presupuestal.
 */
final class BusquedaRubroIngresoTest extends TestCase
{
    use ModificacionDatabase;

    private function rubros(): BusquedaRubroIngreso
    {
        $this->modificacionDatabase();
        foreach (['ccpetinicialing', 'cuentasingresosccpet'] as $tabla) {
            $this->db->table($tabla)->delete();
        }
        $this->db->table('cuentasingresosccpet')->insert([
            ['codigo' => '1.1.01', 'nombre' => 'Predial', 'tipo' => 'C'],
            ['codigo' => '1.1.02', 'nombre' => 'Estampillas', 'tipo' => 'C'],
            ['codigo' => '1.1.03', 'nombre' => 'Sin presupuesto', 'tipo' => 'C'],
        ]);
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '17', 'nombre' => 'Hacienda']);
        $base = ['cuenta' => '1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 100];
        $this->db->table('ccpetinicialing')->insert([
            $base,
            [...$base, 'seccion_presupuestal' => '17', 'valor' => 40],
            [...$base, 'cuenta' => '1.1.02', 'fuente' => '1.3.1'],
            [...$base, 'cuenta' => '1.1.03', 'vigencia' => '2025'],
        ]);

        return new BusquedaRubroIngreso($this->db, '2026');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private static function llaves(BusquedaRubroIngreso $rubros, array $input): array
    {
        return array_map(static fn (array $fila): string => implode('|', [$fila['cuenta'], $fila['fuente'], $fila['dependencia'], $fila['saldo']]), $rubros->buscar($input)['data']);
    }

    public function test_lista_los_rubros_con_presupuesto_en_la_vigencia_con_su_saldo(): void
    {
        $rubros = $this->rubros();

        $this->assertEqualsCanonicalizing(['1.1.01|1.2.1|16|100', '1.1.01|1.2.1|17|40', '1.1.02|1.3.1|16|100'], self::llaves($rubros, []));
        $this->assertSame(3, $rubros->buscar([])['total']);
    }

    public function test_busca_por_texto_y_filtro(): void
    {
        $rubros = $this->rubros();

        $this->assertSame(['1.1.02|1.3.1|16|100'], self::llaves($rubros, ['texto' => 'stampi']));
        $this->assertSame(['1.1.02|1.3.1|16|100'], self::llaves($rubros, ['texto' => '1.3.1']));
        $this->assertSame(['1.1.01|1.2.1|17|40'], self::llaves($rubros, ['dependencia' => '17']));
    }

    public function test_busca_por_el_rubro_completo_o_una_parte(): void
    {
        $rubros = $this->rubros();

        $this->assertSame(['1.1.01|1.2.1|17|40'], self::llaves($rubros, ['texto' => '1.1.01-1.2.1-17-1-CSF']));
        $this->assertSame(['1.1.02|1.3.1|16|100'], self::llaves($rubros, ['texto' => '02-1.3.1']));
        $this->assertSame(['1.1.01|1.2.1|17|40'], self::llaves($rubros, ['texto' => " 1.1.01-1.2.1-\n17-1-csf "]));
        $this->assertSame([], self::llaves($rubros, ['texto' => '1.1.01-1.2.1-17-1-SSF']));
        $this->assertSame([], self::llaves($rubros, ['texto' => '1.1.03-1.2.1']));
    }

    public function test_busca_como_se_muestra_aunque_la_entidad_apague_partes(): void
    {
        $rubros = $this->rubros();
        $this->db->table('ccpet_parametros_rubro')->insert(['tipo' => 'ingreso', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0]);

        $this->assertSame(['1.1.02|1.3.1|16|100'], self::llaves($rubros, ['texto' => '1.1.02-1.3.1-CSF']));
        $this->assertSame(['1.1.02|1.3.1|16|100'], self::llaves($rubros, ['texto' => '1.1.02-1.3.1-16-1-CSF']));
    }

    public function test_las_opciones_de_los_filtros_solo_van_si_se_piden(): void
    {
        $rubros = $this->rubros();

        $this->assertNull($rubros->buscar(['texto' => ['no', 'valido']])['filtros']);
        $this->assertSame(['16', '17'], array_column($rubros->buscar(['con_filtros' => '1'])['filtros']['dependencias'], 'codigo'));
    }
}
