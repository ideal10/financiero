<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\LineaSolicitud;
use PHPUnit\Framework\TestCase;

final class LineaSolicitudTest extends TestCase
{
    public function test_an_investment_line_keeps_its_project_and_an_operating_one_drops_it(): void
    {
        $investment = LineaSolicitud::fromInput(['program' => '330105300', 'project' => '2025', 'project_id' => '345', 'goal' => '7', 'value' => '1,250.50']);
        $operating = LineaSolicitud::fromInput(['account' => '2.1.2', 'project' => '2025', 'project_id' => '345', 'goal' => '7', 'value' => '10']);

        $this->assertTrue($investment->isInvestment());
        $this->assertSame(['2025', 345, '7', 1250.5], [$investment->project, $investment->projectId, $investment->goal, $investment->value]);
        $this->assertFalse($operating->isInvestment());
        $this->assertSame(['', 0, ''], [$operating->project, $operating->projectId, $operating->goal]);
        $this->assertSame(['0', '0', '1'], [$operating->sectoralDetail, $operating->sectoralExpense, $operating->publicPolicy]);
    }

    public function test_lines_on_the_same_budget_line_share_a_key_and_only_equal_codes_are_the_same_line(): void
    {
        $line = LineaSolicitud::fromInput(['budget_section' => '16', 'account' => '2.1.2', 'source' => 'F', 'cpc' => '1', 'value' => '10']);
        $otherCpc = LineaSolicitud::fromInput(['budget_section' => '16', 'account' => '2.1.2', 'source' => 'F', 'cpc' => '2', 'value' => '10']);

        $this->assertSame($line->budgetKey(), $otherCpc->budgetKey());
        $this->assertFalse($line->sameAs($otherCpc));
        $this->assertTrue($line->sameAs($line->withValue(99)));
    }

    public function test_a_stored_operating_line_drops_a_leftover_project_and_a_goal_of_zero_is_no_goal(): void
    {
        $row = [
            'dependencia' => '16', 'medio_pago' => 'CSF', 'id_vig_gasto' => 1, 'cuenta' => '2.1.2', 'fuente' => 'F', 'cpc' => '', 'valor' => 5,
            'indicador' => '', 'id_bpin' => 345, 'proyecto_codigo' => '2025', 'meta' => '0', 'id_detalle_sectorial' => '0',
            'id_sectorial_gasto' => '0', 'id_politica_publica' => 1,
        ];

        $operating = LineaSolicitud::fromRow($row);
        $investment = LineaSolicitud::fromRow([...$row, 'indicador' => '330105300']);

        $this->assertSame(['', 0], [$operating->project, $operating->projectId]);
        $this->assertSame(['2025', 345, ''], [$investment->project, $investment->projectId, $investment->goal]);
    }

    public function test_the_stored_row_repeats_the_request_budget_type(): void
    {
        $row = LineaSolicitud::fromInput(['budget_section' => '16', 'expense_validity' => '1', 'account' => '2.1.2', 'value' => '10'])->toRow(9, 3);

        $this->assertSame([9, 3, 1, 0, 1], [$row['id_solicitud_cdp'], $row['tipo_presupuesto'], $row['id_vig_gasto'], $row['id_bpin'], $row['id_politica_publica']]);
    }
}
