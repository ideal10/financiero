<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\PuenteAms\RegistroContable;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;

/**
 * `tesoreciboscaja.origen_tipo` and `origen_id`: the migration puts them where
 * a registry proves them, and the columns are added on demand before it runs.
 */
final class OrigenReciboTest extends TestCase
{
    use CashReceiptTables;
    use RunsMigration;

    private const string MIGRATION = '2026_12_31_000185_add_origen_to_tesoreciboscaja';

    public function test_the_migration_gives_an_origin_to_the_receipts_a_registry_names(): void
    {
        $con = $this->cashReceiptDatabase();
        $con->query('ALTER TABLE tesoreciboscaja DROP COLUMN origen_tipo, DROP COLUMN origen_id');
        $con->query('CREATE TABLE tesoabono (id_abono INT, tipomovimiento VARCHAR(3), recibo INT)');
        $con->query("INSERT INTO tesoabono VALUES (70, '201', 9), (71, '401', 10)");
        $con->query(RegistroContable::CREATE_TABLE);
        foreach ([
            ['electronic_payment', '01JGF0000000000000000000EP', '{"id_recibos":1}'],
            ['ica_electronic_payment', '01JGF0000000000000000000EI:50:2', '{"id_recibos":2}'],
            ['agreement_payment', '31', '{"id_recibos":[3, 1234567]}'],
            ['agreement_payment', '32', '{"tipo_comp":34,"numerotipo":6,"id_recibos":[]}'],
            ['payment_slip', '01JGF0000000000000000000PS', '{"tipo_comp":5,"numerotipo":4}'],
            // A voucher of another type with a receipt's number, and a reversal without booking.
            ['declaration', '01JGF0000000000000000000DC', '{"tipo_comp":3,"numerotipo":6}'],
            ['electronic_payment', '01JGF0000000000000000000RV', null],
        ] as [$type, $document, $reference]) {
            $con->execute_query('INSERT INTO ams_registro_contable (tipo_documento, documento, ciclo, referencia, creado_en) VALUES (?, ?, 0, ?, NOW())', [$type, $document, $reference]);
        }
        foreach ([1 => '1', 2 => '2', 3 => '1', 4 => '2', 6 => '1', 1234567 => '1'] as $number => $type) {
            $this->insert($con, 'tesoreciboscaja', ['id_recibos' => $number, 'tipo' => $type, 'usuario' => 'AMS']);
        }
        foreach ([9, 10, 11] as $number) {
            $this->insert($con, 'tesoreciboscaja', ['id_recibos' => $number, 'tipo' => '1', 'usuario' => 'ANA']);
        }

        $expected = [
            ['1', 'electronic_payment', '01JGF0000000000000000000EP'],
            ['2', 'electronic_payment', '01JGF0000000000000000000EI'],
            ['3', 'agreement_payment', '31'],
            ['4', 'ica_slip', '01JGF0000000000000000000PS'],
            ['6', '', ''],
            ['9', 'agreement_payment', '70'],
            ['10', '', ''],
            ['11', '', ''],
            ['1234567', 'agreement_payment', '31'],
        ];
        $rows = 'SELECT CAST(id_recibos AS UNSIGNED), origen_tipo, origen_id FROM tesoreciboscaja ORDER BY id_recibos';
        $this->migrate($con, self::MIGRATION);
        $this->assertSame($expected, $this->rows($con, $rows));

        $this->migrate($con, self::MIGRATION);
        $this->assertSame($expected, $this->rows($con, $rows), 'Running it again changes nothing.');
    }

    public function test_the_columns_are_added_once_and_the_receipt_says_what_it_collected(): void
    {
        $con = $this->cashReceiptDatabase();
        $con->query('ALTER TABLE tesoreciboscaja DROP COLUMN origen_tipo');
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 8]);

        OrigenRecibo::ensureColumns($con);
        OrigenRecibo::ensureColumns($con);

        $this->assertNull(OrigenRecibo::of($con, 8));
        (new OrigenRecibo(OrigenRecibo::AUTHORIZED_INVOICE, '1204'))->save($con, 8);
        $this->assertEquals(new OrigenRecibo(OrigenRecibo::AUTHORIZED_INVOICE, '1204'), OrigenRecibo::of($con, 8));
        $this->assertNull(OrigenRecibo::of($con, 9));
    }
}
