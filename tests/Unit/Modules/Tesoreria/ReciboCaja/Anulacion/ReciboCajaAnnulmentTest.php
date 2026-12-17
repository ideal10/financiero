<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja\Anulacion;

use AMS\ApiException;
use AMS\PropertyTax;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnulacionRepository;
use Modules\Tesoreria\ReciboCaja\Anulacion\ReciboCajaAnnulment;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Annulling from Anular recibo de caja does what teso-anularecibocaja.php
 * did, its quirks included, but for receipts of agreement payments, receipts
 * already annulled and the voucher, which VoucherStore annuls keeping its
 * amounts.
 */
final class ReciboCajaAnnulmentTest extends TestCase
{
    use AnnulmentTables;

    /** The user the closed-period check lets change documents from 2026-01-01. */
    private const string USER = '1010';

    /** The AMS invoices asked to reverse. @var list<int> */
    private array $reversed = [];

    /** What AMS answers. */
    private int $amsStatus = 200;

    public function test_a_property_tax_receipt_is_voided_reopened_locally_and_reversed_in_ams(): void
    {
        $con = $this->database();

        $this->annulment($con)->annul('10', self::USER);

        $this->assertSame([31], $this->reversed);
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

        $annulment->annul('11', self::USER);
        $annulment->annul('12', self::USER);

        $this->assertSame([], $this->reversed);
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesoindustria WHERE id_industria = 50'));
        $this->assertSame('S', $this->value($con, 'SELECT estado FROM tesorecaudos WHERE id_recaudo = 40'));
        $this->assertSame('N,N', $this->value($con, 'SELECT GROUP_CONCAT(estado ORDER BY id_recibos) FROM tesoreciboscaja WHERE id_recibos IN (11, 12)'));
    }

    public function test_a_user_who_may_not_change_documents_of_that_date_annuls_nothing(): void
    {
        $con = $this->database();

        $this->assertRefused($con, '10', '2020', 'No Tiene los Permisos para Modificar este Documento');
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");
        $this->assertRefused($con, '10', self::USER, 'No Tiene los Permisos para Modificar este Documento');
        $this->assertSame([], $this->reversed);
    }

    public function test_the_receipt_of_an_agreement_payment_is_refused_before_reaching_ams(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoabono', ['id_abono' => 31, 'tipomovimiento' => '201', 'recibo' => 10]);

        $this->assertRefused($con, '10', self::USER, 'El recibo 10 es de un abono a un acuerdo de pago de predial, que AMS administra. Anúlelo reversando el abono, no desde esta pantalla.');
        $this->assertSame([], $this->reversed);
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
    }

    public function test_an_ams_failure_leaves_everything_as_it_was(): void
    {
        $con = $this->database();
        $this->amsStatus = 503;

        $this->assertRefused($con, '10', self::USER, 'No se pudo reversar el pago en AMS, intente de nuevo.');
        $this->assertSame([['1700', '1']], $this->rows($con, 'SELECT total_debito, estado FROM comprobante_cab WHERE numerotipo = 10'));
        $this->assertSame([['1']], $this->rows($con, "SELECT estado FROM comprobante_det WHERE id_comp = '5 10'"));
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
    }

    public function test_an_invoice_ams_has_no_receipt_for_is_still_annulled(): void
    {
        $con = $this->database();
        $this->amsStatus = 404;

        $this->annulment($con)->annul('10', self::USER);

        $this->assertSame('N', $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 10'));
    }

    public function test_an_annulled_receipt_is_refused_and_not_reversed_in_ams_again(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 10");

        try {
            $this->annulment($con)->annul('10', self::USER);
            $this->fail('An annulled receipt was annulled again.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame('El recibo 10 ya está anulado.', $e->getMessage());
        }

        $this->assertSame([], $this->reversed);
        $this->assertSame('P', $this->value($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 31'));
    }

    public function test_a_receipt_without_an_active_voucher_is_still_annulled(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_cab SET estado = '0' WHERE numerotipo = 11");

        $this->annulment($con)->annul('11', self::USER);

        $this->assertSame('N', $this->value($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 11'));
    }

    public function test_an_unknown_receipt_is_refused(): void
    {
        $this->assertRefused($this->database(), '99', self::USER, 'El recibo 99 no existe.');
    }

    private function assertRefused(mysqli $con, string $number, string $user, string $message): void
    {
        try {
            $this->annulment($con)->annul($number, $user);
            $this->fail('The annulment was not refused.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame('S', $this->value($con, "SELECT IFNULL(MAX(estado), 'S') FROM tesoreciboscaja WHERE id_recibos = {$number}"));
    }

    private function annulment(mysqli $con): ReciboCajaAnnulment
    {
        $test = $this;
        $ams = new class ($test) extends PropertyTax {
            public function __construct(private readonly ReciboCajaAnnulmentTest $test)
            {
            }

            /**
             * @return array<string, mixed>
             */
            public function reverseInvoicePayment(int $invoiceConsecutive): array
            {
                return $this->test->answerReversal($invoiceConsecutive);
            }
        };

        return new ReciboCajaAnnulment($con, new PeriodoCerrado($con), new ReciboPredialAnnulment($con, $ams), new AnulacionRepository($con));
    }

    /**
     * What the fake AMS answers when asked to reverse an invoice payment.
     *
     * @return array<string, mixed>
     */
    public function answerReversal(int $invoiceConsecutive): array
    {
        $this->reversed[] = $invoiceConsecutive;
        if ($this->amsStatus !== 200) {
            throw new ApiException("AMS answered {$this->amsStatus}", $this->amsStatus);
        }

        return [];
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
