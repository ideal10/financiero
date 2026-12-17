<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\BudgetCommitmentRepository;
use PHPUnit\Framework\TestCase;

final class BudgetCommitmentRepositoryTest extends TestCase
{
    use PurchaseDestinationTables;

    public function test_the_picker_lists_the_rps_that_can_still_be_filed(): void
    {
        $con = $this->seededPurchaseDestinations();
        $con->query("INSERT INTO ccpetrp VALUES ('2026', 19, 11, 'S', '2026-03-06', '52111', 100, 100, '', '2026', '201', 'YA RADICADO'), ('2026', 20, 12, 'S', '2026-03-07', '52111', 100, 100, '', '2026', '201', 'RADICADO Y ANULADO')");
        $con->query("INSERT INTO ccpetdc (id, vigencia, consvigencia, estado, fecha, tercero, valor, saldo, contrato, idcdp, tipo_mov, detalle, editable) VALUES (1, '2026', 19, 'S', '2026-03-06', '52111', 100, 0, '', '11', '201', '', 0), (2, '2026', 20, 'N', '2026-03-07', '52111', 100, 0, '', '12', '201', '', 0)");
        $repository = new BudgetCommitmentRepository($con);

        $all = $repository->pickable('2026', '', 1, null);

        $this->assertSame(['15', '20'], array_column($all['rows'], 'number'));
        $this->assertSame(['number' => '15', 'description' => 'COMPRA PAPELERÍA', 'fiscal_year' => '2026', 'date' => '2026-03-02', 'value' => '1000000', 'third_party' => '900123', 'third_party_name' => 'SUMINISTROS SAS'], $all['rows'][0]);
        $this->assertSame(['20'], array_column($repository->pickable('2026', 'maria', 1, null)['rows'], 'number'));
        $this->assertSame(['15'], array_column($repository->pickable('2026', 'papel', 1, null)['rows'], 'number'));
        $page = $repository->pickable('2026', '', 2, 1);
        $this->assertSame(['20'], array_column($page['rows'], 'number'));
        $this->assertSame(2, $page['pagination']->totalPages());
        $this->assertSame([], $repository->pickable('2025', '', 1, 25)['rows']);
    }

    public function test_payroll_and_payment_orders(): void
    {
        $con = $this->seededPurchaseDestinations();
        $con->query("INSERT INTO tesoordenpago (vigencia, id_rp, estado) VALUES ('2026', 15, 'N'), ('2026', 16, 'S')");
        $repository = new BudgetCommitmentRepository($con);

        $this->assertTrue($repository->isPayroll(16, '2026'));
        $this->assertFalse($repository->isPayroll(15, '2026'));
        $this->assertFalse($repository->hasPaymentOrders('15', '2026'));
        $this->assertTrue($repository->hasPaymentOrders('16', '2026'));
        $this->assertSame('4', $repository->budgetChartVersion());
    }
}
