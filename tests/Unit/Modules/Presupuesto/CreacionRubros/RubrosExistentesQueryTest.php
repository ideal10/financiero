<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\CreacionRubros;

use Modules\Presupuesto\CreacionRubros\NuevoRubro;
use Modules\Presupuesto\CreacionRubros\TipoRubro;
use PHPUnit\Framework\TestCase;

/**
 * Los rubros que ya existen en la vigencia, como los listaba
 * CrearRubrosModel.
 */
final class RubrosExistentesQueryTest extends TestCase
{
    use CreacionRubrosDatabase;

    /**
     * @return list<string>
     */
    private function rubros(TipoRubro $tipo): array
    {
        return array_column($this->existentes()->listar($tipo, '2026'), 'rubro');
    }

    public function test_funcionamiento_junta_el_inicial_y_las_modificaciones_de_la_vigencia(): void
    {
        $this->creacionDatabase();
        $this->rubroInicial('ccpetinicialgastosfun');
        $this->rubroInicial('ccpetinicialgastosfun', ['vigencia' => '2025', 'fuente' => '1.3.2']);
        $this->db->table('ccpet_adiciones')->insert(['vigencia' => '2026', 'cuenta' => '2.1.1.01-01', 'fuente' => '1.3.2', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'SSF']);
        $this->db->table('ccpet_traslados')->insert(['vigencia' => '2026', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF']);

        $rubros = $this->existentes()->listar(TipoRubro::Funcionamiento, '2026');

        $this->assertSame(['2.1.1.01-1.2.1-16-1-CSF', '2.1.1.01-01-1.3.2-16-1-SSF'], array_column($rubros, 'rubro'));
        $this->assertSame('Sueldo basico-Planta', $rubros[1]['nombre']);
        $this->assertSame(['SGP educacion', 'Despacho', 'Vigencia actual'], [$rubros[1]['nombre_fuente'], $rubros[1]['nombre_dependencia'], $rubros[1]['nombre_vigencia']]);
    }

    public function test_funcionamiento_sin_cuentas_que_no_son_de_tipo_c(): void
    {
        $this->creacionDatabase();
        $this->rubroInicial('ccpetinicialgastosfun', ['cuenta' => '2.1.1']);

        $this->assertSame([], $this->rubros(TipoRubro::Funcionamiento));
    }

    public function test_ingresos_solo_el_inicial_y_sin_cuentas_con_auxiliar(): void
    {
        $this->creacionDatabase();
        $this->db->table('cuentasingresosccpet')->insert(['codigo' => '1.1.01', 'codigo_auxiliar' => '02', 'nombre' => 'Predial', 'nombre_auxiliar' => 'Rural', 'dependencia' => '', 'tipo' => 'C', 'version' => 1]);
        $this->rubroInicial('ccpetinicialing', ['cuenta' => '1.1.01']);
        $this->rubroInicial('ccpetinicialing', ['cuenta' => '1.1.01-02']);
        $this->db->table('ccpet_adiciones')->insert(['vigencia' => '2026', 'cuenta' => '1.1.02', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF']);

        $this->assertSame(['1.1.01-1.2.1-16-1-CSF'], $this->rubros(TipoRubro::Ingreso));
    }

    public function test_inversion_lista_los_proyectos_activos_de_la_vigencia(): void
    {
        $this->creacionDatabase();
        $this->proyectoPresupuesto();
        $this->proyectoPresupuesto('2026000003', ['indicador_producto' => '220100100'], vigencia: 2025);
        $this->proyectoPresupuesto('2026000003', ['indicador_producto' => '220100100'], estado: 'N');

        $rubros = $this->existentes()->listar(TipoRubro::Inversion, '2026');

        $this->assertSame(['40.03.017.00-2026000001-1.2.1-16-1-CSF'], array_column($rubros, 'rubro'));
        $this->assertSame(['2026000001', '400301700', 'Acueductos construidos'], [$rubros[0]['bpin'], $rubros[0]['indicador'], $rubros[0]['nombre_indicador']]);
    }

    public function test_existe_revisa_tambien_el_inicial_de_ingresos_con_auxiliar(): void
    {
        $this->creacionDatabase();
        $this->rubroInicial('ccpetinicialing', ['cuenta' => '1.1.01-02']);
        $rubro = new NuevoRubro('1.1.01-02', '', '', '', '1.2.1', '16', '1', 'CSF');

        $this->assertTrue($this->existentes()->existe(TipoRubro::Ingreso, $rubro, '2026', false));
        $this->assertFalse($this->existentes()->existe(TipoRubro::Ingreso, $rubro, '2027', false));
        $this->assertFalse($this->existentes()->existe(TipoRubro::Funcionamiento, $rubro, '2026', false));
    }

    public function test_existe_en_inversion_cuenta_la_meta_si_la_entidad_la_maneja(): void
    {
        $this->creacionDatabase(usaMeta: true);
        $this->proyectoPresupuesto(linea: ['metas' => 'M1']);

        $this->assertTrue($this->existentes()->existe(TipoRubro::Inversion, new NuevoRubro('', '2026000001', '400301700', 'M1', '1.2.1', '16', '1', 'CSF'), '2026', true));
        $this->assertFalse($this->existentes()->existe(TipoRubro::Inversion, new NuevoRubro('', '2026000001', '400301700', 'M9', '1.2.1', '16', '1', 'CSF'), '2026', true));
    }

    public function test_existe_en_inversion_ignora_la_meta_si_la_entidad_no_la_maneja(): void
    {
        $this->creacionDatabase();
        $this->proyectoPresupuesto(linea: ['metas' => 'M1']);

        $this->assertTrue($this->existentes()->existe(TipoRubro::Inversion, new NuevoRubro('', '2026000001', '400301700', '', '1.2.1', '16', '1', 'CSF'), '2026', false));
    }
}
