<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpCatalogTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_the_procurement_plan_lists_not_applicable_first_then_the_year_active_entries(): void
    {
        $this->seed('plan_modalidad_seleccion', ['codigo' => 1, 'nombre' => 'Mínima cuantía']);
        $this->seed('plan_fuentes_paa', ['codigo' => 2, 'nombre' => 'Propios']);
        $this->seedPlanEntry(['id' => 7, 'codplan' => '15', 'descripcion' => 'Papelería', 'contacto_respon' => 'ANA']);
        $this->seedPlanEntry(['id' => 8, 'vigencia' => '2025', 'contacto_respon' => 'LUIS']);
        $this->seedPlanEntry(['id' => 9, 'estado' => 'N']);

        $plan = $this->catalog()->procurementPlan('2026');

        $this->assertSame([[0, 'NO APLICA'], [7, 'Papelería']], array_map(fn (array $entry): array => [$entry['id'], $entry['description']], $plan));
        $this->assertSame(['Mínima cuantía', 'Propios', 'ANA'], [$plan[1]['method'], $plan[1]['source'], $plan[1]['inCharge']]);
        $this->assertSame(['ANA', 'LUIS', 'X'], $this->catalog()->procurementPeopleInCharge());
        $this->assertSame(['id' => 7, 'code' => '15', 'description' => 'Papelería', 'method' => 'Mínima cuantía'], $this->catalog()->procurementEntry(7));
    }

    public function test_an_operating_line_lists_the_budgeted_accounts_under_its_expense_type_with_their_auxiliary_code(): void
    {
        $this->seed('cuentasccpet', ['codigo' => '2.1.2.02.01.004', 'nombre' => 'Aseo', 'padre' => '', 'nivel' => 9, 'version' => 1, 'tipo' => 'C', 'municipio' => 1, 'departamento' => 1, 'codigo_auxiliar' => '01', 'nombre_auxiliar' => 'Sede']);
        $this->seed('cuentasccpet', ['codigo' => '2.1.2.02.01.005', 'nombre' => 'Sin presupuesto', 'padre' => '', 'nivel' => 9, 'version' => 1, 'tipo' => 'C', 'municipio' => 1, 'departamento' => 1]);
        $this->seedModification('ccpet_traslados', ['cuenta' => '2.1.2.02.01.004-01']);

        $this->assertSame([
            ['code' => self::OPERATING_ACCOUNT, 'name' => 'Papelería'],
            ['code' => '2.1.2.02.01.004-01', 'name' => 'Aseo-Sede'],
        ], $this->catalog()->accounts('1', '2.1.2'));
        $this->assertSame([['code' => self::INVESTMENT_ACCOUNT, 'name' => 'Servicios para la comunidad']], $this->catalog()->accounts('2', ''));
    }

    public function test_the_cpc_list_keeps_the_codes_starting_with_the_account_last_digit_unless_it_is_zero(): void
    {
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::INVESTMENT_ACCOUNT, 'clasificadores' => '3']);
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => '2.3.2.02.02.010', 'clasificadores' => '3']);
        foreach (['85210', '9633001', '962'] as $code) {
            $this->seed('ccpetservicios', ['grupo' => $code, 'padre' => '', 'titulo' => 'T'.$code, 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);
        }

        $this->assertSame(['96220', '9633001'], array_column($this->catalog()->cpc(self::INVESTMENT_ACCOUNT), 'code'));
        $this->assertSame(['85210', '96220', '9633001'], array_column($this->catalog()->cpc('2.3.2.02.02.010'), 'code'));
        $this->assertSame([], $this->catalog()->cpc(self::OPERATING_ACCOUNT));
    }

    public function test_un_cpc_con_codigos_mas_largos_no_se_ofrece_y_el_que_no_los_tiene_si(): void
    {
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::INVESTMENT_ACCOUNT, 'clasificadores' => '3']);
        foreach (['96110', '9622001', '9622002', '962200201'] as $code) {
            $this->seed('ccpetservicios', ['grupo' => $code, 'padre' => '', 'titulo' => 'T'.$code, 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);
        }

        $this->assertSame(['96110', '9622001', '962200201'], array_column($this->catalog()->cpc(self::INVESTMENT_ACCOUNT), 'code'));
        $deeper = fn (string $cpc): bool => $this->catalog()->cpcHasDeeperLevel(self::INVESTMENT_ACCOUNT, $cpc);
        $this->assertSame([true, true, false, false, false], array_map($deeper, ['96220', '9622002', '9622001', '96110', '']));
    }

    public function test_a_source_name_is_that_of_the_latest_version(): void
    {
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => self::SOURCE, 'nombre' => 'Nombre nuevo', 'version' => '2', 'concuipocpc' => '']);

        $this->assertSame('Nombre nuevo', $this->catalog()->sourceName(self::SOURCE));
    }

    public function test_only_pending_requests_give_the_latest_date(): void
    {
        $this->seedRequest(['fecha_solicitud' => '2026-12-20', 'estado' => 'A']);
        $this->seedRequest(['id' => 2, 'fecha_solicitud' => '2026-11-02']);

        $this->assertSame('2026-11-02', $this->catalog()->latestPendingDate());
    }

    public function test_the_expense_types_are_the_level_3_accounts_of_the_budget_type(): void
    {
        $this->seed('cuentasccpet', ['codigo' => '2.1.2', 'nombre' => 'Adquisición de bienes', 'padre' => '', 'nivel' => 3, 'version' => 1, 'tipo' => 'A', 'municipio' => 1, 'departamento' => 1]);
        $this->seed('cuentasccpet', ['codigo' => '2.2.1', 'nombre' => 'Deuda', 'padre' => '', 'nivel' => 3, 'version' => 1, 'tipo' => 'A', 'municipio' => 1, 'departamento' => 1]);

        $this->assertSame([['code' => '2.1.2', 'name' => 'Adquisición de bienes']], $this->catalog()->expenseTypes('1'));
        $this->assertSame([['code' => '2.2.1', 'name' => 'Deuda']], $this->catalog()->expenseTypes('4'));
        $this->assertSame([], $this->catalog()->expenseTypes('2'));
    }

    /**
     * @param  array<string, int|string>  $values
     */
    private function seedPlanEntry(array $values): void
    {
        $this->seed('contraplancompras', [
            'codplan' => '1', 'vigencia' => '2026', 'fecharegistro' => '2026-01-01', 'codelaboradopor' => '', 'codigosunspsc' => '', 'descripcion' => 'X',
            'fechaestinicio' => '2026-01-01', 'duracionest' => '', 'modalidad' => '1', 'fuente' => '2', 'valortotalest' => 10, 'valorestvigactual' => 10,
            'requierevigfut' => '', 'estadovigfut' => '', 'estado' => 'S', 'contacto_respon' => 'X', 'clasificador' => '', ...$values,
        ]);
    }

    private function catalog(): SolicitudCdpCatalog
    {
        return new SolicitudCdpCatalog($this->db);
    }
}
