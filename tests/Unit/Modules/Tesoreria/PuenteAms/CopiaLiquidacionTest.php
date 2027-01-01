<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsRequest;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;
use Tests\Unit\RunsMigration;

/**
 * The copy of a property tax document: what is written, what stays, and what
 * each state reaches.
 */
final class CopiaLiquidacionTest extends TestCase
{
    use CashReceiptTables;
    use FakesAmsAnswers;
    use RunsMigration;

    public function test_a_document_is_written_whole(): void
    {
        $con = $this->database();

        (new CopiaLiquidacion($con))->write($this->sent());

        $this->assertSame(
            [['1201', '010000010001000', '2026-12-30', '2026', '900000001', '5.5', '270000', '199000', '0', '31500', '28000', '25000', '0', '3000', '16000', 'Años Liquidados: 2025 2026', 'S', '001', '001', 'invoice', '01JGF0000000000000000000NV', '']],
            $this->rows($con, 'SELECT idpredial, codigocatastral, fecha, vigencia, tercero, tasapredial, totaliquida, totalpredial, totalbomb, totalmedio, totalinteres, intpredial, intbomb, intmedio, totaldescuentos, concepto, estado, ord, tot, ams_document_type, ams_document_id, ams_revision FROM tesoliquidapredial'),
        );
        $this->assertSame([
            ['2025', '20000000', '5.5', '100000', '25000', '0', '0', '15000', '3000', '0', '138000', 'S'],
            ['2026', '20000000', '5.5', '99000', '0', '0', '0', '16500', '0', '11000', '132000', 'S'],
        ], $this->rows($con, 'SELECT vigliquidada, avaluo, tasav, predial, intpredial, bomberil, intbomb, medioambiente, intmedioambiente, descuentos, totaliquidavig, estado FROM tesoliquidapredial_det ORDER BY vigliquidada'));
        $this->assertSame([
            ['010000010001000', '2025', '5000', '0', '0', '0', '0', 'S', 'AMS'],
            ['010000010001000', '2026', '0', '0', '0', '4500', '12000', 'S', 'AMS'],
        ], $this->rows($con, 'SELECT cod_catastral, vigencia, descuentointpredial, descuentointbomberil, descuentointambiental, val_alumbrado, cobro_papeleria, estado, user FROM tesoliquidapredial_desc ORDER BY vigencia'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT ABS(TIMESTAMPDIFF(SECOND, ams_synced_at, NOW())) < 10 FROM tesoliquidapredial'));
    }

    /** The answer to the cash desk does not carry them, and it is not a revision. */
    public function test_what_the_answer_does_not_say_stays(): void
    {
        $con = $this->database();
        $copy = new CopiaLiquidacion($con);
        $copy->write($this->sent(['user' => 'ana', 'moratorium_rate' => '2.1', 'incentive_discount_rate' => '10']));
        $con->query("UPDATE tesoliquidapredial SET ams_revision = 7, ams_synced_at = '2026-01-01', tercero = 'viejo', totaliquida = 1");

        $copy->write(DocumentoPredial::fromAnswer(self::contractExample('document')['answers'][0]['body']));

        $this->assertSame(
            [['7', '01JGF0000000000000000000NV', '2.1', '10', '5.5', '900000001', '270000', '0']],
            $this->rows($con, "SELECT ams_revision, ams_document_id, tasamora, descuento, tasapredial, tercero, totaliquida, ams_synced_at < '2026-01-02' FROM tesoliquidapredial"),
        );
        $this->assertSame([['ana', '2']], $this->rows($con, 'SELECT user, COUNT(*) FROM tesoliquidapredial_desc GROUP BY user'));
    }

    public function test_a_copy_that_was_wrongly_closed_is_opened_with_its_years(): void
    {
        $con = $this->database();
        $copy = new CopiaLiquidacion($con);
        $copy->write($this->sent());
        $copy->mark(1201, 'P');
        $this->assertSame([['2025', 'S'], ['2026', 'S'], ['2027', 'N']], $this->paidYears($con));

        $copy->write($this->sent());

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
        $this->assertSame([['2025', 'N'], ['2026', 'N'], ['2027', 'N']], $this->paidYears($con));
    }

    public function test_what_each_state_reaches(): void
    {
        $con = $this->database();
        $copy = new CopiaLiquidacion($con);
        $copy->write($this->sent());
        $states = fn (): array => $this->rows($con, 'SELECT (SELECT estado FROM tesoliquidapredial), (SELECT GROUP_CONCAT(DISTINCT estado) FROM tesoliquidapredial_det), (SELECT GROUP_CONCAT(DISTINCT estado) FROM tesoliquidapredial_desc)')[0];

        $this->assertTrue($copy->mark(1201, 'P'));
        $this->assertSame(['P', 'S', 'S'], $states());
        $this->assertTrue($copy->mark(1201, 'N'));
        $this->assertSame(['N', 'N', 'N'], $states());
        $this->assertSame([['2025', 'N'], ['2026', 'N'], ['2027', 'N']], $this->paidYears($con));

        // A year paid with another document is not touched by one that never was.
        $con->query("UPDATE tesoprediosavaluos SET pago = 'S'");
        $this->assertTrue($copy->mark(1201, 'S'));
        $this->assertSame(['S', 'S', 'S'], $states());
        $this->assertSame([['2025', 'S'], ['2026', 'S'], ['2027', 'S']], $this->paidYears($con));

        $this->assertFalse($copy->mark(99, 'P'));
    }

    /** An agreement payment and a document may have the same number. */
    public function test_a_document_is_collected_by_its_own_active_receipt_only(): void
    {
        $con = $this->database();
        $copy = new CopiaLiquidacion($con);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 1, 'id_recaudo' => 1201, 'tipo' => '1', 'estado' => 'N']);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 2, 'id_recaudo' => 1201, 'tipo' => '3', 'estado' => 'S']);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 3, 'id_recaudo' => 1201, 'tipo' => '1', 'estado' => 'S', 'origen_tipo' => OrigenRecibo::AGREEMENT_PAYMENT, 'origen_id' => '1201']);
        $this->assertFalse($copy->isCollected(1201));
        $this->insert($con, 'tesoabono', ['id_abono' => 40, 'tipomovimiento' => '201', 'recibo' => 3, 'cierre' => 1201]);
        $this->assertTrue($copy->isCollected(1201), 'An agreement payment of the desk collects its invoice.');
        $con->query('UPDATE tesoabono SET cierre = 1202');
        $this->assertFalse($copy->isCollected(1201), 'It collected another one.');
        $con->query('DELETE FROM tesoabono');

        foreach ([OrigenRecibo::INVOICE, OrigenRecibo::ELECTRONIC_PAYMENT] as $number => $origin) {
            $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 10 + $number, 'id_recaudo' => 1201, 'tipo' => '1', 'estado' => 'S', 'origen_tipo' => $origin]);
            $this->assertTrue($copy->isCollected(1201));
            $con->query('DELETE FROM tesoreciboscaja WHERE id_recibos >= 10');
        }
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 4, 'id_recaudo' => 1201, 'tipo' => '1', 'estado' => 'S']);
        $this->assertTrue($copy->isCollected(1201), 'One from before the origin.');
    }

    public function test_the_migrations_add_what_the_code_adds_by_itself(): void
    {
        $con = $this->database();
        $columns = fn (): array => array_column($this->rows($con, 'SHOW COLUMNS FROM tesoliquidapredial'), 1, 0);
        $before = $columns();
        $con->query('ALTER TABLE tesoliquidapredial DROP COLUMN ams_revision, DROP COLUMN ams_document_type, DROP COLUMN ams_document_id, DROP COLUMN ams_synced_at, DROP COLUMN ams_huella, DROP COLUMN ams_estado');
        $dropped = $columns();

        $this->migrate($con, '2026_12_31_000187_add_ams_to_tesoliquidapredial');
        $this->assertSame($before, $columns());
        $con->query('ALTER TABLE tesoliquidapredial DROP COLUMN ams_revision, DROP COLUMN ams_document_type, DROP COLUMN ams_document_id, DROP COLUMN ams_synced_at, DROP COLUMN ams_huella, DROP COLUMN ams_estado');
        $this->assertSame($dropped, $columns());
        (new CopiaLiquidacion($con))->ensureColumns();
        $this->assertSame($before, $columns());

        $this->migrate($con, '2026_12_31_000186_create_ams_salidas');
        (new SalidasRepository($con))->createTable();
        $this->assertSame(['pending' => 0, 'failed' => 0, 'oldest_at' => null], (new SalidasRepository($con))->backlog());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function sent(array $overrides = []): DocumentoPredial
    {
        return DocumentoPredial::fromSync(new AmsRequest([...self::contractExample('invoice_sync')['request'], ...$overrides]));
    }

    /**
     * @return list<list<string>>
     */
    private function paidYears(mysqli $con): array
    {
        return $this->rows($con, "SELECT vigencia, pago FROM tesoprediosavaluos WHERE codigocatastral = '010000010001000' ORDER BY vigencia");
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        foreach (['2025', '2026', '2027'] as $year) {
            $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '010000010001000', 'vigencia' => $year, 'pago' => 'N']);
        }

        return $con;
    }
}
