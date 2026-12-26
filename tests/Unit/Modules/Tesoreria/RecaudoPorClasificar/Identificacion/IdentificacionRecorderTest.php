<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionLine;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\InvalidIdentificacion;
use mysqli;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\CollectionTables;

/**
 * The recorder writes what teso-identificar.php wrote, except the fixes its
 * docblock lists; each kept quirk has its own test so a later fix is a
 * deliberate change.
 */
final class IdentificacionRecorderTest extends TestCase
{
    use CollectionTables;

    public function test_it_saves_the_identification_its_lines_its_voucher_and_marks_the_collection(): void
    {
        $con = $this->database();

        $number = $this->record($con, $this->identification(concept: 'identifica abril'));

        $this->assertSame(1, $number);
        $this->assertSame(
            [['1', '6', '2026-04-01', '2025', '800', '123-45', 'IDENTIFICA ABRIL', '900', '01', '1000', 'S', '201']],
            $this->rows($con, 'SELECT id, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov FROM tesoidentificar'),
        );
        $this->assertSame([['1', '1', '99', '1000', 'S', '201']], $this->rows($con, 'SELECT id, id_identificar, ingreso, valor, estado, tipo_mov FROM tesoidentificar_det'));
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
        // The voucher is type 35 with the identification's number, and its header carries the sums of its lines.
        $this->assertSame(
            [['1', '35', '2026-04-01', 'IDENTIFICA ABRIL', '0', '1000', '1000', '0', '1']],
            $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'),
        );
        // The concept account is debited and the bank account credited: the opposite of the collection's own voucher.
        $this->assertSame([
            ['35 1', '240', '900', '01', 'Ingreso por Identificar INGRESOS POR CLASIFICAR', '', '1000', '0', '1', '2026'],
            ['35 1', '111005', '900', '01', 'Ingreso por Identificar INGRESOS POR CLASIFICAR', '', '0', '1000', '1', '2026'],
        ], $this->voucherLines($con));
    }

    public function test_the_voucher_takes_the_number_the_identification_gets(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 3, 4);
        $this->savedIdentification($con, 9, 5);
        $con->query('DELETE FROM tesoidentificar_det WHERE id_identificar = 9');
        $con->query('DELETE FROM tesoidentificar WHERE id = 9');

        $number = $this->record($con, $this->identification());

        // Antes el comprobante tomaba el mayor más uno (4) y el ingreso el siguiente de la tabla (10).
        $this->assertSame(10, $number);
        $this->assertSame([['10']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab WHERE tipo_comp = 35'));
        $this->assertSame([['10']], $this->rows($con, "SELECT id FROM tesoidentificar WHERE idcomp = 6 AND estado = 'S'"));
        $this->assertSame([['10']], $this->rows($con, 'SELECT id_identificar FROM tesoidentificar_det WHERE id > 1'));
    }

    public function test_only_the_date_and_the_concept_come_from_the_form_and_every_line_of_the_collection_is_identified(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-02-02', 'R', 'REVERSION', '800', ['500'], '401');

        $this->record($con, $this->identification());

        // The taxpayer is that of the collection's last row, and its reversal line (movement 401) is identified too, as a line of the creation movement.
        $this->assertSame([['800', '1500']], $this->rows($con, 'SELECT tercero, valortotal FROM tesoidentificar'));
        $this->assertSame([['1000', '201'], ['500', '201']], $this->rows($con, 'SELECT valor, tipo_mov FROM tesoidentificar_det'));
        $this->assertSame(['800', '800', '800', '800'], array_column($this->voucherLines($con), 2));
        // Solo la fila que estaba por clasificar pasa a identificada; la de la reversión queda como estaba.
        $this->assertSame([['I', '201'], ['R', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 6 ORDER BY tipo_mov'));
        // Their lines keep the status they had.
        $this->assertSame([['S', '201'], ['R', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 6 ORDER BY tipo_mov'));
    }

    public function test_the_cost_center_is_the_collections(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET cc = '1' WHERE id_recaudo = 6");

        $this->record($con, $this->identification());

        // "1" finds the parametrization of "01" (the cost centers are compared as numbers) and is kept as it is.
        $this->assertSame([['1']], $this->rows($con, 'SELECT cc FROM tesoidentificar'));
        $this->assertSame(['1', '1'], array_column($this->voucherLines($con), 3));
    }

    public function test_the_fiscal_year_is_the_users_and_the_total_is_the_sum_of_the_lines(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '50'");
        $this->income($con, '99', '57', '50', '2026');
        $this->savedCollection($con, 7, '2024-02-02', values: ['1000', '500.50']);

        $this->record($con, $this->identification(collection: 7, date: '2024-04-01'));

        // The header takes the user's year (2025), not the date's, and the lines' sum, not the 50% + 50% the voucher books.
        $this->assertSame([['2025', '1500.5']], $this->rows($con, 'SELECT vigencia, valortotal FROM tesoidentificar'));
        $this->assertSame([['1000'], ['500.5']], $this->rows($con, 'SELECT valor FROM tesoidentificar_det ORDER BY id'));
        $this->assertSame(
            [['500', '0'], ['0', '500'], ['500', '0'], ['0', '500'], ['250.25', '0'], ['0', '250.25'], ['250.25', '0'], ['0', '250.25']],
            array_map(fn (array $line): array => [$line[6], $line[7]], $this->voucherLines($con)),
        );
    }

    public function test_the_bank_of_the_header_is_the_holders_nit_and_the_credit_goes_to_the_accounting_account(): void
    {
        $con = $this->database();

        $this->record($con, $this->identification());

        $this->assertSame([['800', '123-45']], $this->rows($con, 'SELECT banco, ncuentaban FROM tesoidentificar'));
        $this->assertSame(['240', '111005'], array_column($this->voucherLines($con), 1));
        $this->assertSame([['1000', '0'], ['0', '1000']], array_map(fn (array $line): array => [$line[6], $line[7]], $this->voucherLines($con)));
    }

    public function test_the_concept_is_upper_cased_without_touching_accents(): void
    {
        $con = $this->database();

        $this->record($con, $this->identification(concept: 'aportes de niño'));

        $this->assertSame([['APORTES DE NIñO']], $this->rows($con, 'SELECT concepto FROM tesoidentificar'));
        $this->assertSame([['APORTES DE NIñO']], $this->rows($con, 'SELECT concepto FROM comprobante_cab'));
    }

    public function test_only_the_accounts_of_the_cost_center_marked_as_credit_side_are_booked(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, '57', '250', true);
        $this->conceptAccount($con, '57', '260', false, costCenter: '02');

        $this->record($con, $this->identification());

        $this->assertSame(['240', '111005'], array_column($this->voucherLines($con), 1));
    }

    public function test_the_parametrization_is_in_force_from_its_own_date(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, '57', '241', false, '2026-03-10');
        $this->conceptAccount($con, '57', '242', false, '2026-04-01');
        $this->conceptAccount($con, '57', '243', false, '2026-04-02');

        $this->record($con, $this->identification(date: '2026-04-01'));

        $this->assertSame(['242', '111005'], array_column($this->voucherLines($con), 1));
    }

    public function test_a_parametrization_without_an_account_is_not_the_latest(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, '57', '', false, '2026-03-01');

        $this->record($con, $this->identification());

        $this->assertSame(['240', '111005'], array_column($this->voucherLines($con), 1));
    }

    public function test_the_latest_parametrization_counts_even_when_it_has_no_account_of_the_cost_center(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, '57', '260', false, '2026-01-01', '02');

        $this->assertNoLines($con, $this->identification());
    }

    public function test_an_income_with_a_concept_that_has_no_account_on_the_date_is_refused_instead_of_keeping_the_previous_date(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60'");
        $this->income($con, '99', '58', '40', '2026');
        // The legacy screen carried the date of concept 57 over to 58 and booked a blank account for it.
        $this->conceptAccount($con, '58', '', false, '2022-01-01');

        $this->assertUnparametrized($con, $this->identification(), 'El concepto 58 no existe o no tiene cuenta contable activa con Débito = N');
    }

    public function test_an_income_whose_concept_has_no_account_dated_before_the_identification_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE conceptoscontables_det SET fechainicial = '2026-05-01'");

        $this->assertUnparametrized($con, $this->identification(), 'El concepto 57 no existe o no tiene cuenta contable activa con Débito = N');
    }

    public function test_an_income_whose_percentages_do_not_add_up_to_100_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60'");

        $this->assertUnparametrized($con, $this->identification(), 'Los porcentajes suman 60 y deben sumar 100.');
    }

    public function test_each_row_of_the_latest_income_version_books_its_own_percentage(): void
    {
        $con = $this->database();
        $this->income($con, '99', '57', '100', '2025');
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60' WHERE vigencia = '2026'");
        $this->income($con, '99', '58', '40', '2026');
        $this->conceptAccount($con, '58', '245', false);

        $this->record($con, $this->identification());

        // The 2025 version is ignored; the two rows of 2026 book 60% and 40%.
        $this->assertSame([['240', '600', '0'], ['111005', '0', '600'], ['245', '400', '0'], ['111005', '0', '400']], array_map(fn (array $line): array => [$line[1], $line[6], $line[7]], $this->voucherLines($con)));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesoidentificar'));
    }

    public function test_a_concept_code_written_with_a_leading_zero_is_refused_as_unknown(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET concepto = '057'");

        // The legacy screen compared it as a number and found the parametrization of "57"; the parametrization must name the concept as it is.
        $this->assertUnparametrized($con, $this->identification(), 'El concepto 057 no existe');
    }

    public function test_a_concept_code_that_is_not_a_number_books_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos_det SET concepto = 'C9'");
        $con->query("UPDATE conceptoscontables_det SET codigo = 'C9'");

        // The legacy query wrote it without quotes: an unknown column, so no lines.
        $this->assertNoLines($con, $this->identification());
    }

    public function test_the_lines_are_described_with_the_name_of_the_income_upper_cased_even_when_it_has_none(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoingresos SET estado = 'N'");

        $this->record($con, $this->identification());

        $this->assertSame(['Ingreso por Identificar ', 'Ingreso por Identificar '], array_column($this->voucherLines($con), 4));
    }

    public function test_a_user_without_permission_for_the_date_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-05-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        // There is no check of its own: the voucher store refuses the date.
        try {
            $this->record($con, $this->identification());
            $this->fail('It saved on a locked date.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(WriteGuard::CLOSED_PERIOD, $e->getMessage());
        }

        $this->assertNothingSaved($con);
    }

    public function test_a_user_without_a_lock_row_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->expectException(InvalidComprobanteWrite::class);
        try {
            $this->record($con, $this->identification());
        } finally {
            $this->assertNothingSaved($con);
        }
    }

    public function test_an_identification_without_voucher_lines_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM conceptoscontables_det WHERE debito = 'N'");

        $this->assertUnparametrized($con, $this->identification(), 'no tiene cuenta contable activa con Débito = N');
    }

    public function test_a_collection_that_is_no_longer_waiting_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET estado = 'N' WHERE id_recaudo = 6");

        $this->assertRefused($con, $this->identification(), IdentificacionRecorder::NOT_PENDING);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesoidentificar), (SELECT COUNT(*) FROM comprobante_cab)'));
    }

    public function test_a_collection_with_an_active_identification_is_not_identified_again(): void
    {
        $con = $this->database();
        $this->record($con, $this->identification());

        $this->assertRefused($con, $this->identification(), 'El recaudo 6 ya se identificó con el ingreso 1.');
        // Tampoco cuando el recaudo quedó por clasificar, como hay varios en producción.
        $con->query("UPDATE tesosinidentificar SET estado = 'S' WHERE id_recaudo = 6");
        $this->assertRefused($con, $this->identification(), 'El recaudo 6 ya se identificó con el ingreso 1.');
        $con->query("UPDATE tesoidentificar SET estado = 'N'");

        $this->assertSame(2, $this->record($con, $this->identification()));
    }

    public function test_the_audit_tells_what_was_saved(): void
    {
        $con = $this->database();

        $this->record($con, $this->identification(concept: 'aporte'), new AuditContext(4, 77, 3, '10.0.0.1', '2026-04-01 08:00:00'));

        $this->assertSame([['4', '77', '3', 'crear', IdentificacionRecorder::AUDIT_FUNCTION, '1']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->rows($con, 'SELECT detalle FROM auditoria')[0][0];
        foreach (['APORTE', '900 - ANA PEREZ', '123-45 - BANCO AGRARIO', '1,000.00', 'INGRESOS POR CLASIFICAR'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    public function test_a_date_before_the_collections_is_refused_but_the_same_day_is_not(): void
    {
        $con = $this->database();

        $this->assertRefused($con, $this->identification(date: '2026-01-31'), IdentificacionRecorder::TOO_EARLY);

        $this->assertSame(1, $this->record($con, $this->identification(date: '2026-02-01')));
    }

    public function test_a_collection_that_does_not_exist_is_refused(): void
    {
        $con = $this->database();

        $this->assertRefused($con, $this->identification(collection: 99), IdentificacionRecorder::COLLECTION_MISSING);
    }

    public function test_a_collection_whose_bank_account_is_not_an_active_one_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesobancosctas SET estado = 'N'");

        // The legacy screen showed no bank name and asked for the missing data.
        $this->assertRefused($con, $this->identification(), Identificacion::MISSING_DATA);
        $this->assertNothingSaved($con);
    }

    public function test_a_bank_holder_without_a_name_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE terceros SET razonsocial = '' WHERE cedulanit = '800'");

        $this->assertRefused($con, $this->identification(), Identificacion::MISSING_DATA);
    }

    public function test_a_failure_after_the_voucher_leaves_nothing_written(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE tesoidentificar_det');

        try {
            $this->record($con, $this->identification());
            $this->fail('It saved with a broken table.');
        } catch (\Throwable) {
        }

        $this->assertSame([['0'], ['0'], ['S']], [
            $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0],
            $this->rows($con, 'SELECT COUNT(*) FROM tesoidentificar')[0],
            $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6')[0],
        ]);
    }

    public function test_a_voucher_already_active_with_the_number_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 35, '2026-03-01', 'OTRO', 0, 0, 0, 0, '1')");

        try {
            $this->record($con, $this->identification());
            $this->fail('It saved over an active voucher.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoidentificar'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_the_voucher_lines_can_be_rebuilt_from_what_a_stored_identification_keeps(): void
    {
        $con = $this->database();
        $method = new ReflectionMethod(IdentificacionRecorder::class, 'voucherLines');

        $lines = $method->invoke(
            new IdentificacionRecorder($con, new IdentificacionRepository($con)),
            6,
            '2026-04-01',
            'IDENTIFICADO',
            '01',
            [new IdentificacionLine('99', 'Aportes ñandú', '1000')],
        );

        $this->assertSame(
            [['240', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '1000', '0'], ['111005', '900', '01', 'Ingreso por Identificar APORTES ñANDú', '0', '1000']],
            array_map(fn ($line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit], $lines),
        );
        $this->assertSame([], $method->invoke(new IdentificacionRecorder($con, new IdentificacionRepository($con)), 99, '2026-04-01', 'X', '01', [new IdentificacionLine('99', 'A', '1')]));
    }

    public function test_the_preview_is_the_voucher_that_is_saved_and_writes_nothing(): void
    {
        $con = $this->database();
        $recorder = new IdentificacionRecorder($con, new IdentificacionRepository($con));

        $lines = $recorder->preview(Identificacion::draft(['recaudo' => '6', 'fecha' => '2026-04-01']));

        $this->assertNothingSaved($con);
        $this->record($con, $this->identification());
        $this->assertSame(
            array_map(static fn (array $line): array => [$line[1], $line[2], $line[3], $line[4], $line[6], $line[7]], $this->voucherLines($con)),
            array_map(static fn ($line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit], $lines),
        );
    }

    public function test_the_preview_is_refused_for_what_would_not_be_saved(): void
    {
        $con = $this->database();
        $recorder = new IdentificacionRecorder($con, new IdentificacionRepository($con));

        foreach ([['6', '2026-01-31', IdentificacionRecorder::TOO_EARLY], ['99', '2026-04-01', IdentificacionRecorder::COLLECTION_MISSING], ['6', '2026-02-30', Identificacion::MISSING_DATA]] as [$collection, $date, $message]) {
            try {
                $recorder->preview(Identificacion::draft(['recaudo' => $collection, 'fecha' => $date]));
                $this->fail('Mostró un asiento que no se puede guardar.');
            } catch (InvalidIdentificacion $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->numericConcept($con);
        $this->savedCollection($con, 6, '2026-02-01');

        return $con;
    }

    private function identification(int $collection = 6, string $date = '2026-04-01', string $concept = 'identificado'): Identificacion
    {
        return new Identificacion($collection, $date, $concept);
    }

    private function record(mysqli $con, Identificacion $identification, ?AuditContext $audit = null): int
    {
        return (new IdentificacionRecorder($con, new IdentificacionRepository($con)))->record($identification, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), $audit);
    }

    private function assertRefused(mysqli $con, Identificacion $identification, string $message): void
    {
        try {
            $this->record($con, $identification);
            $this->fail('It saved an identification it should have refused.');
        } catch (InvalidIdentificacion $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function assertNoLines(mysqli $con, Identificacion $identification): void
    {
        try {
            $this->record($con, $identification);
            $this->fail('It saved without voucher lines.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteChangeRules::NO_LINES, $e->getMessage());
        }

        $this->assertNothingSaved($con);
    }

    private function assertUnparametrized(mysqli $con, Identificacion $identification, string $message): void
    {
        try {
            $this->record($con, $identification);
            $this->fail('It saved an income that is not parametrized.');
        } catch (InvalidIdentificacion $e) {
            $this->assertStringContainsString('está mal parametrizado', $e->getMessage());
            $this->assertStringContainsString($message, $e->getMessage());
        }

        $this->assertNothingSaved($con);
    }

    private function assertNothingSaved(mysqli $con): void
    {
        $this->assertSame(
            [['0'], ['0'], ['0'], ['S']],
            [
                $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0],
                $this->rows($con, 'SELECT COUNT(*) FROM tesoidentificar')[0],
                $this->rows($con, 'SELECT COUNT(*) FROM tesoidentificar_det')[0],
                $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6')[0],
            ],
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
