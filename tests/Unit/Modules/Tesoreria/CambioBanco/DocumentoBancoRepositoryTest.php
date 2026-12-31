<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\CambioRegistrado;
use Modules\Tesoreria\CambioBanco\DocumentoBancoSearch;
use Modules\Tesoreria\CambioBanco\HistorialSearch;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use mysqli;
use PHPUnit\Framework\TestCase;

final class DocumentoBancoRepositoryTest extends TestCase
{
    use CambioBancoTables;

    public function test_the_search_lists_what_went_through_a_bank_and_what_already_changed(): void
    {
        $this->seedPayroll();

        $found = $this->documents()->search(TipoDocumento::EgresoNomina, new DocumentoBancoSearch());

        $this->assertSame([[4, 'inactivo', 'Anulado'], [3, 'tope', '3 de 3 cambios'], [2, 'cambiado', '1 de 3 cambios'], [1, 'sin', 'Sin cambios']], array_map(static fn (array $row): array => [$row['number'], $row['status'], $row['status_label']], $found['rows']));
        $this->assertSame(['678', 'BANCO AGRARIO', 'ANA PEREZ', '12', 100.0], [$found['rows'][3]['account_number'], $found['rows'][3]['bank_name'], $found['rows'][3]['third_party_name'], $found['rows'][3]['related'], $found['rows'][3]['value']]);
    }

    public function test_the_totals_by_status_ignore_the_chosen_status(): void
    {
        $this->seedPayroll();
        $search = new DocumentoBancoSearch(status: 'tope');

        $this->assertSame(1, $this->documents()->search(TipoDocumento::EgresoNomina, $search)['total']);
        $this->assertSame(
            ['sin' => ['count' => 1, 'amount' => 100.0], 'cambiado' => ['count' => 1, 'amount' => 200.0], 'tope' => ['count' => 1, 'amount' => 300.0], 'inactivo' => ['count' => 1, 'amount' => 400.0]],
            $this->documents()->statusTotals(TipoDocumento::EgresoNomina, $search),
        );
    }

    public function test_the_filters(): void
    {
        $this->seedPayroll();
        $numbers = fn (DocumentoBancoSearch $search): array => array_column($this->documents()->search(TipoDocumento::EgresoNomina, $search)['rows'], 'number');

        $this->assertSame([2], $numbers(new DocumentoBancoSearch(text: 'nada', number: 2, account: '111006', dateFrom: '2027-01-01')), 'el número no usa los demás filtros');
        $this->assertSame([4, 3, 2, 1], $numbers(new DocumentoBancoSearch(text: 'perez', dateFrom: '2027-01-01')), 'el texto busca en todas las fechas');
        $this->assertSame([], $numbers(new DocumentoBancoSearch(text: '100%')));
        $this->assertSame([3], $numbers(new DocumentoBancoSearch(value: '300')));
        $this->assertSame([1], $numbers(new DocumentoBancoSearch(account: '111006')));
        $this->assertSame([], $numbers(new DocumentoBancoSearch(related: 99)));
        $this->assertSame([], $numbers(new DocumentoBancoSearch(dateFrom: '2026-04-01')));
    }

    public function test_the_neighbours_skip_the_reversals(): void
    {
        $con = $this->seedPayroll();
        $con->query("INSERT INTO tesoegresosnomina SELECT 9, id_orden, fecha, valorpago, concepto, banco, cheque, tercero, cuentabanco, 'R', pago, medio_pago, '401' FROM tesoegresosnomina WHERE id_egreso = 1");

        $this->assertSame(['previous' => 1, 'next' => 3], $this->documents()->neighbors(TipoDocumento::EgresoNomina, 2));
        $this->assertSame(['previous' => 5, 'next' => null], $this->documents()->neighbors(TipoDocumento::EgresoNomina, 6));
        $this->assertNull($this->documents()->find(TipoDocumento::EgresoNomina, 9));
    }

    /** Mover una de las cuentas dejaría el reparto distinto del comprobante. */
    public function test_a_receipt_in_several_accounts_cannot_change_its_bank(): void
    {
        $con = $this->database();
        $con->query("CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL PRIMARY KEY, id_recaudo DOUBLE NOT NULL, fecha DATE NOT NULL, tipo VARCHAR(2) NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, descripcion VARCHAR(500) NOT NULL, contribuyente VARCHAR(40) NOT NULL DEFAULT '', tipo_mov VARCHAR(3) NOT NULL DEFAULT '')");
        $con->query('CREATE TABLE tesoreciboscaja_cuentas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibo INT NOT NULL, orden TINYINT NOT NULL, cuenta VARCHAR(30) NOT NULL, numero VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL)');
        foreach (['tesorecaudos' => 'id_recaudo', 'tesoliquidapredial' => 'idpredial', 'tesoindustria' => 'id_industria'] as $table => $key) {
            $con->query("CREATE TABLE {$table} ({$key} INT, tercero VARCHAR(30), concepto VARCHAR(100))");
        }
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, fecha, tipo, recaudado, cuentacaja, cuentabanco, valor, estado, descripcion) VALUES (1, 40, '2026-03-10', '3', 'banco', '', '111006', 100, 'S', 'UNO'), (2, 41, '2026-03-10', '3', 'banco', '', '111006', 100, 'S', 'DOS')");
        $con->query("INSERT INTO tesoreciboscaja_cuentas (id_recibo, orden, cuenta, numero, valor) VALUES (1, 1, '111006', '678', 60), (1, 2, '111017', '999', 40)");

        $this->assertStringContainsString('varias cuentas bancarias', $this->document(TipoDocumento::ReciboCaja, 1)->lockReason());
        $this->assertStringNotContainsString('varias cuentas', $this->document(TipoDocumento::ReciboCaja, 2)->lockReason());
    }

    public function test_the_migration_copies_the_previous_history_once(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE tesoegresos_banco (id INT AUTO_INCREMENT PRIMARY KEY, id_egreso DOUBLE, banco_ant VARCHAR(100), banco_nu VARCHAR(100), fecha_mod VARCHAR(100), usuario VARCHAR(50), objeto VARCHAR(400), cheque_ant VARCHAR(40), cheque_nu VARCHAR(40), tipo_ant VARCHAR(40), tipo_nu VARCHAR(40), cuentabanco_ant VARCHAR(50), cuentanbanco_nu VARCHAR(50))');
        $con->query("INSERT INTO tesoegresos_banco VALUES (1, 20, '111006', '111017', '2025-02-03', 'pperez', 'ERROR', '1', '2', 'cheque', 'transferencia', '678', '999')");
        $con->query('CREATE TABLE tesoreciboscaja_banco (id INT AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT, fecha_mod VARCHAR(30), usuario VARCHAR(40), cuentabanco_ant VARCHAR(30), cuentabanco_nu VARCHAR(30), concepto VARCHAR(200), recaudo_ant VARCHAR(20), recaudo_nu INT)');
        $con->query("INSERT INTO tesoreciboscaja_banco VALUES (1, 50, '2025-01-01 10:20:30', '1007', '110501', '678', 'UNO', 'caja', 0), (2, 50, '', '404', '678', '999', 'DOS', 'banco', 0)");

        $this->migrateHistory($con);
        $this->migrateHistory($con);

        $rows = fn (HistorialSearch $search): array => array_map(static fn (CambioRegistrado $change): array => [$change->type->value, $change->number, $change->order, $change->changedAt, $change->user, $change->previousAccount, $change->newAccount, $change->previousMethod], $this->history()->search($search)['rows']);
        $this->assertSame([
            ['egresos', 20, 1, '2025-02-03 00:00:00', 'User 7', '111006', '111017', 'cheque'],
            ['recibos-caja', 50, 1, '2025-01-01 10:20:30', 'User 7', '', '111006', 'caja'],
            ['recibos-caja', 50, 2, '', '404', '111006', '111017', ''],
        ], $rows(new HistorialSearch()));
        $this->assertCount(1, $rows(new HistorialSearch(type: TipoDocumento::Egreso)));
        $this->assertCount(2, $rows(new HistorialSearch(number: 50, dateFrom: '2027-01-01')));
        $this->assertCount(1, $rows(new HistorialSearch(text: 'DOS')));
        $this->assertCount(1, $rows(new HistorialSearch(dateFrom: '2025-02-03', dateTo: '2025-02-03')));
    }

    /** Las nóminas 1 a 4 (100 a 400): sin cambios, con uno, con tres y anulada con uno; la 5 y la 6 no salen: sin situación de fondos y anulada sin cambios. */
    private function seedPayroll(): mysqli
    {
        $con = $this->database();
        foreach ([[1, '111006', 'S', 'CSF', 0], [2, '111017', 'S', 'CSF', 1], [3, '111017', 'S', 'CSF', 3], [4, '111017', 'N', 'CSF', 1], [5, '199001', 'S', 'SSF', 0], [6, '111006', 'N', 'CSF', 0]] as [$number, $account, $state, $medium, $changes]) {
            $con->query("INSERT INTO tesoegresosnomina VALUES ({$number}, 12, '2026-03-10', {$number}00, 'NOMINA', '{$account}', '1', '900', '', '{$state}', 'transferencia', '{$medium}', '201')");
            for ($order = 1; $order <= $changes; $order++) {
                $con->query("INSERT INTO tesocambios_banco (tipo, numero, orden) VALUES ('egresos-nomina', {$number}, {$order})");
            }
        }

        return $con;
    }
}
