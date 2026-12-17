<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use Modules\Tesoreria\OrdenPago\ListadoOrdenesPago;
use PHPUnit\Framework\TestCase;

final class ListadoOrdenesPagoTest extends TestCase
{
    public function test_it_reads_the_screen_rows(): void
    {
        $list = ListadoOrdenesPago::fromScreen([
            ['id_orden' => '14478', 'vigencia' => '2026', 'id_rp' => '812', 'nombre' => 'OSCAR JIMENEZ', 'conceptorden' => 'Pago final', 'valorrp' => '540000', 'fecha' => '12/11/2026', 'estado' => 'S'],
            ['id_orden' => 14477, 'valorrp' => 291786.5, 'estado' => 'R'],
            'not a row',
        ]);

        $this->assertSame([
            ['number' => '14478', 'fiscalYear' => '2026', 'budgetRegistration' => '812', 'beneficiary' => 'OSCAR JIMENEZ', 'concept' => 'Pago final', 'amount' => 540000.0, 'date' => '12/11/2026', 'status' => 'Activo'],
            ['number' => '14477', 'fiscalYear' => '', 'budgetRegistration' => '', 'beneficiary' => '', 'concept' => '', 'amount' => 291786.5, 'date' => '', 'status' => 'Reversado'],
        ], $list->rows);
        $this->assertSame(831786.5, $list->total());
    }

    public function test_it_labels_every_status(): void
    {
        $this->assertSame(
            ['Activo', 'Anulado', 'Pagado', 'Reversado', 'Desconocido'],
            array_map(ListadoOrdenesPago::statusLabel(...), ['S', 'N', 'P', 'R', 'X']),
        );
    }
}
