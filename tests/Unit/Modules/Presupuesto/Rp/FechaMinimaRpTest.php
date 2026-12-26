<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\FechaMinimaRp;
use PHPUnit\Framework\TestCase;

final class FechaMinimaRpTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_it_starts_at_the_latest_rp_of_the_year_not_annulled_nor_reversed(): void
    {
        $this->rpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S']);
        $this->seedRp(1, 99, '201', '2026-03-20', 10);
        $this->seedRp(2, 99, '201', '2026-04-20', 10);
        $this->db->table('ccpetrp')->where('consvigencia', 2)->update(['estado' => 'N']);
        $this->seedRp(3, 99, '201', '2026-04-21', 10);
        $this->db->table('ccpetrp')->where('consvigencia', 3)->update(['estado' => 'R']);
        $dates = new FechaMinimaRp($this->db);

        $this->assertSame('2026-03-20', $dates->restricted('2026'));
        $this->assertNull($dates->restricted('2025'));

        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertNull($dates->restricted('2026'));
    }
}
