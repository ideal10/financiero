<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\ActoAdicion;
use Modules\Tesoreria\Reservas\AdicionIngreso;
use PHPUnit\Framework\TestCase;

final class ReservaCatalogTest extends TestCase
{
    use ReserveTables;

    public function test_only_agreements_with_something_pending_are_offered(): void
    {
        $con = $this->reserveDatabase();

        $this->assertSame(
            [['id' => 5, 'label' => 'Acuerdo 3 de 2026', 'name' => 'ADICION DE RESERVAS', 'date' => '2026-02-01', 'fiscal_year' => '2026', 'is_finished' => true, 'added' => 1000.0, 'collected' => 0.0, 'pending' => 1000.0, 'has_reserves' => true]],
            array_map(static fn (ActoAdicion $agreement): array => $agreement->toArray(), $this->catalog()->pendingAgreements()),
        );

        $this->savedReserve($con, status: 'N');
        $this->savedReserve($con);
        $this->assertSame(400.0, $this->catalog()->pendingAgreements()[0]->pending());

        $this->savedReserve($con, lines: [['1.2.10.01', '1.2.3', 400.0]]);
        $this->assertSame([], $this->catalog()->pendingAgreements());
    }

    public function test_agreements_with_reserves_come_first(): void
    {
        $con = $this->reserveDatabase();
        $con->query("INSERT INTO ccpetacuerdos (id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, estado) VALUES (7, 5, 'MAYOR RECAUDO', '2026-06-01', '2026', 50, 'F')");
        $con->query("INSERT INTO ccpet_adiciones (id_acuerdo, fecha, vigencia, seccion_presupuestal, medio_pago, codigo_vigenciag, cuenta, fuente, valor, estado, clasificador, tipo_cuenta) VALUES (7, '2026-06-01', '2026', '16', 'CSF', '1', '1.1.01', '1.2.1', 50, 'S', '', 'I')");

        $this->assertSame([[5, true], [7, false]], array_map(static fn (ActoAdicion $agreement): array => [$agreement->id, $agreement->hasReserves], $this->catalog()->pendingAgreements()));
    }

    public function test_annulled_agreements_and_those_of_a_locked_year_are_not_offered(): void
    {
        $con = $this->reserveDatabase();
        $con->query("UPDATE admbloqueoanio SET bloqueado = 'S' WHERE anio = '2026'");
        $this->assertSame([], $this->catalog()->pendingAgreements());

        $con->query("UPDATE admbloqueoanio SET bloqueado = 'N' WHERE anio = '2026'");
        $con->query("UPDATE ccpetacuerdos SET estado = 'N' WHERE id_acuerdo = 5");
        $this->assertSame([], $this->catalog()->pendingAgreements());
        $this->assertSame('N', $this->catalog()->agreement(5)?->status);
        $this->assertNull($this->catalog()->agreement(99));
    }

    public function test_the_income_lines_are_the_additions_of_the_year_with_account_type_I_even_annulled(): void
    {
        $this->reserveDatabase();

        $lines = $this->lines();
        $this->assertSame([1, 3], array_column($lines, 'id'));
        $this->assertSame(
            ['id' => 1, 'account' => '1.1.01', 'source' => '1.2.1', 'expense_validity' => '1', 'payment_method' => 'CSF', 'budget_section' => '16', 'value' => 600.0, 'collected' => 0.0, 'pending' => 600.0, 'is_reserve' => false],
            $lines[0],
        );
        $this->assertTrue($lines[1]['is_reserve']);
    }

    public function test_what_was_collected_is_taken_from_equal_additions_in_order(): void
    {
        $con = $this->reserveDatabase();
        $con->query("UPDATE ccpet_adiciones SET cuenta = '1.1.01', fuente = '1.2.1', medio_pago = 'CSF', seccion_presupuestal = '16' WHERE id_adicion = 3");
        $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 700.5]]);

        $this->assertSame([[600.0, 0.0], [100.5, 299.5]], array_map(static fn (array $line): array => [$line['collected'], $line['pending']], $this->lines()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lines(): array
    {
        $agreement = $this->catalog()->agreement(5) ?? $this->fail('Falta el acto 5.');

        return array_map(static fn (AdicionIngreso $line): array => $line->toArray(), $this->catalog()->incomeLines($agreement));
    }
}
