<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\LineaRp;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PHPUnit\Framework\TestCase;

final class SaldoRpQueryTest extends TestCase
{
    use RpBasicoDatabase;

    private const array LINE = ['cuenta' => '2.1.2.02.01.003', 'fuente' => '1.2.1.0.00', 'productoservicio' => '3211101', 'tipo_gasto' => 'Funcionamiento'];

    public function test_the_balance_of_an_rp_is_what_its_obligations_payroll_and_reversals_leave(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->seedObligation(1, 5, '201', 'S', 300, self::LINE);
        $this->seedPayroll(5, 100);
        $this->seedRp(5, 1, '402', '2026-05-01', 150, self::LINE);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(450.0, $query->balance(5, '2026'));
        $this->assertSame(450.0, $query->lineBalance(5, '2026', $this->line()));
    }

    public function test_an_annulled_rp_and_rows_of_other_years_count_nothing(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2025-12-31', 1000, self::LINE);
        $this->seedRp(6, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->db->table('ccpetrp')->where('consvigencia', 6)->update(['estado' => 'N']);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(0.0, $query->balance(5, '2026'));
        $this->assertSame(0.0, $query->balance(6, '2026'));
    }

    public function test_a_reversed_obligation_gives_its_value_back_both_ways(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->seedObligation(1, 5, '201', 'R', 400, self::LINE);
        $this->seedObligation(1, 5, '401', 'R', 400);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(1000.0, $query->balance(5, '2026'));
        $this->assertSame(1000.0, $query->lineBalance(5, '2026', $this->line()));
    }

    public function test_an_obligation_in_state_r_with_no_reversal_counts_on_a_line_but_not_on_the_whole_rp(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->seedObligation(1, 5, '201', 'R', 400, self::LINE);
        $this->seedObligation(2, 5, '201', 'N', 100, self::LINE);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(1000.0, $query->balance(5, '2026'));
        $this->assertSame(600.0, $query->lineBalance(5, '2026', $this->line()));
    }

    public function test_a_line_subtracts_the_payroll_of_the_whole_rp(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->db->table('ccpetrp_detalle')->insert([
            ...(array) $this->db->table('ccpetrp_detalle')->first(), 'id_cdpdetalle' => null, 'cuenta' => '2.1.1.01.01.001.01', 'valor' => 800,
        ]);
        $this->seedPayroll(5, 700);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(1100.0, $query->balance(5, '2026'));
        $this->assertSame(300.0, $query->lineBalance(5, '2026', $this->line()));
    }

    public function test_a_line_counts_reversal_lines_under_any_reversal_header_and_the_whole_rp_only_under_their_own(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-01-20', 1000, self::LINE);
        $this->seedRp(5, 1, '401', '2026-01-20', 0, self::LINE);
        $this->db->table('ccpetrp_detalle')->where('tipo_mov', '401')->update(['tipo_mov' => '402', 'valor' => 1000]);

        $query = new SaldoRpQuery($this->db);

        $this->assertSame(1000.0, $query->balance(5, '2026'));
        $this->assertSame(0.0, $query->lineBalance(5, '2026', $this->line()));

        $this->seedRp(5, 1, '402', '2026-01-21', 0, self::LINE);
        $this->assertSame(-1000.0, $query->lineBalance(5, '2026', $this->line()));
    }

    public function test_a_line_is_not_matched_on_its_payment_method(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, [...self::LINE, 'medio_pago' => 'SSF']);

        $balance = (new SaldoRpQuery($this->db))->lineBalance(5, '2026', $this->line());

        $this->assertSame(1000.0, $balance);
    }

    public function test_a_stored_sectoral_detail_or_goal_mysql_reads_as_zero_matches_any_line(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, [...self::LINE, 'detalle_sectorial' => '', 'meta' => 'Meta sin código']);
        $this->seedRp(6, 1, '201', '2026-03-01', 1000, [...self::LINE, 'detalle_sectorial' => '19.01.17']);

        $query = new SaldoRpQuery($this->db);
        $withDetail = $this->line(['detalle_sectorial' => '19.01.17', 'meta' => '330105300']);

        $this->assertSame(1000.0, $query->lineBalance(5, '2026', $withDetail));
        $this->assertSame(1000.0, $query->lineBalance(6, '2026', $withDetail));
        $this->assertSame(0.0, $query->lineBalance(6, '2026', $this->line(['detalle_sectorial' => '19.01.18'])));
    }

    public function test_a_line_with_no_registered_value_has_no_payroll_or_obligations(): void
    {
        $this->rpDatabase();
        $this->seedRp(5, 1, '201', '2026-03-01', 1000, self::LINE);
        $this->seedPayroll(5, 700);

        $balance = (new SaldoRpQuery($this->db))->lineBalance(5, '2026', $this->line(['cuenta' => '2.1.2.02.02.008']));

        $this->assertSame(0.0, $balance);
    }

    private function seedPayroll(int $rp, float $value): void
    {
        $this->seed('hum_nom_cdp_rp', ['nomina' => 9, 'cdp' => 1, 'rp' => $rp, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);
        $this->seed('humnom_presupuestal', ['id_nom' => 9, 'cuenta' => '', 'valor' => $value, 'estado' => 'S', 'medio_pago' => 'CSF']);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function line(array $values = []): LineaRp
    {
        return LineaRp::fromRow([
            'cuenta' => '', 'productoservicio' => '', 'fuente' => '', 'indicador_producto' => '', 'medio_pago' => 'CSF',
            'codigo_vigenciag' => '1', 'bpim' => '', 'seccion_presupuestal' => '16', 'tipo_gasto' => '', 'detalle_sectorial' => '',
            'meta' => '', ...self::LINE, ...$values,
        ]);
    }
}
