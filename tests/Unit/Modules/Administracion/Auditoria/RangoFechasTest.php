<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\RangoFechas;
use PHPUnit\Framework\TestCase;

final class RangoFechasTest extends TestCase
{
    public function test_a_missing_or_impossible_date_is_the_first_or_last_day_with_records(): void
    {
        $range = RangoFechas::of(['2026-12-10' => 1, '2026-12-20' => 1], '2026-02-31', '');

        $this->assertSame(['2026-12-10', '2026-12-20', 11], [$range->start->format('Y-m-d'), $range->end->format('Y-m-d'), $range->days()]);
        $this->assertNull(RangoFechas::of([], '2026-01-01', '2026-12-31'));
    }
}
