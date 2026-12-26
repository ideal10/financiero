<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalSearch;
use mysqli;
use PHPUnit\Framework\TestCase;
use SchemaHelper;

final class EgresoNoPresupuestalRepositoryTest extends TestCase
{
    use DisbursementTables;

    public function test_it_lists_them_from_the_newest(): void
    {
        $found = $this->repository($this->database())->search(new EgresoNoPresupuestalSearch());

        $this->assertSame([3, 2, 1], array_column($found['rows'], 'number'));
        $this->assertSame([
            'number' => 1, 'date' => '2026-03-10', 'third_party' => '900', 'third_party_name' => 'DIAN', 'concept' => 'Pago de retenciones', 'account' => '111006',
            'payment' => 'Transferencia', 'document' => 'TR-9', 'value' => 1000.0, 'withheld' => 100.0, 'net' => 900.0, 'status' => 'S', 'status_label' => 'Activo',
        ], $found['rows'][2]);
    }

    public function test_each_filter(): void
    {
        $con = $this->database();
        $this->assertFound([2], $con, ['numero' => '2', 'texto' => 'nada', 'estado' => 'N', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([2], $con, ['texto' => 'sobretasa', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([3, 2, 1], $con, ['texto' => 'dian']);
        $this->assertFound([1], $con, ['texto' => 'TR-9']);
        $this->assertFound([2], $con, ['texto' => 'RES-7']);
        $this->assertFound([], $con, ['texto' => '%']);
        // El texto no anula los demás filtros, como pasaba antes.
        $this->assertFound([3], $con, ['texto' => 'dian', 'estado' => 'N']);
        $this->assertFound([2], $con, ['valor' => '500.50']);
        $this->assertFound([3, 2], $con, ['cuenta' => '111005014']);
        $this->assertFound([2], $con, ['pagado' => 'I-80']);
        $this->assertFound([3, 1], $con, ['pagado' => 'R-01']);
        $this->assertFound([2], $con, ['fecha_inicial' => '2026-04-01', 'fecha_final' => '2026-04-30']);
        $this->assertFound([1], $con, ['pagina' => '3', 'por_pagina' => '1']);
    }

    public function test_the_totals_of_each_status_ignore_the_status_filter(): void
    {
        $this->assertSame(
            ['S' => ['count' => 2, 'amount' => 1500.5], 'N' => ['count' => 1, 'amount' => 30.0]],
            $this->repository($this->database())->statusTotals(new EgresoNoPresupuestalSearch(status: 'N')),
        );
    }

    public function test_it_finds_one_with_everything(): void
    {
        $repository = $this->repository($this->database());
        $detail = $repository->find(1)?->toArray() ?? $this->fail();

        $this->assertSame(['DIAN', 'transferencia', '678-90', 'BANCOLOMBIA', 'TR-9', '', 900.0], [$detail['third_party_name'], $detail['payment_type'], $detail['account_number'], $detail['payer'], $detail['document'], $detail['resolution_date'], $detail['net']]);
        $this->assertSame([['kind' => 'R', 'code' => '01', 'name' => 'RETEFUENTE', 'account' => '243601', 'cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'value' => 1000.0]], $detail['lines']);
        $this->assertSame([['id' => '20', 'code' => '13', 'name' => 'HONORARIOS', 'value' => 100.0, 'is_own' => false]], $detail['withholdings']);
        $this->assertSame([1000.0, 1000.0], [$detail['debit_total'], $detail['credit_total']]);
        $this->assertNull($repository->find(99));
        $this->assertSame([['previous' => null, 'next' => 2], ['previous' => 2, 'next' => null]], [$repository->neighbors(1), $repository->neighbors(3)]);
    }

    public function test_it_reads_the_budget_and_says_when_an_old_one_never_wrote_it(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['retenciones' => [['id' => '5', 'valor' => 10]]]);
        $this->create($con, ['retenciones' => [['id' => '20', 'valor' => 10]]]);

        $own = $this->repository($con)->find(1) ?? $this->fail();
        $this->assertSame(['account' => '1.1.01', 'source' => '1.2.1', 'section' => '16', 'medium' => 'CSF', 'expenseValidity' => '1', 'value' => 6.0], $own->budget[0]);
        $this->assertFalse($own->isBudgetPending());
        // Una de terceros no tiene nada pendiente.
        $this->assertFalse($this->repository($con)->find(2)?->isBudgetPending());

        $con->query('DELETE FROM pptoretencionotrosegresos');
        $this->assertTrue($this->repository($con)->find(1)?->isBudgetPending());
        $this->recorder($con)->annul(1, $this->guard($con), $this->context());
        $this->assertFalse($this->repository($con)->find(1)?->isBudgetPending());
    }

    public function test_an_old_withholding_is_read_by_its_id(): void
    {
        $con = $this->database();
        // "13" es el id de la 01 y el código de Honorarios. La cuenta decide, aunque sea nuevo.
        $con->query("UPDATE tesopagotercerosvigant_det SET movimiento = '13' WHERE id_pago = 1");
        $this->assertSame('01', $this->repository($con)->find(1)?->lines[0]['code']);

        // Si la cuenta no dice nada, decide la fecha.
        $con->query("UPDATE tesopagotercerosvigant_det SET cuenta = '' WHERE id_pago = 1");
        $this->assertSame('13', $this->repository($con)->find(1)?->lines[0]['code']);
        $con->query("UPDATE tesopagotercerosvigant SET fecha = '2025-12-03' WHERE id_pago = 1");
        $this->assertSame('01', $this->repository($con)->find(1)?->lines[0]['code']);
        $this->assertFound([3, 1], $con, ['pagado' => 'R-01']);
        $this->assertSame([['code' => 'I-80', 'name' => 'SOBRETASA AMBIENTAL'], ['code' => 'R-01', 'name' => 'RETEFUENTE']], $this->repository($con)->paidConcepts());
    }

    public function test_an_old_bank_account_with_two_digits_less_is_recognized(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesopagotercerosvigant SET banco = '11100514', transferencia = '' WHERE id_pago = 1");
        $detail = $this->repository($con)->find(1);

        $this->assertSame(['111005014', '123-45', '', 'Banco, sin número'], [$detail?->account, $detail?->accountNumber, $detail?->paymentType, $detail?->paymentLabel()]);
    }

    public function test_the_migration_gives_each_line_its_own_id_and_cost_center(): void
    {
        $con = $this->database();
        $con->query('ALTER TABLE tesopagotercerosvigant_det DROP COLUMN id, DROP COLUMN cc, ADD PRIMARY KEY (id_pago, movimiento, tipo)');

        $this->migrate($con);
        $this->migrate($con);

        $con->query("INSERT INTO tesopagotercerosvigant_det (id_pago, movimiento, tipo, valor, cuenta, estado) VALUES (1, '01', 'R', 1, '243601', 'S')");
        $this->assertSame([['01', '01'], ['80', '02'], ['01', '01'], ['01', '']], $this->rows($con, 'SELECT movimiento, cc FROM tesopagotercerosvigant_det ORDER BY id'));
        // Las columnas nuevas van al final: hay lecturas por posición.
        $this->assertSame(['id_pago', 'movimiento', 'tipo', 'valor', 'cuenta', 'estado', 'cc', 'id'], array_column($con->query('SHOW COLUMNS FROM tesopagotercerosvigant_det')->fetch_all(), 0));
    }

    private function database(): mysqli
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['retenciones' => [['id' => '20', 'valor' => 100]]]);
        $this->create($con, ['fecha' => '2026-04-05', 'concepto' => 'Sobretasa', 'forma' => 'cheque', 'cuenta' => '111005014', 'documento' => '55', 'resolucion' => 'RES-7', 'lineas' => [['tipo' => 'I', 'codigo' => '80', 'cc' => '02', 'valor' => 500.5]]]);
        $this->create($con, ['fecha' => '2026-05-05', 'forma' => 'cheque', 'cuenta' => '111005014', 'documento' => '56', 'lineas' => [['tipo' => 'R', 'codigo' => '01', 'cc' => '01', 'valor' => 30]]]);
        $this->recorder($con)->annul(3, $this->guard($con), $this->context());

        return $con;
    }

    /**
     * @param  list<int>  $numbers
     * @param  array<string, string>  $input
     */
    private function assertFound(array $numbers, mysqli $con, array $input): void
    {
        $this->assertSame($numbers, array_column($this->repository($con)->search(EgresoNoPresupuestalSearch::fromInput($input))['rows'], 'number'), (string) json_encode($input));
    }

    private function migrate(mysqli $con): void
    {
        $root = dirname(__DIR__, 5);
        require_once $root.'/Librerias/core/SchemaHelper.php';
        $source = substr((string) file_get_contents($root.'/Database/Migraciones/2026_12_25_000116_alter_tesopagotercerosvigant_det.php'), 5);
        $source = str_replace('new class($con) extends Migration {', 'new class($con, $schema) { public function __construct(private $con, private $schema) {}', $source, $count);
        $this->assertSame(1, $count);
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }
        };

        (static fn ($con, $schema) => eval($source))($legacy, new SchemaHelper($this->throwawayConnection()->getPdo()))->up();
    }
}
