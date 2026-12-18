<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\LineaCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use PHPUnit\Framework\TestCase;

final class SaldoCdpQueryTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_the_balance_is_the_cdp_less_its_reversals_and_its_net_registrations(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedCdpHeader(['tipo_mov' => '402', 'fecha' => '2026-04-01']);
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 100, 'tipo_mov' => '402']);
        $this->seedRp(1, cdp: 1, movementType: '201', date: '2026-05-01', value: 300, line: ['cuenta' => '2.1.1']);
        $this->seedRp(1, cdp: 1, movementType: '401', date: '2026-06-01', value: 50, line: ['cuenta' => '2.1.1']);

        $this->assertSame(1000.0 - 100 - 300 + 50, $this->balance('2026-12-31'));
    }

    public function test_only_movements_on_or_before_the_date_count(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedRp(1, cdp: 1, movementType: '201', date: '2026-05-01', value: 300);

        $this->assertSame(1000.0, $this->balance('2026-04-30'));
        $this->assertSame(700.0, $this->balance('2026-05-01'));
        $this->assertSame(0.0, $this->balance('2026-02-28'));
    }

    public function test_movement_types_are_told_apart_by_their_first_digit(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedCdpHeader(['tipo_mov' => '499', 'fecha' => '2026-04-01']);
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 100, 'tipo_mov' => '499']);

        $this->assertSame(900.0, $this->balance('2026-12-31'));
    }

    public function test_a_line_balance_matches_its_classifiers_with_like(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedCdpLine(['cuenta' => '2.1.2', 'valor' => 400]);
        $this->seedCdpLine(['cuenta' => '2X1X1', 'valor' => 7]);

        $query = new SaldoCdpQuery($this->db);

        $this->assertSame(1407.0, $query->balance(1, '2026', '2026-12-31'));
        $this->assertSame(1000.0, $query->balance(1, '2026', '2026-12-31', $this->line('2.1.1')));
        $this->assertSame(1007.0, $query->balance(1, '2026', '2026-12-31', $this->line('2_1_1')));
    }

    public function test_an_empty_classifier_matches_only_empty_values(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 50, 'productoservicio' => '6111']);

        $this->assertSame(1000.0, (new SaldoCdpQuery($this->db))->balance(1, '2026', '2026-12-31', $this->line('2.1.1')));
    }

    public function test_values_are_rounded_before_they_are_summed(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader([]);
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 0.004]);
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 0.004]);

        // Summed first, 0.008 would round to 0.01.
        $this->assertSame(0.0, $this->balance('2026-12-31'));
    }

    public function test_another_cdp_or_year_does_not_count(): void
    {
        $this->cdpDatabase();
        $this->seedCdp();
        $this->seedCdpHeader(['consvigencia' => 2]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 5]);
        $this->seedCdpHeader(['vigencia' => 2025]);
        $this->seedCdpLine(['vigencia' => '2025', 'valor' => 5]);
        $this->seedRp(9, cdp: 2, movementType: '201', date: '2026-05-01', value: 3);

        $this->assertSame(1000.0, $this->balance('2026-12-31'));
    }

    private function seedCdp(): void
    {
        $this->seedCdpHeader([]);
        $this->seedCdpLine(['cuenta' => '2.1.1', 'valor' => 1000]);
    }

    private function balance(string $date): float
    {
        return (new SaldoCdpQuery($this->db))->balance(1, '2026', $date);
    }

    private function line(string $account): LineaCdp
    {
        return LineaCdp::fromRow([
            'id_cdpdetalle' => 1, 'cuenta' => $account, 'productoservicio' => '', 'fuente' => '', 'valor' => 0,
            'indicador_producto' => '', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'bpim' => '',
            'seccion_presupuestal' => '16', 'tipo_gasto' => '', 'divipola' => '', 'chip' => '', 'detalle_sectorial' => '',
        ]);
    }
}
