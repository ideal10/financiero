<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\IngresoPresupuestoQuery;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The lines of an income concept a transfer collection takes: only the latest
 * vigencia's, so a concept with several vigencias writes one budget row.
 */
final class IngresoPresupuestoQueryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_only_the_lines_of_the_latest_vigencia_are_returned(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->line($con, '57', '54', '2013', 'S', '1.1.01');
            $this->line($con, '57', '102', '2025', 'S', '1.1.02');
            $this->line($con, '57', '102', '2026', 'S', '1.1.03');
            $this->line($con, '57', '102', '2026', 'S', '1.1.04');
        });

        $lines = $query->latestVigenciaLines('57');

        $this->assertSame(['1.1.03', '1.1.04'], array_column($lines, 'cuentapres'));
        $this->assertSame(['2026', '2026'], array_column($lines, 'vigencia'));
        $this->assertSame(['102', '102'], array_column($lines, 'concepto'));
    }

    public function test_the_contabiliza_flag_of_the_income_is_added(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->line($con, '57', '102', '2026', 'S', '1.1.03');
        });

        $this->assertSame('S', $query->latestVigenciaLines('57')[0]['contabiliza']);
    }

    public function test_inactive_lines_are_left_out_and_the_latest_active_vigencia_is_used(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->line($con, '57', '34', '2024', 'S', '1.1.01');
            $this->line($con, '57', '102', '2025', 'N', '1.1.02');
        });

        $this->assertSame(['1.1.01'], array_column($query->latestVigenciaLines('57'), 'cuentapres'));
    }

    public function test_the_lines_of_other_concepts_are_not_mixed_in(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->line($con, '57', '102', '2026', 'S', '1.1.03');
            $this->line($con, '64', '57', '2019', 'S', '1.2.01');
        });

        $this->assertSame(['1.2.01'], array_column($query->latestVigenciaLines('64'), 'cuentapres'));
    }

    public function test_an_unknown_concept_has_no_lines(): void
    {
        $query = $this->query(function (mysqli $con): void {
            $this->line($con, '57', '102', '2026', 'S', '1.1.03');
        });

        $this->assertSame([], $query->latestVigenciaLines('999'));
    }

    /**
     * @param  callable(mysqli): void  $seed
     */
    private function query(callable $seed): IngresoPresupuestoQuery
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoingresos (id_ingreso INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, gravado VARCHAR(1) NOT NULL)');
        $con->query(
            'CREATE TABLE tesoingresos_det (
                id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL,
                modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL,
                cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL,
                vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL
            )'
        );
        $con->query("INSERT INTO tesoingresos (codigo, gravado) VALUES ('57', 'S'), ('64', 'N')");
        $seed($con);

        return new IngresoPresupuestoQuery($this->throwawayConnection());
    }

    private function line(mysqli $con, string $code, string $concept, string $vigencia, string $state, string $budgetAccount): void
    {
        $stmt = $con->prepare(
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion)
             VALUES (?, ?, '4', 'C', '100', ?, '', ?, ?, '', '')"
        );
        $stmt->bind_param('sssss', $code, $concept, $budgetAccount, $state, $vigencia);
        $stmt->execute();
    }
}
