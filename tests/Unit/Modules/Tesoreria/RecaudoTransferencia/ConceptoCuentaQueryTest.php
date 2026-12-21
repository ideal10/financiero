<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\ConceptoCuentaQuery;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The accounts of a concept in force on the document date, which the shared
 * getConceptoDet() cannot give (its date filter is always true).
 */
final class ConceptoCuentaQueryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_takes_the_version_in_force_on_the_date_for_each_side(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->account($con, '102', '133712001', true, '2018-01-01');
            $this->account($con, '102', '442801001', false, '2018-01-01');
            $this->account($con, '102', '133712004', true, '2021-01-01');
            $this->account($con, '102', '442801004', false, '2021-01-01');
        });

        $rows = $query->inForceOn('102', 4, 'C', '01', '2020-06-15');

        $this->assertSame(['133712001', '442801001'], array_column($rows, 'cuenta'));
        $this->assertSame(['S', 'N'], array_column($rows, 'debito'));
    }

    public function test_a_version_starting_on_the_date_is_in_force(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->account($con, '102', '133712001', true, '2018-01-01');
            $this->account($con, '102', '133712004', true, '2021-01-01');
        });

        $this->assertSame(['133712004'], array_column($query->inForceOn('102', 4, 'C', '01', '2021-01-01'), 'cuenta'));
    }

    public function test_the_newest_version_is_used_for_a_later_date(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->account($con, '102', '133712001', true, '2018-01-01');
            $this->account($con, '102', '133712004', true, '2021-01-01');
        });

        $this->assertSame(['133712004'], array_column($query->inForceOn('102', 4, 'C', '01', '2026-12-31'), 'cuenta'));
    }

    public function test_a_date_before_every_version_has_no_account(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->account($con, '102', '133712004', true, '2021-01-01');
        });

        $this->assertSame([], $query->inForceOn('102', 4, 'C', '01', '2020-12-31'));
    }

    public function test_inactive_rows_other_concepts_cost_centres_modules_and_types_are_ignored(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->account($con, '102', '111111111', true, '2018-01-01', isActive: false);
            $this->account($con, '103', '222222222', true, '2018-01-01');
            $this->account($con, '102', '333333333', true, '2018-01-01', costCenter: '02');
            $this->account($con, '102', '444444444', true, '2018-01-01', module: '3');
            $this->account($con, '102', '555555555', true, '2018-01-01', type: 'PR');
            $this->account($con, '102', '666666666', true, '2018-01-01');
        });

        $this->assertSame(['666666666'], array_column($query->inForceOn('102', 4, 'c', '01', '2026-01-01'), 'cuenta'));
    }

    /**
     * @param  callable(mysqli): void  $seed
     */
    private function query(callable $seed): ConceptoCuentaQuery
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        $seed($con);

        return new ConceptoCuentaQuery($this->throwawayConnection());
    }

    private function account(mysqli $con, string $concept, string $account, bool $isDebit, string $startsOn, bool $isActive = true, string $costCenter = '01', string $module = '4', string $type = 'C'): void
    {
        $debit = $isDebit ? 'S' : 'N';
        $credit = $isDebit ? 'N' : 'S';
        $state = $isActive ? 'S' : 'N';
        $stmt = $con->prepare(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra)
             VALUES (?, ?, 'N', ?, ?, ?, ?, ?, ?, ?, '', '')"
        );
        $stmt->bind_param('sssssssss', $concept, $type, $account, $costCenter, $debit, $credit, $state, $module, $startsOn);
        $stmt->execute();
    }
}
