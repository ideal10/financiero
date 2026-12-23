<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoPorClasificar\Recaudo;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoLine;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidRecaudo;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what teso-sinidentificar.php wrote, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class RecaudoRecorderTest extends TestCase
{
    use CollectionTables;

    public function test_it_saves_the_collection_its_lines_and_its_voucher(): void
    {
        $con = $this->database();

        $number = $this->record($con, $this->collection(['1000', '500.50']));

        $this->assertSame(7, $number);
        $this->assertSame(
            [['7', '0', '2026-03-10', '2025', '800', '123-45', 'APORTES MARZO', '900', '01', '1500.5', 'S', '201', 'Jane Doe']],
            $this->rows($con, 'SELECT * FROM tesosinidentificar WHERE id_recaudo = 7'),
        );
        $this->assertSame(
            [['7', '99', '1000', 'S', '201'], ['7', '99', '500.5', 'S', '201']],
            $this->rows($con, 'SELECT id_recaudo, ingreso, valor, estado, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 7 ORDER BY id_det'),
        );
        // The voucher is type 27 with the collection's number, and its header carries the sums of its lines.
        $this->assertSame(
            [['7', '27', '2026-03-10', 'APORTES MARZO', '0', '1500.5', '1500.5', '0', '1']],
            $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'),
        );
        $this->assertSame([
            ['27 7', '240', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '', '0', '1000', '1', '2026'],
            ['27 7', '111005', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '', '1000', '0', '1', '2026'],
            ['27 7', '240', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '', '0', '500.5', '1', '2026'],
            ['27 7', '111005', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '', '500.5', '0', '1', '2026'],
        ], $this->voucherLines($con));
    }

    public function test_the_fiscal_year_is_the_users_and_the_total_is_what_was_typed(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '50'");
        $this->income($con, '99', 'C9', '50', '2026');

        $this->record($con, $this->collection(['1000'], date: '2026-03-10'));

        // The header takes the user's year (2025), not the date's, and the typed value, not the 50% + 50% the voucher books.
        $this->assertSame([['2025', '1000']], $this->rows($con, 'SELECT vigencia, valortotal FROM tesosinidentificar WHERE id_recaudo = 7'));
        $lines = $this->voucherLines($con);
        $this->assertSame(['0', '500'], [$lines[0][6], $lines[0][7]]);
        $this->assertSame(['500', '0'], [$lines[1][6], $lines[1][7]]);
        $this->assertSame(['0', '500'], [$lines[2][6], $lines[2][7]]);
    }

    public function test_an_income_that_is_not_parametrized_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '70'");
        $this->assertUnparametrized($con, 'Los porcentajes suman 70 y deben sumar 100.');

        $con->query("UPDATE tesoingresos_det SET porcentaje = '100'");
        $con->query("DELETE FROM conceptoscontables_det WHERE debito = 'N'");
        $this->assertUnparametrized($con, 'El concepto C9 no existe o no tiene cuenta contable activa con Débito = N, por lo que no genera asiento.');

        $con->query('DELETE FROM tesoingresos_det');
        $this->assertUnparametrized($con, 'No tiene líneas de contabilización (concepto y porcentaje).');
    }

    public function test_the_bank_of_the_header_is_the_holders_nit_and_the_debit_goes_to_the_accounting_account(): void
    {
        $con = $this->database();

        $this->record($con, $this->collection(['1000']));

        $this->assertSame([['800', '123-45']], $this->rows($con, 'SELECT banco, ncuentaban FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame('111005', $this->voucherLines($con)[1][1]);
    }

    public function test_the_concept_is_upper_cased_without_touching_accents(): void
    {
        $con = $this->database();

        $this->record($con, $this->collection(['1000'], concept: 'aportes de niño'));

        $this->assertSame([['APORTES DE NIñO']], $this->rows($con, 'SELECT concepto FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['APORTES DE NIñO']], $this->rows($con, 'SELECT concepto FROM comprobante_cab'));
    }

    public function test_a_user_without_permission_for_the_date_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, $this->collection(['1000']), RecaudoRecorder::NOT_ALLOWED);

        $this->assertNothingSaved($con);
    }

    public function test_a_user_without_a_lock_row_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, $this->collection(['1000']), RecaudoRecorder::NOT_ALLOWED);
    }

    public function test_the_number_is_taken_on_saving_counting_the_reversal_rows(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 9, movement: '401');

        $this->assertSame(10, $this->record($con, $this->collection(['1000'])));
        $this->assertSame(11, $this->record($con, $this->collection(['1000'])));
        $this->assertSame([['10'], ['11']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab ORDER BY numerotipo'));
    }

    public function test_the_date_may_be_earlier_than_the_last_collection(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE configbasica (restriccion_fechas VARCHAR(1))');
        $con->query("INSERT INTO configbasica VALUES ('S')");

        // El último es del 2026-02-01: se registran al conocer el extracto.
        $this->assertSame(7, $this->record($con, $this->collection(['1000'], date: '2026-01-15')));
    }

    public function test_a_collection_without_voucher_lines_saves_nothing(): void
    {
        $con = $this->database();

        try {
            $this->record($con, $this->collection([]));
            $this->fail('It saved without voucher lines.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteChangeRules::NO_LINES, $e->getMessage());
        }

        $this->assertNothingSaved($con);
    }

    public function test_only_the_accounts_of_the_cost_center_marked_as_credit_side_are_booked(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C9', '250', true);
        $this->conceptAccount($con, 'C9', '260', false, costCenter: '02');

        $this->record($con, $this->collection(['1000']));

        $this->assertSame(['240', '111005'], array_column($this->voucherLines($con), 1));
    }

    public function test_the_cost_centers_are_compared_as_numbers(): void
    {
        $con = $this->database();

        $this->record($con, $this->collection(['1000'], costCenter: '1'));

        // "1" matches the parametrization of "01", and the lines keep the cost center posted.
        $this->assertSame(['1', '1'], array_column($this->voucherLines($con), 3));
    }

    public function test_the_parametrization_is_the_latest_of_the_concept_dated_on_or_before_the_collection(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C9', '241', false, '2026-03-10');
        $this->conceptAccount($con, 'C9', '242', false, '2026-03-11');

        $this->record($con, $this->collection(['1000']));

        // The one dated the same day wins over the older one; the future one is ignored.
        $this->assertSame(['241', '111005'], array_column($this->voucherLines($con), 1));
    }

    public function test_the_latest_parametrization_counts_even_when_it_has_no_account_of_the_cost_center(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C9', '260', false, '2026-01-01', '02');

        $this->assertRefused($con, $this->collection(['1000']), 'El concepto contable C9 del ingreso 99 - Aportes ñandú no tiene cuenta con Débito = N para el centro de costo 01 en esa fecha.');

        $this->assertNothingSaved($con);
    }

    public function test_each_row_of_the_latest_income_version_books_its_own_percentage(): void
    {
        $con = $this->database();
        $this->income($con, '99', 'C9', '100', '2025');
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60' WHERE vigencia = '2026'");
        $this->income($con, '99', 'C8', '40', '2026');
        $this->conceptAccount($con, 'C8', '245', false);

        $this->record($con, $this->collection(['1000']));

        // The 2025 version is ignored; the two rows of 2026 book 60% and 40%.
        $this->assertSame([['240', '0', '600'], ['111005', '600', '0'], ['245', '0', '400'], ['111005', '400', '0']], array_map(fn (array $line): array => [$line[1], $line[6], $line[7]], $this->voucherLines($con)));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_an_income_with_a_part_without_account_for_the_cost_center_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60'");
        $this->income($con, '99', 'C8', '40', '2026');
        $this->conceptAccount($con, 'C8', '245', false, costCenter: '02');

        // La página vieja guardaba solo el 60% en el comprobante.
        $this->assertRefused($con, $this->collection(['1000']), 'El concepto contable C8 del ingreso 99 - Aportes ñandú no tiene cuenta con Débito = N para el centro de costo 01 en esa fecha.');
        $this->assertNothingSaved($con);
    }

    public function test_the_taxpayer_and_the_concept_may_be_blank(): void
    {
        $con = $this->database();

        $this->record($con, $this->collection(['1000'], concept: '', thirdParty: ''));

        $this->assertSame([['', '']], $this->rows($con, 'SELECT concepto, tercero FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_a_failure_after_the_voucher_leaves_nothing_written(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE tesosinidentificar_det');

        try {
            $this->record($con, $this->collection(['1000']));
            $this->fail('It saved with a broken table.');
        } catch (\Throwable) {
        }

        $this->assertSame([['0'], ['0']], [$this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0], $this->rows($con, 'SELECT COUNT(*) FROM tesosinidentificar WHERE id_recaudo = 7')[0]]);
    }

    public function test_a_voucher_already_active_with_the_number_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (7, 27, '2026-03-01', 'OTRO', 0, 0, 0, 0, '1')");

        try {
            $this->record($con, $this->collection(['1000']));
            $this->fail('It saved over an active voucher.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_creating_leaves_an_audit_record_with_what_was_saved(): void
    {
        $con = $this->database();

        $this->record($con, $this->collection(['1000', '500.50']));

        $this->assertSame([['crear', RecaudoRecorder::AUDIT_FUNCTION, '7', '5']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, usuario_id FROM auditoria'));
        $this->assertSame([
            'cabecera' => ['Recaudo|7', 'Fecha|2026-03-10', 'Cuenta bancaria|123-45', 'Concepto|APORTES MARZO', 'Contribuyente|900 - ANA PEREZ', 'Centro de costo|01', 'Valor|1,500.50'],
            'detalle' => ['columnas' => ['Tipo', 'Código', 'Valor'], 'contenido' => [
                'Ingreso|99|1,000.00', 'Ingreso|99|500.50', 'Crédito|240|1,000.00', 'Débito|111005|1,000.00', 'Crédito|240|500.50', 'Débito|111005|500.50',
            ]],
        ], $this->lastAudit($con));
    }

    public function test_editing_rewrites_the_header_the_lines_and_the_voucher(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasnicsp VALUES ('111010', 'AHORROS', 'Auxiliar')");
        $con->query("INSERT INTO tesobancosctas VALUES ('111010', '900', '777-1', 'Ahorros', 'S', '')");
        $this->record($con, $this->collection(['1000']));
        $con->query("UPDATE dominios SET tipo = '2026' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->update($con, 7, new Recaudo('2026-04-02', '111010', '777-1', '900', 'otro concepto', '800', '01', [new RecaudoLine('99', 'Aportes', '300'), new RecaudoLine('99', 'Aportes', '20.5')]));

        // El número, la vigencia, el estado y quién lo creó no cambian.
        $this->assertSame(
            [['7', '0', '2026-04-02', '2025', '900', '777-1', 'OTRO CONCEPTO', '800', '01', '320.5', 'S', '201', 'Jane Doe']],
            $this->rows($con, 'SELECT * FROM tesosinidentificar WHERE id_recaudo = 7'),
        );
        $this->assertSame([['99', '300', 'S', '201'], ['99', '20.5', 'S', '201']], $this->rows($con, 'SELECT ingreso, valor, estado, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 7 ORDER BY id_det'));
        $this->assertSame([['2026-04-02', 'OTRO CONCEPTO', '320.5', '320.5', '1']], $this->rows($con, 'SELECT fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp = 27 AND numerotipo = 7'));
        $this->assertSame([['240', '800', '0', '300'], ['111010', '800', '300', '0'], ['240', '800', '0', '20.5'], ['111010', '800', '20.5', '0']], $this->rows($con, 'SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE numerotipo = 7 ORDER BY id_det'));
        // El otro recaudo queda igual.
        $this->assertSame([['2026-02-01', '1000']], $this->rows($con, 'SELECT fecha, valortotal FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_editing_leaves_an_audit_record_with_only_what_changed(): void
    {
        $con = $this->database();
        $this->record($con, $this->collection(['1000', '50']));

        $this->update($con, 7, $this->collection(['1000', '80'], concept: 'corregido'));

        $this->assertSame([['crear'], ['editar']], $this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'));
        $this->assertSame([
            'cabecera' => ['Recaudo|7', 'Concepto|APORTES MARZO → CORREGIDO', 'Valor|1,050.00 → 1,080.00'],
            'detalle' => ['columnas' => ['Cambio', 'Tipo', 'Código', 'Valor'], 'contenido' => [
                'Eliminada|Ingreso|99|50.00', 'Eliminada|Crédito|240|50.00', 'Eliminada|Débito|111005|50.00',
                'Agregada|Ingreso|99|80.00', 'Agregada|Crédito|240|80.00', 'Agregada|Débito|111005|80.00',
            ]],
        ], $this->lastAudit($con));
    }

    public function test_editing_leaves_the_rows_of_the_other_movements(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-02-01', 'R', values: ['5'], movement: '401');

        $this->update($con, 6, $this->collection(['300']));

        $this->assertSame([['300', '201'], ['5', '401']], $this->rows($con, 'SELECT valortotal, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 6 ORDER BY tipo_mov'));
        $this->assertSame([['300', '201'], ['5', '401']], $this->rows($con, 'SELECT valor, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 6 ORDER BY tipo_mov'));
        // No tenía comprobante: editarlo se lo hace.
        $this->assertSame([['1', '300']], $this->rows($con, 'SELECT estado, total_debito FROM comprobante_cab WHERE numerotipo = 6'));
    }

    public function test_only_a_collection_waiting_to_be_identified_is_edited(): void
    {
        $con = $this->database();
        foreach (['N', 'I', 'R'] as $status) {
            $con->query("UPDATE tesosinidentificar SET estado = '{$status}' WHERE id_recaudo = 6");
            $this->assertNotEdited($con, 6, $this->collection(['300']), RecaudoRecorder::NOT_ACTIVE);
        }
        $this->assertNotEdited($con, 99, $this->collection(['300']), 'El recaudo 99 no existe.');

        // Los hay activos con su ingreso identificado: identificarlos canceló su comprobante.
        $con->query("UPDATE tesosinidentificar SET estado = 'S' WHERE id_recaudo = 6");
        $this->savedIdentification($con, 3, 6);
        $this->assertNotEdited($con, 6, $this->collection(['300']), 'El recaudo 6 ya se identificó con el ingreso 3: anule primero ese ingreso.');

        $con->query("UPDATE tesoidentificar SET estado = 'N'");
        $this->update($con, 6, $this->collection(['300']));
        $this->assertSame([['300']], $this->rows($con, 'SELECT valortotal FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_the_stored_and_the_new_date_must_be_open_to_edit(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-02-15' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertNotEdited($con, 6, $this->collection(['300'], date: '2026-03-10'), RecaudoRecorder::NOT_ALLOWED);

        $con->query("UPDATE dominios SET valor_final = '2026-02-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertNotEdited($con, 6, $this->collection(['300'], date: '2026-01-31'), RecaudoRecorder::NOT_ALLOWED);

        $this->update($con, 6, $this->collection(['300'], date: '2026-02-01'));
        $this->assertSame([['300']], $this->rows($con, 'SELECT valortotal FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_an_edit_the_voucher_store_refuses_changes_nothing(): void
    {
        $con = $this->database();
        $this->record($con, $this->collection(['1000']));
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 1 WHERE numerotipo = 7');
        $con->query('DELETE FROM auditoria');

        try {
            $this->update($con, 7, $this->collection(['300']));
            $this->fail('It changed a voucher in a closed reconciliation.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
        }

        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valor FROM tesosinidentificar_det WHERE id_recaudo = 7'));
        $this->assertSame([], $this->rows($con, 'SELECT id FROM auditoria'));
    }

    public function test_the_preview_gives_the_voucher_that_would_be_saved_without_writing(): void
    {
        $con = $this->database();
        $recorder = new RecaudoRecorder($con, new RecaudoCatalog($con));

        $lines = $recorder->voucherLines($this->collection(['1000']));

        $this->assertNothingSaved($con);
        $this->record($con, $this->collection(['1000']));
        $this->assertEquals(
            array_map(static fn (array $row): array => [$row[1], $row[4], (float) $row[6], (float) $row[7]], $this->voucherLines($con)),
            array_map(static fn (ComprobanteLine $line): array => [$line->account, $line->detail, (float) $line->debit, (float) $line->credit], $lines),
        );
        $this->assertSame([], $recorder->voucherLines($this->collection([])));
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 6, '2026-02-01');

        return $con;
    }

    /**
     * @param  list<string>  $values
     */
    private function collection(array $values, string $date = '2026-03-10', string $concept = 'aportes marzo', string $thirdParty = '900', string $costCenter = '01'): Recaudo
    {
        return new Recaudo(
            $date,
            '111005',
            '123-45',
            '800',
            $concept,
            $thirdParty,
            $costCenter,
            array_map(fn (string $value): RecaudoLine => new RecaudoLine('99', 'Aportes ñandú', $value), $values),
        );
    }

    private function record(mysqli $con, Recaudo $collection): int
    {
        return (new RecaudoRecorder($con, new RecaudoCatalog($con)))->create($collection, $this->guard($con), $this->context(), 'Jane Doe');
    }

    private function update(mysqli $con, int $number, Recaudo $collection): void
    {
        (new RecaudoRecorder($con, new RecaudoCatalog($con)))->update($number, $collection, $this->guard($con), $this->context());
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-23 10:00:00');
    }

    private function assertNotEdited(mysqli $con, int $number, Recaudo $collection, string $message): void
    {
        $everything = 'SELECT * FROM tesosinidentificar ORDER BY id_recaudo, tipo_mov';
        $before = $this->rows($con, $everything);
        try {
            $this->update($con, $number, $collection);
            $this->fail('It edited a collection it should have refused.');
        } catch (InvalidRecaudo $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame($before, $this->rows($con, $everything));
        $this->assertSame([], $this->rows($con, 'SELECT id FROM auditoria'));
    }

    /**
     * @return array<string, mixed>
     */
    private function lastAudit(mysqli $con): array
    {
        return json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0], true, flags: JSON_THROW_ON_ERROR);
    }

    private function assertRefused(mysqli $con, Recaudo $collection, string $message): void
    {
        try {
            $this->record($con, $collection);
            $this->fail('It saved a collection it should have refused.');
        } catch (InvalidRecaudo $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function assertUnparametrized(mysqli $con, string $reason): void
    {
        try {
            $this->record($con, $this->collection(['1000']));
            $this->fail('It saved an income that is not parametrized.');
        } catch (InvalidRecaudo $e) {
            $this->assertStringContainsString('El ingreso 99 - INGRESOS POR CLASIFICAR está mal parametrizado', $e->getMessage());
            $this->assertStringContainsString($reason, $e->getMessage());
        }

        $this->assertNothingSaved($con);
    }

    private function assertNothingSaved(mysqli $con): void
    {
        $this->assertSame(
            [['0'], ['0'], ['0']],
            [$this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0], $this->rows($con, 'SELECT COUNT(*) FROM tesosinidentificar WHERE id_recaudo = 7')[0], $this->rows($con, 'SELECT COUNT(*) FROM tesosinidentificar_det WHERE id_recaudo = 7')[0]],
        );
    }

    /**
     * @return list<list<string>>
     */
    private function voucherLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia FROM comprobante_det ORDER BY id_det');
    }
}
