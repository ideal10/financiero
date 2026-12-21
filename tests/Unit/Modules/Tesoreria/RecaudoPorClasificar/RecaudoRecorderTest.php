<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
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

    public function test_a_number_already_taken_is_refused_even_by_a_reversal_row(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 7, movement: '401');

        $this->assertRefused($con, $this->collection(['1000']), RecaudoRecorder::NUMBER_TAKEN);

        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_the_permission_is_checked_before_the_number(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 7);
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, $this->collection(['1000']), RecaudoRecorder::NOT_ALLOWED);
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

        try {
            $this->record($con, $this->collection(['1000']));
            $this->fail('It booked an older parametrization.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteChangeRules::NO_LINES, $e->getMessage());
        }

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
            7,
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
        return (new RecaudoRecorder($con, new RecaudoCatalog($con)))->record($collection, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), 'Jane Doe');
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
