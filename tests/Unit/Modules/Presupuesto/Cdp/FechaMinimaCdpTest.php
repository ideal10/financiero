<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\FechaMinimaCdp;
use PHPUnit\Framework\TestCase;

final class FechaMinimaCdpTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_the_basic_cdp_starts_at_the_latest_active_or_complete_one_of_its_year(): void
    {
        $this->scenario();
        $dates = new FechaMinimaCdp($this->db);

        $this->assertSame('2026-03-20', $dates->restricted('2026'));
        $this->assertSame('2025-12-30', $dates->restricted('2025'));
        $this->assertNull($dates->restricted('2024'));

        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertNull($dates->restricted('2026'));
    }

    public function test_the_cdp_of_a_request_counts_reversed_ones_and_ignores_the_restriction(): void
    {
        $this->scenario();
        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $dates = new FechaMinimaCdp($this->db);

        $this->assertSame('2026-04-30', $dates->forRequest('2026'));
        $this->assertNull($dates->forRequest('2024'));
    }

    private function scenario(): void
    {
        $this->cdpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S']);
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-03-20', 'estado' => 'C']);
        $this->seedCdpHeader(['consvigencia' => 2, 'fecha' => '2026-04-30', 'estado' => 'R']);
        $this->seedCdpHeader(['consvigencia' => 3, 'fecha' => '2026-05-30', 'estado' => 'N']);
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-06-30', 'tipo_mov' => '402']);
        $this->seedCdpHeader(['consvigencia' => 9, 'vigencia' => 2025, 'fecha' => '2025-12-30']);
    }
}
