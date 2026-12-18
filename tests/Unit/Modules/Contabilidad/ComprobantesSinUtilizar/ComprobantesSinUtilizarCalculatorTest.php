<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComprobantesSinUtilizar;

use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizar;
use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizarCalculator;
use Illuminate\Database\Connection;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-compsinutilizar.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class ComprobantesSinUtilizarCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_each_active_type_by_name_lists_its_unused_numbers_up_to_its_highest(): void
    {
        $con = $this->database();
        $this->vouchers($con, 6, [1, 3, 6]);
        $this->vouchers($con, 12, [2]);

        $this->assertSame([['Egreso', [2, 4, 5]], ['Nomina', [1]], ['Pago terceros', []]], $this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate()));
    }

    public function test_annulled_vouchers_and_vouchers_of_any_date_use_their_number(): void
    {
        $con = $this->database();
        $this->vouchers($con, 6, [1], status: '0', date: '2019-05-01');
        $this->vouchers($con, 6, [3]);

        $this->assertSame([['Egreso', [2]]], $this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate('6')));
    }

    public function test_a_fractional_number_does_not_fill_a_gap_and_the_highest_counts_by_its_whole_part(): void
    {
        $con = $this->database();
        $this->vouchers($con, 6, [1, 2.5, 4.5]);

        $this->assertSame([['Egreso', [2, 3, 4]]], $this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate('6')));
    }

    public function test_the_type_is_compared_as_a_number_and_named_after_the_active_type_with_its_code(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante VALUES (5, 'Viejo', 'S', '07', 'S', '9', 0)");
        $this->vouchers($con, 7, [2]);

        $this->assertSame([['Viejo', [1]]], $this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate('07')));
        $this->assertSame([['', [1]]], $this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate('7')));
    }

    public function test_a_type_with_no_vouchers_has_no_gaps(): void
    {
        $this->assertSame([['Nomina', []]], $this->rows((new ComprobantesSinUtilizarCalculator($this->connection()))->calculate('12')));
    }

    public function test_an_inactive_type_is_not_listed_unless_chosen_and_then_has_no_name(): void
    {
        $con = $this->database();
        $this->vouchers($con, 1, [2]);
        $calculator = new ComprobantesSinUtilizarCalculator($this->throwawayConnection());

        $this->assertNotContains('Traslado', array_column($this->rows($calculator->calculate()), 0));
        $this->assertSame([['', [1]]], $this->rows($calculator->calculate('1')));
    }

    public function test_two_active_types_with_one_code_list_its_gaps_twice_under_the_first_name(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante VALUES (6, 'Agresos', 'S', '6', 'S', '9', 0)");
        $this->vouchers($con, 6, [2]);

        $this->assertSame([['Egreso', [1]], ['Egreso', [1]]], array_slice($this->rows((new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate()), 0, 2));
    }

    public function test_the_screen_gets_the_gaps_grouped_by_type(): void
    {
        $con = $this->database();
        $this->vouchers($con, 6, [3]);

        $this->assertSame(['voucher_type_name' => 'Egreso', 'numbers' => [1, 2]], (new ComprobantesSinUtilizarCalculator($this->throwawayConnection()))->calculate('6')[0]->toArray());
    }

    /**
     * @param  list<ComprobantesSinUtilizar>  $gaps
     * @return list<array{0: string, 1: list<int>}>
     */
    private function rows(array $gaps): array
    {
        return array_map(fn (ComprobantesSinUtilizar $type): array => [$type->voucherTypeName, $type->numbers], $gaps);
    }

    /**
     * @param  list<float|int>  $numbers
     */
    private function vouchers(mysqli $con, int $type, array $numbers, string $status = '1', string $date = '2026-03-02'): void
    {
        foreach ($numbers as $number) {
            $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, ?)");
            $statement->bind_param('diss', $number, $type, $date, $status);
            $statement->execute();
        }
    }

    private function connection(): Connection
    {
        $this->database();

        return $this->throwawayConnection();
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Egreso', 'S', '6', 'S', '3', 0), (2, 'Nomina', 'S', '12', 'S', '4', 0), (3, 'Pago terceros', 'S', '15', 'S', '5', 0), (4, 'Traslado', 'N', '1', 'S', '1', 0)");

        return $con;
    }
}
