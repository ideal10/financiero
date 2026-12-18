<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\ComisionesPorLegalizarQuery;
use PHPUnit\Framework\TestCase;

final class ComisionesPorLegalizarQueryTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_a_travel_allowance_not_fully_legalized_or_returned_is_pending(): void
    {
        $this->rpDatabase();
        $this->seedAllowance(1, 1000);
        $this->seedSettlement('teso_legalizacion', 'valor_legalizacion', 1, 600);
        $this->seedSettlement('teso_devolucion_comision', 'valor_devolucion', 1, 300);

        $this->assertTrue($this->query()->hasPending('52'));

        $this->seedSettlement('teso_devolucion_comision', 'valor_devolucion', 1, 100);
        $this->assertFalse($this->query()->hasPending('52'));
    }

    public function test_the_share_legalized_is_truncated_to_a_whole_percent(): void
    {
        $this->rpDatabase();
        $this->seedAllowance(1, 1000);
        $this->seedSettlement('teso_legalizacion', 'valor_legalizacion', 1, 999.99);

        $this->assertTrue($this->query()->hasPending('52'));
    }

    public function test_only_settlements_in_state_s_count_and_an_obligation_in_state_r_or_of_value_0_is_not_pending(): void
    {
        $this->rpDatabase();
        $this->seedAllowance(1, 1000, 'R');
        $this->seedAllowance(2, 0);
        $this->assertFalse($this->query()->hasPending('52'));

        $this->seedAllowance(3, 500, 'N');
        $this->seedSettlement('teso_legalizacion', 'valor_legalizacion', 3, 500, 'N');
        $this->assertTrue($this->query()->hasPending('52'));
    }

    public function test_an_obligation_not_marked_as_a_commission_or_of_another_third_party_is_not_pending(): void
    {
        $this->rpDatabase();
        $this->seedAllowance(1, 1000, 'S', 'N');
        $this->seedAllowance(2, 1000, 'S', 'S', '53');

        $this->assertFalse($this->query()->hasPending('52'));
    }

    private function seedAllowance(int $id, float $value, string $state = 'S', string $commission = 'S', string $thirdParty = '52'): void
    {
        $this->seedObligation($id, 0, '201', $state, $value);
        $this->db->table('tesoordenpago')->where('id_orden', $id)->update(['tercero' => $thirdParty]);
        $this->seed('tesoordenpago_comision', ['orden_id' => $id, 'comision' => $commission]);
    }

    private function seedSettlement(string $table, string $column, int $obligation, float $value, string $state = 'S'): void
    {
        $this->seed($table, ['fecha' => '2026-03-01', 'cod_obligacion' => $obligation, 'valor_obligacion' => 0, $column => $value, 'estado' => $state]);
    }

    private function query(): ComisionesPorLegalizarQuery
    {
        return new ComisionesPorLegalizarQuery($this->db);
    }
}
