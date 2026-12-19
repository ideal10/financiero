<?php

declare(strict_types=1);

namespace Tests\Unit\Audit;

use App\Audit\AuditSnapshot;
use PHPUnit\Framework\TestCase;

final class AuditSnapshotTest extends TestCase
{
    public function test_a_row_becomes_labelled_text_in_the_order_of_the_labels(): void
    {
        $row = (object) ['valor' => 1500.5, 'fecha' => '2026-03-01', 'acto' => '0000-00-00', 'nota' => null, 'tipo' => 4, 'objeto' => ' Papel '];

        $this->assertSame(
            ['Fecha' => '2026-03-01', 'Valor' => '1,500.50', 'Acto' => '', 'Nota' => '', 'Tipo' => '4', 'Objeto' => 'Papel', 'Falta' => ''],
            AuditSnapshot::fields($row, ['fecha' => 'Fecha', 'valor' => 'Valor', 'acto' => 'Acto', 'nota' => 'Nota', 'tipo' => 'Tipo', 'objeto' => 'Objeto', 'falta' => 'Falta']),
        );
        $this->assertSame(['Fecha' => ''], AuditSnapshot::fields(null, ['fecha' => 'Fecha']));
    }

    public function test_lines_become_rows_of_cells(): void
    {
        $this->assertSame(
            [['2.1', '10.00'], ['2.3', 'Sí']],
            AuditSnapshot::lines([['cuenta' => '2.1', 'valor' => 10.0], (object) ['cuenta' => '2.3', 'valor' => true]], ['cuenta' => 'Cuenta', 'valor' => 'Valor']),
        );
    }
}
