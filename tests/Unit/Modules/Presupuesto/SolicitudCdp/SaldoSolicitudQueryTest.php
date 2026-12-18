<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;
use PHPUnit\Framework\TestCase;

final class SaldoSolicitudQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_an_operating_line_adds_its_modifications_and_takes_off_its_cdps_and_pending_requests(): void
    {
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 200, 'clasificador' => '']);
        $this->seedModification('ccpet_reducciones', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 50, 'producto_servicio' => '']);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 30, 'tipo' => 'R', 'producto_servicio' => '']);
        $this->seedCdpLine(['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 400]);
        $this->seedCdpLine(['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 100, 'tipo_mov' => '402']);
        $this->seedRequest(['tipo_presupuesto' => 1]);
        $this->seedRequestLine(['cuenta' => self::OPERATING_ACCOUNT, 'indicador' => '', 'id_bpin' => 0, 'cpc' => '', 'valor' => 120]);

        $this->assertSame(1000.0 + 200 - 50 - 30 - 300 - 120, $this->query()->balance($this->operatingLine(), '2026'));
        $this->assertSame(1000.0 + 200 - 50 - 30 - 300, $this->query()->balance($this->operatingLine(), '2026', excludingRequest: 1));
    }

    public function test_an_operating_line_only_counts_rows_whose_cpc_column_is_not_null(): void
    {
        $this->seedModification('ccpet_reducciones', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 50, 'producto_servicio' => null]);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 70, 'tipo' => 'C', 'producto_servicio' => null]);

        $this->assertSame(1000.0, $this->query()->balance($this->operatingLine(), '2026'));
    }

    public function test_a_request_with_an_active_cdp_or_not_pending_is_not_taken_off_again(): void
    {
        $this->seedRequest(['estado' => 'A']);
        $this->seedRequestLine(['valor' => 100]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367]);
        $this->seedRequestLine(['id_solicitud_cdp' => 2, 'valor' => 200]);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 2, 'vigencia' => '2026', 'consecutivo' => 9]);
        $this->seedCdpHeader(['consvigencia' => 9]);
        $this->seedRequest(['id' => 3, 'consecutivo' => 368]);
        $this->seedRequestLine(['id_solicitud_cdp' => 3, 'valor' => 300]);

        $this->assertSame(700.0, $this->query()->balance($this->investmentLine(), '2026'));
    }

    public function test_an_investment_line_takes_goals_starting_with_its_own_but_modifications_of_that_goal_only(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '12']);
        $this->seedCdpLine(['bpim' => self::PROJECT, 'indicador_producto' => self::PROGRAM, 'fuente' => self::SOURCE, 'valor' => 100, 'meta' => '12']);
        $this->seedModification('ccpet_adiciones', ['bpim' => self::PROJECT, 'programatico' => self::PROGRAM, 'fuente' => self::SOURCE, 'valor' => 50, 'meta' => '12', 'clasificador' => '']);
        $this->seedModification('ccpet_adiciones', ['bpim' => self::PROJECT, 'programatico' => self::PROGRAM, 'fuente' => self::SOURCE, 'valor' => 70, 'meta' => '1', 'clasificador' => '']);

        $this->assertSame(1000.0 - 100 + 70, $this->query()->balance($this->investmentLine(goal: '1'), '2026'));
    }

    public function test_an_investment_line_counts_rows_without_cpc_only_when_the_entity_budgets_by_area(): void
    {
        $this->seedModification('ccpet_reducciones', ['bpim' => self::PROJECT, 'programatico' => self::PROGRAM, 'fuente' => self::SOURCE, 'valor' => 40, 'producto_servicio' => null]);

        $this->assertSame(960.0, $this->query()->balance($this->investmentLine(), '2026'));
        $this->db->table('configbasica')->update(['area' => 'N']);
        $this->assertSame(1000.0, $this->query()->balance($this->investmentLine(), '2026'));
    }

    public function test_an_operating_account_lists_the_sources_of_its_appropriation_and_credits_that_still_have_a_balance(): void
    {
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.2', 'valor' => 400, 'clasificador' => '']);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.3', 'valor' => 50, 'tipo' => 'C', 'producto_servicio' => '']);
        $this->seedModification('ccpet_traslados', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.4', 'valor' => 50, 'tipo' => 'R', 'producto_servicio' => '']);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.5', 'valor' => 70, 'clasificador' => '', 'seccion_presupuestal' => '17']);
        $this->seedCdpLine(['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.2', 'valor' => 400]);
        $this->seedRequest(['tipo_presupuesto' => 1]);
        $this->seedRequestLine(['cuenta' => self::OPERATING_ACCOUNT, 'fuente' => '1.3.3', 'indicador' => '', 'id_bpin' => 0, 'cpc' => '', 'valor' => 20]);

        $line = $this->operatingLine(0, ['source' => '']);

        $this->assertSame([['code' => self::SOURCE, 'balance' => 1000.0], ['code' => '1.3.3', 'balance' => 30.0]], $this->query()->sourcesWithBalance($line, '2026'));
        $this->assertSame([['code' => self::SOURCE, 'balance' => 1000.0], ['code' => '1.3.3', 'balance' => 50.0]], $this->query()->sourcesWithBalance($line, '2026', excludingRequest: 1));
        $this->assertSame([], $this->query()->sourcesWithBalance($line, '2025'));
    }

    private function query(): SaldoSolicitudQuery
    {
        return new SaldoSolicitudQuery($this->db);
    }

    private function investmentLine(float $value = 600, string $goal = ''): \Modules\Presupuesto\SolicitudCdp\LineaSolicitud
    {
        return $this->investmentLineWith($value, ['goal' => $goal]);
    }
}
