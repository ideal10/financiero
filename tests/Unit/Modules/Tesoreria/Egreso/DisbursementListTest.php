<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\DisbursementList;
use PHPUnit\Framework\TestCase;

final class DisbursementListTest extends TestCase
{
    public function test_it_reads_the_screen_rows(): void
    {
        $list = DisbursementList::fromScreen([
            ['id_egreso' => '13887', 'id_orden' => '14478', 'nombre' => 'OSCAR JIMENEZ', 'fecha' => '2026-11-12', 'valortotal' => '540000', 'concepto' => 'Pago final', 'pago' => 'transferencia', 'estado' => 'S'],
            ['id_egreso' => 13886, 'valortotal' => 291786.5, 'estado' => 'R'],
            'not a row',
        ]);

        $this->assertSame([
            ['number' => '13887', 'paymentOrder' => '14478', 'beneficiary' => 'OSCAR JIMENEZ', 'date' => '2026-11-12', 'amount' => 540000.0, 'concept' => 'Pago final', 'paymentMethod' => 'transferencia', 'status' => 'Activo'],
            ['number' => '13886', 'paymentOrder' => '', 'beneficiary' => '', 'date' => '', 'amount' => 291786.5, 'concept' => '', 'paymentMethod' => '', 'status' => 'Reversado'],
        ], $list->rows);
        $this->assertSame(831786.5, $list->total());
    }

    public function test_it_labels_every_status(): void
    {
        $this->assertSame(
            ['Activo', 'Anulado', 'Reversado', 'Desconocido'],
            array_map(DisbursementList::statusLabel(...), ['S', 'N', 'R', 'X']),
        );
    }
}
