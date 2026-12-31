<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;

/**
 * Anular desde Ver hace lo mismo que teso-anularecibocaja.php, salvo que
 * rechaza los recibos de abonos a acuerdos y los que ya no están activos,
 * conserva los valores del comprobante y queda en la auditoría.
 */
final class ReciboCajaAnnulmentTest extends TestCase
{
    use AnnulmentTables;
    use FakesAmsAnswers;

    /** The user the closed-period check lets change documents from 2026-01-01. */
    private const string USER = '1010';

    public function test_a_property_tax_receipt_is_voided_reopened_locally_and_reversed_in_ams(): void
    {
        $con = $this->database();
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');

        $this->assertSame('aviso a AMS enviado', $this->annulment($con)->annul(10, self::USER, $this->audit()));

        $this->assertSame(['POST /payment-receipt-reversals'], $this->amsPaths());
        $this->assertSame(['receipt_key' => 'fin:receipt:10:0', 'receipt_number' => 10, 'document_type' => 'invoice', 'consecutive' => 31, 'reversed_on' => '2026-12-25'], $this->amsBody(0));
        $this->assertSame([['1700', '1700', '0']], $this->rows($con, "SELECT total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp = 5 AND numerotipo = 10"));
        $this->assertSame([['1700', '0', '0']], $this->rows($con, "SELECT valdebito, valcredito, estado FROM comprobante_det WHERE id_comp = '5 10'"));
        $this->assertSame([['1']], $this->rows($con, "SELECT estado FROM comprobante_det WHERE id_comp = '5 11'"));
        $this->assertSame([['1700', '1700', '1']], $this->rows($con, 'SELECT total_debito, total_credito, estado FROM comprobante_cab WHERE numerotipo = 11'), 'Other vouchers are untouched.');
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
        $this->assertSame('N,N', $this->value($con, "SELECT GROUP_CONCAT(pago ORDER BY vigencia) FROM tesoprediosavaluos WHERE codigocatastral = '01020003'"));
        $this->assertSame('N', $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 10'));
        // As on the legacy screen, the budget of the receipt is left as it was.
        $this->assertSame('1', $this->value($con, 'SELECT COUNT(*) FROM pptorecibocajappto WHERE idrecibo = 10'));
    }

    public function test_industry_and_commerce_and_other_collection_receipts_reopen_their_settlement_without_ams(): void
    {
        $con = $this->database();
        $annulment = $this->annulment($con);

        $annulment->annul(11, self::USER, $this->audit());
        $annulment->annul(12, self::USER, $this->audit());

        $this->assertSame([], $this->amsPaths());
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesoindustria WHERE id_industria = 50'));
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesorecaudos WHERE id_recaudo = 40'));
        $this->assertSame('N,N', $this->value($con, 'SELECT GROUP_CONCAT(estado ORDER BY id_recibos) FROM tesoreciboscaja WHERE id_recibos IN (11, 12)'));
    }

    public function test_a_user_who_may_not_change_documents_of_that_date_annuls_nothing(): void
    {
        $con = $this->database();

        $this->assertRefused($con, 10, '2020', 'El recibo 10 no se puede anular: su fecha está en un periodo cerrado.');
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");
        $this->assertRefused($con, 10, self::USER, 'El recibo 10 no se puede anular: su fecha está en un periodo cerrado.');
        $this->assertSame([], $this->amsPaths());
    }

    public function test_the_receipt_of_an_agreement_payment_is_refused_before_reaching_ams(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoabono', ['id_abono' => 31, 'tipomovimiento' => '201', 'recibo' => 10]);

        $this->assertRefused($con, 10, self::USER, 'El recibo 10 es de un abono a un acuerdo de pago de predial, que AMS administra: se anula reversando el abono.');
        $this->assertSame([], $this->amsPaths());
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
    }

    /** Payment 31 of an agreement and invoice 31 are different documents with the same number. */
    public function test_the_receipt_of_an_agreement_payment_registered_in_ams_is_refused_too(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE ams_agreement_payment_vouchers (payment_consecutive INT NOT NULL PRIMARY KEY, id_recibos VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, reversed_at DATETIME NULL)');
        $con->query("INSERT INTO ams_agreement_payment_vouchers VALUES (30, '[]', NOW(), NULL), (31, '[9, 10]', NOW(), NULL), (32, '[110]', NOW(), NULL)");

        $this->assertRefused($con, 10, self::USER, 'El recibo 10 es de un abono a un acuerdo de pago de predial, que AMS administra: se anula reversando el abono.');
        $this->assertSame([], $this->amsPaths());
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));

        $this->annulment($con)->annul(11, self::USER, $this->audit());
        $this->assertSame('N', $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 11'), 'Another receipt is annulled as before.');
    }

    /** What each receipt collected says who undoes it, whatever other document has its number. */
    public function test_a_receipt_booked_for_ams_is_refused(): void
    {
        $con = $this->database();
        foreach ([
            [OrigenRecibo::ELECTRONIC_PAYMENT, 10, 'El recibo 10 es de un pago electrónico: se reversa en AMS.'],
            [OrigenRecibo::AGREEMENT_PAYMENT, 10, 'El recibo 10 es de un abono a un acuerdo de pago de predial, que AMS administra: se anula reversando el abono.'],
            [OrigenRecibo::ICA_SLIP, 11, 'El recibo 11 es de un recibo de pago de industria y comercio de AMS: se anula allá.'],
        ] as [$type, $number, $message]) {
            (new OrigenRecibo($type, '31'))->save($con, $number);
            $this->assertRefused($con, $number, self::USER, $message);
        }
        $this->assertSame([], $this->amsPaths());
        $this->assertSame('P,P', $this->value($con, 'SELECT CONCAT((SELECT estado FROM tesoliquidapredial WHERE idpredial = 31), \',\', (SELECT estado FROM tesoindustria WHERE id_industria = 50))'));
    }

    /** `tesoacuerdopredial.recibo` is an account statement's number, which a receipt may also have. */
    public function test_an_agreement_with_the_number_of_a_receipt_that_says_what_it_collected_does_not_claim_it(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 5, 'recibo' => '10', 'cuotas' => 4, 'cuota_pagada' => 2, 'tercero' => '700']);
        (new OrigenRecibo(OrigenRecibo::INVOICE, '31'))->save($con, 10);

        $this->annulment($con)->annul(10, self::USER, $this->audit());

        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
        $this->assertSame('2', $this->value($con, 'SELECT cuota_pagada FROM tesoacuerdopredial'));
        $this->assertStringContainsString('900 - ANA PEREZ', $this->value($con, 'SELECT detalle FROM auditoria'));
    }

    public function test_annulling_an_industry_receipt_gives_its_installment_back(): void
    {
        $con = $this->database();
        $con->query('UPDATE tesoindustria SET ncuotas = 4, pagos = 4');

        $this->annulment($con)->annul(11, self::USER, $this->audit());

        $this->assertSame([['S', '3']], $this->rows($con, 'SELECT estado, pagos FROM tesoindustria'));
    }

    /** AMS is told later: the receipt is annulled here either way. */
    public function test_a_silent_ams_does_not_stop_the_annulment(): void
    {
        $con = $this->database();
        $this->amsWillNotAnswer();

        $this->assertSame('aviso a AMS pendiente', $this->annulment($con)->annul(10, self::USER, $this->audit()));

        $this->assertSame([['1700', '0']], $this->rows($con, 'SELECT total_debito, estado FROM comprobante_cab WHERE numerotipo = 10'));
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
        $this->assertSame([['fin:receipt:10:0:reversal', 'invoice:31', 'pendiente', '1']], $this->rows($con, 'SELECT llave, grupo, estado, creado_por = '.self::USER.' FROM ams_salidas'));
    }

    public function test_the_annulment_of_an_authorized_invoice_says_so(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoliquidapredial SET ams_document_type = 'authorized_invoice'");
        $this->amsWillAnswerAs('payment_receipt_reversal', 'nothing_to_reverse');
        $this->annulment($con)->annul(10, self::USER, $this->audit());
        $this->assertSame('authorized_invoice', $this->amsBody(0)['document_type'], 'An old receipt: the copy knows.');

        $con = $this->database();
        (new OrigenRecibo(OrigenRecibo::AUTHORIZED_INVOICE, '31'))->save($con, 10);
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');
        $this->annulment($con)->annul(10, self::USER, $this->audit());
        $this->assertSame('authorized_invoice', $this->amsBody(1)['document_type']);
    }

    /** Whatever fails here, AMS is not told of an annulment that was not. */
    public function test_an_annulment_that_fails_leaves_everything_as_it_was(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE auditoria');

        try {
            $this->annulment($con)->annul(10, self::USER, $this->audit());
            $this->fail('It was annulled without its audit entry.');
        } catch (\Throwable) {
        }

        $this->assertSame([['1700', '1']], $this->rows($con, 'SELECT total_debito, estado FROM comprobante_cab WHERE numerotipo = 10'));
        $this->assertSame(['P', 'S', '0'], [$this->value($con, 'SELECT estado FROM tesoliquidapredial'), $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 10'), $this->value($con, 'SELECT COUNT(*) FROM ams_salidas')]);
        $this->assertSame([], $this->amsPaths());
    }

    /** A receipt is never annulled without its message: AMS would keep the document paid. */
    public function test_a_receipt_whose_message_cannot_be_queued_is_not_annulled(): void
    {
        $con = $this->database();
        $this->takeMessageKey($con, 'fin:receipt:10:0:reversal');

        try {
            $this->annulment($con)->annul(10, self::USER, $this->audit());
            $this->fail('It was annulled without its message.');
        } catch (\mysqli_sql_exception) {
        }

        $this->assertSame(['P', 'S', '1', '0'], [
            $this->value($con, 'SELECT estado FROM tesoliquidapredial'), $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 10'),
            $this->value($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 10'), $this->value($con, 'SELECT COUNT(*) FROM auditoria'),
        ]);
        $this->assertSame([], $this->amsPaths());
    }

    public function test_an_annulled_receipt_is_refused_and_not_reversed_in_ams_again(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 10");

        try {
            $this->annulment($con)->annul(10, self::USER, $this->audit());
            $this->fail('An annulled receipt was annulled again.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame('El recibo 10 ya está anulado.', $e->getMessage());
        }

        $this->assertSame([], $this->amsPaths());
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
    }

    public function test_a_receipt_without_an_active_voucher_is_still_annulled(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_cab SET estado = '0' WHERE numerotipo = 11");

        $this->annulment($con)->annul(11, self::USER, $this->audit());

        $this->assertSame('N', $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 11'));
    }

    public function test_a_reversed_receipt_is_refused_and_an_old_paid_one_is_not(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET estado = IF(id_recibos = 11, 'R', 'P') WHERE id_recibos IN (11, 12)");
        $annulment = $this->annulment($con);

        $this->assertSame('El recibo 11 ya está reversado.', $annulment->refusal(11, self::USER));
        $this->assertSame('', $annulment->refusal(12, self::USER));
    }

    public function test_the_annulment_is_audited_with_what_it_changed_and_a_refused_one_is_not(): void
    {
        $con = $this->database();
        $this->annulment($con)->annul(12, self::USER, $this->audit());
        $this->assertRefused($con, 10, '2020', 'El recibo 10 no se puede anular: su fecha está en un periodo cerrado.');

        $entries = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria');
        $this->assertCount(1, $entries);
        $this->assertSame(['anular', 'Recibo de caja', '12'], array_slice($entries[0], 0, 3));
        $this->assertSame([
            'Recibo|12', 'Fecha|10/03/2026', 'Recaudo|Otros Recaudos', 'Liquidación|40', 'Contribuyente|900 - ANA PEREZ', 'Concepto|Arriendo',
            'Valor|$1,000.00', 'Estado|Activo → Anulado', 'Comprobante contable|No tiene',
        ], json_decode($entries[0][3], true)['cabecera']);
    }

    public function test_an_unknown_receipt_is_refused(): void
    {
        $this->assertRefused($this->database(), 99, self::USER, 'El recibo 99 no existe.');
    }

    private function assertRefused(mysqli $con, int $number, string $user, string $message): void
    {
        try {
            $this->annulment($con)->annul($number, $user, $this->audit());
            $this->fail('The annulment was not refused.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame('S', $this->value($con, "SELECT IFNULL(MAX(estado), 'S') FROM tesoreciboscaja WHERE id_recibos = {$number}"));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 1, '127.0.0.1', '2026-12-25 10:00:00');
    }

    private function annulment(mysqli $con): ReciboCajaAnnulment
    {
        return new ReciboCajaAnnulment($con, new PeriodoCerrado($con), new ReciboPredialAnnulment($con), new AvisoReciboCaja($con, $this->ams()));
    }

    private function database(): mysqli
    {
        $con = $this->annulmentDatabase();
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => self::USER, 'valor_final' => '2026-01-01']);
        foreach ([10, 11] as $number) {
            $this->insert($con, 'comprobante_cab', ['numerotipo' => $number, 'tipo_comp' => 5, 'fecha' => '2026-03-10', 'total_debito' => 1700, 'total_credito' => 1700, 'estado' => '1']);
            $this->insert($con, 'comprobante_det', ['id_comp' => "5 {$number}", 'tipo_comp' => 5, 'numerotipo' => $number, 'valdebito' => 1700, 'valcredito' => 0, 'estado' => '1']);
        }
        $this->insert($con, 'pptorecibocajappto', ['cuenta' => '1.1.01', 'idrecibo' => 10, 'valor' => 1700, 'vigencia' => '2026']);

        return $con;
    }

    private function value(mysqli $con, string $sql): string
    {
        return $this->rows($con, $sql)[0][0] ?? '';
    }
}
