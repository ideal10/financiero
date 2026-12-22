<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use PHPUnit\Framework\TestCase;

final class CdpBasicoCatalogTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_lists_the_expense_types_sections_and_latest_validities(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpettipo_gasto', ['id' => 1, 'nombre' => 'Funcionamiento', 'inicio_cuenta' => '2.1', 'estado' => 'S']);
        $this->seed('ccpettipo_gasto', ['id' => 2, 'nombre' => 'Inactivo', 'inicio_cuenta' => '2.9', 'estado' => 'N']);
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '7', 'id_unidad_ejecutora' => '7', 'nombre' => 'CONCEJO', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2026]);
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '7', 'id_unidad_ejecutora' => '7', 'nombre' => 'CONCEJO', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2025]);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 1, 'codigo' => '1', 'nombre' => 'Vieja', 'version' => '1']);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 8, 'codigo' => '1', 'nombre' => 'Vigencia Actual', 'version' => '2']);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame([['id' => '1', 'name' => 'Funcionamiento', 'accountPrefix' => '2.1']], $catalog->expenseTypes());
        $this->assertSame([['code' => '07', 'name' => 'CONCEJO']], $catalog->budgetSections());
        $this->assertSame([['id' => '8', 'code' => '1', 'name' => 'Vigencia Actual']], $catalog->expenseValidities());
    }

    public function test_accounts_join_the_auxiliary_code_and_read_the_latest_version(): void
    {
        $this->cdpDatabase();
        $this->seedAccount('2.1.1.01', 'Planta', 'A', version: 7);
        $this->seedAccount('2.1.1.01.01', 'Sueldo', 'C', version: 7, auxiliary: ['01', 'Básico']);
        $this->seedAccount('2.1.1.01.02', 'Viejo', 'C', version: 6);
        $this->seedAccount('2.3.2.02', 'Inversión', 'C', version: 7);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame([
            ['code' => '2.1.1.01', 'name' => 'Planta', 'type' => 'A'],
            ['code' => '2.1.1.01.01-01', 'name' => 'Sueldo-Básico', 'type' => 'C'],
        ], $catalog->accounts('2.1'));
        $this->assertSame(['2.1.1.01.01-01'], array_column($catalog->accounts('2.1', 'sueldo'), 'code'));
        $this->assertSame(['code' => '2.1.1.01.01-01', 'name' => 'Sueldo-Básico', 'type' => 'C'], $catalog->findAccount('2.1.1.01.01-01'));
        $this->assertNull($catalog->findAccount('2.1.1.01.02'));
    }

    public function test_the_sources_of_a_line_add_those_of_its_additions_and_credits_with_duplicates(): void
    {
        $this->cdpDatabase();
        $this->seedSource('1.2.1', 'Libre destinación');
        $this->seedSource('1.2.4', 'SGP');
        $this->seedSource('1.3.1', 'Recursos del crédito');
        $this->seed('ccpetinicialgastosfun', ['cuenta' => '2.1.1', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 10, 'finalizar' => 'S']);
        $this->seed('ccpetinicialgastosfun', ['cuenta' => '2.1.1', 'fuente' => '1.2.4', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 0, 'finalizar' => 'S']);
        $this->seedModification('ccpet_adiciones', ['cuenta' => '2.1.1.05', 'fuente' => '1.2.1', 'valor' => 5]);
        $this->seedModification('ccpet_traslados', ['cuenta' => '2.1.1', 'fuente' => '1.3.1', 'valor' => 5, 'tipo' => 'C']);
        $this->seedModification('ccpet_traslados', ['cuenta' => '2.1.1', 'fuente' => '1.2.4', 'valor' => 5, 'tipo' => 'R']);

        $this->assertSame(
            [['code' => '1.2.1', 'name' => 'Libre destinación'], ['code' => '1.2.1', 'name' => 'Libre destinación'], ['code' => '1.3.1', 'name' => 'Recursos del crédito']],
            (new CdpBasicoCatalog($this->db))->sources('2.1.1', '1'),
        );
    }

    public function test_the_sources_of_an_investment_line_come_from_its_project(): void
    {
        $this->cdpDatabase();
        $this->seedSource('1.2.4', 'SGP');
        $this->seed('ccpproyectospresupuesto', ['id' => 7, 'idunidadej' => '16', 'codigo' => '2026001', 'vigencia' => 2026, 'nombre' => 'Vías', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpproyectospresupuesto_presupuesto', [
            'codproyecto' => 7, 'id_fuente' => '1.2.4', 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '',
            'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '',
            'valorcsf' => 0, 'valorssf' => 10, 'estado' => 'S', 'indicador_producto' => '190101', 'metas' => '', 'politicas_publicas' => '',
            'vigencia_gasto' => '1', 'detalle_sectorial' => '',
        ]);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame([['code' => '1.2.4', 'name' => 'SGP']], $catalog->sources('', '3', '2026001', '190101'));
        $this->assertSame([], $catalog->sources('', '3', '2026001', '190102'));
    }

    public function test_a_project_is_found_in_any_year_but_listed_only_in_its_own(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpproyectospresupuesto', ['id' => 7, 'idunidadej' => '16', 'codigo' => '2025001', 'vigencia' => 2025, 'nombre' => 'Vías', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpproyectospresupuesto_productos', ['codproyecto' => 7, 'sector' => '', 'programa' => '', 'subprograma' => '', 'producto' => '', 'indicador' => '240101', 'estado' => 'S', 'valortotal' => 0]);
        $this->seed('ccpproyectospresupuesto_productos', ['codproyecto' => 7, 'sector' => '', 'programa' => '', 'subprograma' => '', 'producto' => '', 'indicador' => '240101', 'estado' => 'S', 'valortotal' => 0]);
        $this->seed('ccpetproductos', ['cod_producto' => '', 'producto' => '', 'descripcion' => '', 'medio_a_traves' => '', 'codigo_indicador' => '240101', 'indicador_producto' => 'Vía mejorada', 'unidad_medida' => '', 'indicador_principal' => '', 'version' => 1, 'concuipom1' => '', 'concuipom2' => '']);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame('Vías', $catalog->projectName('2025001'));
        $this->assertSame([], $catalog->projects('2026'));
        $this->assertSame([['code' => '2025001', 'name' => 'Vías']], $catalog->projects('2025', 'vía'));
        $this->assertSame([['code' => '240101', 'name' => 'Vía mejorada']], $catalog->programs('2025001'));
        $this->assertSame('Vía mejorada', $catalog->programName('240101'));
    }

    public function test_divipolas_and_chips_read_their_latest_version(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpet_divipolas', ['codigo' => '50223', 'nombre' => 'Cubarral', 'version' => '1']);
        $this->seed('ccpet_divipolas', ['codigo' => '50223', 'nombre' => 'Cubarral (Meta)', 'version' => '2']);
        $this->seed('ccpet_chip', ['codigo' => '210150223', 'nombre' => 'Cubarral', 'version' => '3', 'nit' => '', 'departamento' => '', 'municipio' => '', 'direccion' => '', 'codigopostal' => '', 'telefono' => '', 'fax' => '', 'email' => '', 'pweb' => '']);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame([['code' => '50223', 'name' => 'Cubarral (Meta)']], $catalog->divipolas());
        $this->assertSame('Cubarral (Meta)', $catalog->divipolaName('50223'));
        $this->assertSame([['code' => '210150223', 'name' => 'Cubarral']], $catalog->chips('2101'));
        $this->assertNull($catalog->chipName('1'));
    }

    public function test_a_five_digit_service_with_seven_digit_codes_under_it_is_not_selectable(): void
    {
        $this->cdpDatabase();
        $this->seedCpc('ccpetservicios', '54111', '5411', 'Edificios', 1);
        $this->seedCpc('ccpetservicios', '54112', '5411', 'Vías', 1);
        $this->seedCpc('ccpetservicios', '5411201', '5411', 'Vías urbanas', 1);
        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame(['54112'], $catalog->cpcWithDeeperLevel(CdpBasicoCatalog::SERVICES, ['54111', '54112', '5411201']));
        $this->assertTrue($catalog->isSelectableCpcCode(CdpBasicoCatalog::SERVICES, '54111'));
        $this->assertFalse($catalog->isSelectableCpcCode(CdpBasicoCatalog::SERVICES, '54112'));
        $this->assertTrue($catalog->isSelectableCpcCode(CdpBasicoCatalog::SERVICES, '5411201'));
        $this->assertEqualsCanonicalizing(['54111', '5411201'], array_column($catalog->searchCpc(CdpBasicoCatalog::SERVICES, '5', ''), 'code'));
    }

    public function test_cpc_codes_up_to_four_are_goods_and_the_tree_ignores_versions(): void
    {
        $this->cdpDatabase();
        $this->seedCpc('ccpetbienestransportables', '4', '', 'Productos metálicos', 1);
        $this->seedCpc('ccpetbienestransportables', '41', '4', 'Metales básicos', 1);
        $this->seedCpc('ccpetbienestransportables', '41111', '411', 'Hierro', 2);
        $this->seedCpc('ccpetbienestransportables', '4111101', '41111', 'Hierro en lingotes', 2);
        $this->seedCpc('ccpetservicios', '54', '5', 'Construcción', 1);
        $this->seedCpc('ccpetservicios', '54111', '5411', 'Edificios', 1);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame([['code' => '41', 'name' => 'Metales básicos']], $catalog->cpcChildren(CdpBasicoCatalog::GOODS, '4'));
        $this->assertSame('Hierro en lingotes', $catalog->cpcName('4111101'));
        $this->assertSame('Edificios', $catalog->cpcName('54111'));
        $this->assertNull($catalog->cpcName('41'));
        $this->assertSame(['4111101'], array_column($catalog->searchCpc(CdpBasicoCatalog::GOODS, '4', 'hierro'), 'code'));
        $this->assertSame(['54111'], array_column($catalog->searchCpc(CdpBasicoCatalog::SERVICES, '5', ''), 'code'));
        $this->assertTrue(CdpBasicoCatalog::isSelectableCpc(CdpBasicoCatalog::GOODS, '4111101'));
        $this->assertFalse(CdpBasicoCatalog::isSelectableCpc(CdpBasicoCatalog::GOODS, '41111'));
        $this->assertTrue(CdpBasicoCatalog::isSelectableCpc(CdpBasicoCatalog::SERVICES, '54111'));
        $this->assertTrue($catalog->isSelectableCpcCode(CdpBasicoCatalog::SERVICES, '54111'));
    }

    public function test_the_next_number_follows_the_years_latest_cdp(): void
    {
        $this->cdpDatabase();
        $catalog = new CdpBasicoCatalog($this->db);
        $this->assertSame(1, $catalog->nextNumber('2026'));

        $this->seedCdpHeader(['consvigencia' => 41, 'fecha' => '2026-01-10']);
        $this->seedCdpHeader(['consvigencia' => 90, 'tipo_mov' => '401', 'fecha' => '2026-01-10']);
        $this->seedCdpHeader(['consvigencia' => 77, 'vigencia' => 2025, 'fecha' => '2025-01-10']);

        $this->assertSame(42, $catalog->nextNumber('2026'));
    }

    public function test_an_account_without_classifiers_takes_no_cpc(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => '2.1.2.02.01.004', 'clasificadores' => '2']);

        $catalog = new CdpBasicoCatalog($this->db);

        $this->assertSame('2', $catalog->cpcClassifier('2.1.2.02.01.004'));
        $this->assertSame('', $catalog->cpcClassifier('2.1.1.01'));
    }

    /**
     * @param  array{0: string, 1: string}|null  $auxiliary
     */
    private function seedAccount(string $code, string $name, string $type, int $version, ?array $auxiliary = null): void
    {
        $this->seed('cuentasccpet', [
            'codigo' => $code, 'nombre' => $name, 'padre' => '', 'nivel' => 0, 'version' => $version, 'tipo' => $type, 'municipio' => 1,
            'departamento' => 0, 'codigo_auxiliar' => $auxiliary[0] ?? null, 'nombre_auxiliar' => $auxiliary[1] ?? null,
            'dependencia' => '', 'utilizadas' => '', 'cpc' => 0,
        ]);
    }

    private function seedSource(string $code, string $name): void
    {
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => $code, 'nombre' => $name, 'version' => '1', 'concuipocpc' => '']);
    }

    private function seedCpc(string $table, string $code, string $parent, string $title, int $version): void
    {
        $row = ['grupo' => $code, 'padre' => $parent, 'titulo' => $title, 'ciiu' => '', 'cpc' => '', 'version' => $version, 'concuipocpc' => ''];
        if ($table === 'ccpetbienestransportables') {
            $row += ['ud' => '', 'sistema_armonizado' => ''];
        }
        $this->seed($table, $row);
    }
}
