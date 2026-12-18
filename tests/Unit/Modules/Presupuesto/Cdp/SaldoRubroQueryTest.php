<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SaldoRubroFilters;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use PHPUnit\Framework\TestCase;

final class SaldoRubroQueryTest extends TestCase
{
    use CdpBasicoDatabase;

    private const string ACCOUNT = '2.1.1.01.01.001.01';

    public function test_an_operating_line_adds_modifications_and_subtracts_net_cdps(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(1000.0);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 200]);
        $this->seedModification('ccpet_reducciones', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 50]);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 30, 'tipo' => 'C']);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 20, 'tipo' => 'R']);
        $this->seedCdpLine(['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 300]);
        $this->seedCdpLine(['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 100, 'tipo_mov' => '402']);

        $this->assertSame(1000.0 + 200 - 50 + 30 - 20 - (300 - 100), $this->balance($this->operating()));
    }

    public function test_other_sections_sources_years_validities_and_payment_methods_are_not_counted(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(1000.0);
        $this->seedInitial(7.0, ['seccion_presupuestal' => '21']);
        $this->seedInitial(7.0, ['fuente' => '9']);
        $this->seedInitial(7.0, ['vigencia' => '2025']);
        $this->seedInitial(7.0, ['vigencia_gasto' => '2']);
        $this->seedInitial(7.0, ['medio_pago' => 'SSF']);
        $this->seedCdpLine(['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 5, 'tipo_mov' => '301']);

        $this->assertSame(1000.0, $this->balance($this->operating()));
    }

    public function test_an_investment_line_reads_the_project_budget_of_its_payment_method(): void
    {
        $this->cdpDatabase();
        $this->seedProject(csf: 800.0, ssf: 300.0);
        $this->seedCdpLine(['bpim' => '2026001', 'indicador_producto' => '190101', 'fuente' => '1.2.4', 'valor' => 100]);
        $this->seedCdpLine(['bpim' => '2026001', 'indicador_producto' => '190101', 'fuente' => '1.2.4', 'valor' => 40, 'medio_pago' => 'SSF']);

        $this->assertSame(700.0, $this->balance($this->investment('CSF')));
        $this->assertSame(260.0, $this->balance($this->investment('SSF')));
    }

    public function test_operating_modifications_only_count_rows_without_project_or_indicator(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(1000.0);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 200, 'bpim' => '2026001']);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 50, 'programatico' => '190101']);

        $this->assertSame(1000.0, $this->balance($this->operating()));
    }

    public function test_investment_modifications_only_count_rows_without_account(): void
    {
        $this->cdpDatabase();
        $this->seedProject(csf: 800.0, ssf: 0.0);
        $this->seedModification('ccpet_adiciones', ['bpim' => '2026001', 'programatico' => '190101', 'fuente' => '1.2.4', 'valor' => 100]);
        $this->seedModification('ccpet_adiciones', ['bpim' => '2026001', 'programatico' => '190101', 'fuente' => '1.2.4', 'valor' => 900, 'cuenta' => '2.3.2.02']);

        $balance = $this->balance(new SaldoRubroFilters('2.3.2.02', '1.2.4', '2026', '3', '16', 'CSF', '1', '2026001', '190101'));

        $this->assertSame(900.0, $balance);
    }

    public function test_the_area_is_not_filtered(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(600.0, ['area' => '01']);
        $this->seedInitial(400.0, ['area' => '02']);

        $this->assertSame(1000.0, $this->balance($this->operating()));
    }

    public function test_each_component_is_rounded_before_adding(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(100.004);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 0.004]);

        // 100.008 rounded at the end would be 100.01.
        $this->assertSame(100.0, $this->balance($this->operating()));
    }

    public function test_request_values_are_never_read_as_sql(): void
    {
        $this->cdpDatabase();
        $this->seedInitial(1000.0);

        $balance = $this->balance(new SaldoRubroFilters("x' OR '1'='1", '1.2.1', '2026', '1', '16', 'CSF', '1'));

        $this->assertSame(0.0, $balance);
    }

    public function test_the_filters_blank_what_the_legacy_screen_never_sent(): void
    {
        $operating = new SaldoRubroFilters(self::ACCOUNT, '1.2.1', '2026', '1', '16', 'CSF', '1', '2026001', '190101');
        $investment = new SaldoRubroFilters(self::ACCOUNT, '1.2.4', '2026', '3', '16', 'CSF', '1', '2026001', '190101');

        $this->assertSame([self::ACCOUNT, '', ''], [$operating->account, $operating->project, $operating->program]);
        $this->assertSame(['', '2026001', '190101'], [$investment->account, $investment->project, $investment->program]);
        $this->assertTrue($operating->isComplete());
        $this->assertFalse(SaldoRubroFilters::fromInput(['account' => self::ACCOUNT, 'expense_type' => '1'])->isComplete());
        $this->assertFalse((new SaldoRubroFilters('', '1.2.4', '2026', '3', '16', 'CSF', '1', '2026001', ''))->isComplete());
    }

    private function balance(SaldoRubroFilters $filters): float
    {
        return (new SaldoRubroQuery($this->db))->balance($filters);
    }

    private function operating(): SaldoRubroFilters
    {
        return SaldoRubroFilters::fromInput([
            'account' => self::ACCOUNT, 'source' => '1.2.1', 'fiscal_year' => '2026', 'expense_type' => '1',
            'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1',
        ]);
    }

    private function investment(string $paymentMethod): SaldoRubroFilters
    {
        return new SaldoRubroFilters('', '1.2.4', '2026', '3', '16', $paymentMethod, '1', '2026001', '190101');
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function seedInitial(float $value, array $values = []): void
    {
        $this->seed('ccpetinicialgastosfun', [
            'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => $value, 'finalizar' => 'S', ...$values,
        ]);
    }

    private function seedProject(float $csf, float $ssf): void
    {
        $this->seed('ccpproyectospresupuesto', [
            'id' => 7, 'idunidadej' => '16', 'codigo' => '2026001', 'vigencia' => 2026, 'nombre' => 'Vías', 'descripcion' => '',
            'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S',
        ]);
        $this->seed('ccpproyectospresupuesto_presupuesto', [
            'codproyecto' => 7, 'id_fuente' => '1.2.4', 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '',
            'divicion' => '', 'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '',
            'codigocuin' => '', 'valorcsf' => $csf, 'valorssf' => $ssf, 'estado' => 'S', 'indicador_producto' => '190101', 'metas' => '',
            'politicas_publicas' => '', 'vigencia_gasto' => '1', 'detalle_sectorial' => '',
        ]);
    }
}
