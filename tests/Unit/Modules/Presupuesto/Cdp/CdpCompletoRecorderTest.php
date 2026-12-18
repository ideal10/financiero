<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpQuery;
use Modules\Presupuesto\Cdp\CdpCompletoRecorder;
use PHPUnit\Framework\TestCase;

final class CdpCompletoRecorderTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_only_the_listed_active_cdps_with_nothing_left_become_complete_in_every_row(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 1, 'valor' => 100]);
        $this->seedCdpHeader(['consvigencia' => 1, 'tipo_mov' => '402', 'estado' => 'S']);
        $this->seedCdpLine(['consvigencia' => 1, 'valor' => 100]);
        $this->seedRp(1, 1, '201', '2026-03-01', 100);
        $this->seedCdpHeader(['consvigencia' => 2, 'valor' => 100]);
        $this->seedCdpLine(['consvigencia' => 2, 'valor' => 100]);
        $this->seedCdpHeader(['consvigencia' => 3, 'estado' => 'R']);
        $this->seedCdpHeader(['consvigencia' => 8]);

        $search = new BusquedaCdpQuery($this->db);
        $recorder = new CdpCompletoRecorder($this->db);
        $states = fn (): array => $this->db->table('ccpetcdp')->orderBy('consvigencia')->orderBy('tipo_mov')->get()
            ->mapWithKeys(fn (object $row): array => [$row->consvigencia.'|'.$row->tipo_mov => $row->estado])->all();

        $this->assertSame(1, $recorder->markSpent($search->search(BusquedaCdpFilters::fromInput(['per_page' => '3']))['rows']));
        $this->assertSame(['1|201' => 'S', '1|402' => 'S', '2|201' => 'S', '3|201' => 'R', '8|201' => 'C'], $states());

        $this->assertSame(2, $recorder->markSpent($search->search(BusquedaCdpFilters::fromInput(['per_page' => '']))['rows']));
        $this->assertSame(['1|201' => 'C', '1|402' => 'C', '2|201' => 'S', '3|201' => 'R', '8|201' => 'C'], $states());
    }
}
