<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use mysqli;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\NumeracionAbonos;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;

/**
 * The writes AMS makes on api/*.php that no module test serves: the keys AMS
 * reads in each answer, through a booking, its repeat and its reversal.
 */
final class AmsWriteEndpointsTest extends TestCase
{
    use ElectronicPaymentTables;
    use ServesApiScripts;

    public function test_an_agreement_payment_is_booked_once_and_reversed_once(): void
    {
        $con = $this->serve();
        $payment = $this->agreementPayment();

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'id_recibos' => [1]], $this->call('agreement-payment-voucher', $payment));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'id_recibos' => [1]], $this->call('agreement-payment-voucher', $payment));
        $this->assertSame([['34', '1'], ['5', '1']], $this->rows($con, "SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp DESC"));

        $reversal = ['payment_consecutive' => 12, 'user_document' => '1010'];
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'id_recibos' => [1]], $this->call('agreement-payment-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('agreement-payment-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'nothing_to_reverse', 'replayed' => false, 'nothing_to_reverse' => true], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 99, 'user_document' => '1010']));
        $this->assertSame([['34', '0'], ['5', '0']], $this->rows($con, "SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp DESC"));
    }

    public function test_an_agreement_payment_that_cannot_be_booked_is_refused(): void
    {
        $con = $this->serve();

        $pay = fn (array $overrides = []): array => $this->call('agreement-payment-voucher', $this->agreementPayment($overrides));

        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $pay(['paid_on' => 'yesterday']));
        $this->assertAnswer(422, ['code' => 'data.user_missing', 'message' => 'Falta el campo user_document.'], $pay(['user_document' => '']));
        $this->assertAnswer(422, ['code' => 'data.user_missing', 'message' => 'El funcionario no existe en Financiero.'], $pay(['user_document' => '999']));
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $pay(['amount' => 0]));
        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertAnswer(422, ['code' => 'data.period_closed', 'message' => 'Fecha de comprobante se encuentra bloqueada!'], $pay());
        $con->query("UPDATE tesoparametros SET cuentapuente = ''");
        $this->assertAnswer(422, ['code' => 'config.accounts_missing', 'missing' => ['cuenta puente (tesoparametros)']], $pay());
        $con->query("UPDATE tesoparametros SET cuentacaja = ''");
        $this->assertAnswer(
            422,
            ['code' => 'config.accounts_missing', 'missing' => ['cuenta puente (tesoparametros)', 'cuenta de caja (tesoparametros)']],
            $pay(['payment_method' => 'cash']),
        );
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_an_agreement_payment_booked_again_takes_a_new_number_and_its_annulled_voucher_keeps_its_lines(): void
    {
        $con = $this->serve();
        $this->call('agreement-payment-voucher', $this->agreementPayment());
        $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 12, 'booking_cycle' => 0, 'user_document' => '1010']);

        $this->assertAnswer(409, ['code' => 'data.booking_reversed'], $this->call('agreement-payment-voucher', $this->agreementPayment()));
        $again = $this->agreementPayment(['booking_cycle' => 1]);
        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => false, 'tipo_comp' => 34, 'numerotipo' => 13, 'id_recibos' => [2]], $this->call('agreement-payment-voucher', $again));
        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => true, 'numerotipo' => 13], $this->call('agreement-payment-voucher', $again));
        $this->assertSame(
            [['12', '0', '0', '1000'], ['13', '1', '1', '1000']],
            $this->rows($con, 'SELECT c.numerotipo, c.estado, d.estado, SUM(d.valdebito) FROM comprobante_cab c JOIN comprobante_det d ON d.tipo_comp = c.tipo_comp AND d.numerotipo = c.numerotipo WHERE c.tipo_comp = 34 GROUP BY c.numerotipo, c.estado, d.estado ORDER BY c.numerotipo'),
        );

        // Joined by number as the accounting reports do: the annulled lines must not count twice.
        $this->assertSame(
            [['111005', '1000', '0'], ['290503', '0', '1000']],
            $this->rows($con, "SELECT d.cuenta, SUM(d.valdebito), SUM(d.valcredito) FROM comprobante_cab c JOIN comprobante_det d ON d.tipo_comp = c.tipo_comp AND d.numerotipo = c.numerotipo WHERE c.tipo_comp = 34 AND c.estado = '1' GROUP BY d.cuenta ORDER BY d.cuenta"),
        );
        $this->assertSame([['1', 'N', 'agreement_payment', '12'], ['2', 'S', 'agreement_payment', '12']], $this->rows($con, 'SELECT id_recibos, estado, origen_tipo, origen_id FROM tesoreciboscaja'));

        $this->assertAnswer(200, ['outcome' => 'reversed', 'replayed' => false, 'numerotipo' => 13], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 12, 'booking_cycle' => 1, 'user_document' => '1010']));
        $this->assertSame([['12', '0'], ['13', '0']], $this->rows($con, 'SELECT numerotipo, estado FROM comprobante_cab WHERE tipo_comp = 34 ORDER BY numerotipo'));
    }

    public function test_an_agreement_payment_does_not_touch_the_annulled_voucher_of_another_with_its_number(): void
    {
        $con = $this->serve();
        // The payments registered at the desk (tesoabono) number their type 34 vouchers on their own.
        $con->query("INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (34, 12, '1999-05-01', 'Abono de caja', 0, 70, 70, 0, '0')");
        $desk = "SELECT fecha, concepto, estado FROM comprobante_cab WHERE tipo_comp = 34 ORDER BY fecha";

        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => false, 'numerotipo' => 13], $this->call('agreement-payment-voucher', $this->agreementPayment()));

        $this->assertSame([['1999-05-01', 'Abono de caja', '0'], [date('Y-m-d'), 'Abono AMS n.° 12: Abono acuerdo 3', '1']], $this->rows($con, $desk));
    }

    public function test_an_agreement_payment_takes_its_own_number_while_no_desk_payment_has_it(): void
    {
        $con = $this->serve();
        // Payment 12 of the desk may still get its voucher from the "reflejar" screen, and 40 is a later one.
        $con->query("INSERT INTO tesoabono (id_abono, tipomovimiento) VALUES (12, '201'), (40, '401')");

        $this->assertAnswer(200, ['outcome' => 'booked', 'numerotipo' => 41], $this->call('agreement-payment-voucher', $this->agreementPayment()));
        $this->assertAnswer(200, ['outcome' => 'booked', 'numerotipo' => 14], $this->call('agreement-payment-voucher', $this->agreementPayment(['payment_consecutive' => 14])));
        $this->assertAnswer(200, ['outcome' => 'booked', 'numerotipo' => 42], $this->call('agreement-payment-voucher', $this->agreementPayment(['payment_consecutive' => 41])));
        $this->assertSame(43, (new NumeracionAbonos($con))->next(), 'The one the next desk payment takes.');
        $this->assertSame([['Abono AMS n.° 41: Abono acuerdo 3']], $this->rows($con, 'SELECT DISTINCT detalle FROM comprobante_det WHERE tipo_comp = 34 AND numerotipo = 42'));
    }

    public function test_an_agreement_payment_booked_before_its_number_was_kept_is_reversed_by_its_own(): void
    {
        $con = $this->serve();
        $this->call('agreement-payment-voucher', $this->agreementPayment());
        $con->query("UPDATE ams_registro_contable SET referencia = '{\"id_recibos\":[1]}'");

        $this->assertAnswer(200, ['outcome' => 'reversed'], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 12, 'user_document' => '1010']));
        $this->assertSame([['5', '0'], ['34', '0']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp'));
    }

    public function test_the_reversal_of_an_agreement_payment_staff_annulled_is_accepted(): void
    {
        $con = $this->serve();
        $this->call('agreement-payment-voucher', $this->agreementPayment());
        $con->query("UPDATE comprobante_cab SET estado = '0'");
        $con->query("UPDATE tesoreciboscaja SET estado = 'N'");
        // Nothing is written on a closed date: what staff annulled is left as it is.
        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertAnswer(200, ['outcome' => 'reversed', 'replayed' => false], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 12, 'user_document' => '1010']));
    }

    public function test_the_desk_reversal_with_the_number_of_an_agreement_payment_is_not_its_own(): void
    {
        $con = $this->serve();
        // A payment that settles no year has only its type 34 voucher.
        $payment = $this->agreementPayment(['settled_assessments' => []]);
        $this->assertAnswer(200, ['outcome' => 'booked', 'id_recibos' => []], $this->call('agreement-payment-voucher', $payment));
        $con->query("INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (2034, 12, '2026-01-10', 'Reversion del abono 7', 0, 70, 70, 0, '1')");

        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => true], $this->call('agreement-payment-voucher', $payment));
        $this->assertAnswer(200, ['outcome' => 'reversed', 'replayed' => false], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 12, 'user_document' => '1010']));
        $this->assertSame([['34', '0'], ['2034', '1']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp'));
    }

    public function test_a_receipt_staff_reversed_with_a_voucher_is_not_annulled_on_top(): void
    {
        $con = $this->serve();
        $this->call('electronic-payment-voucher', $this->propertyTaxPayment());
        $con->query("INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (2005, 1, '2026-01-10', 'Reversion', 0, 1000, 1000, 0, '1')");

        $this->assertAnswer(200, ['outcome' => 'reversed', 'replayed' => false], $this->call('electronic-payment-voucher-reversal', ['electronic_payment_id' => 'P1', 'booking_cycle' => 0]));

        $this->assertSame([['5', '1'], ['2005', '1']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp'), 'The pair adds up to zero.');
        $this->assertSame([['N', '1']], $this->rows($con, 'SELECT estado, (SELECT COUNT(*) FROM pptorecibocajappto) FROM tesoreciboscaja'));
    }

    public function test_the_vouchers_of_an_agreement_payment_are_of_the_day_it_was_paid(): void
    {
        $con = $this->serve();
        [$year, $paidOn] = $this->lastYearEnd();

        $payment = $this->agreementPayment(['paid_on' => $paidOn]);
        $payment['settled_assessments'][0]['fiscal_year'] = $year;
        $this->assertAnswer(200, ['outcome' => 'booked'], $this->call('agreement-payment-voucher', $payment));

        $this->assertSame([[$paidOn, '2']], $this->rows($con, 'SELECT fecha, COUNT(*) FROM comprobante_cab GROUP BY fecha'));
        $this->assertSame([[$paidOn, (string) $year]], $this->rows($con, 'SELECT fecha, vigencia FROM tesoreciboscaja'));
    }

    public function test_an_electronic_payment_of_the_contract_is_booked_the_day_it_was_paid(): void
    {
        $con = $this->serve();
        [$year, $paidOn] = $this->lastYearEnd();
        $property = $this->propertyTaxPayment(['paid_on' => $paidOn], $year);
        $ica = ['electronic_payment_id' => 'P2', 'id_industria' => 50, 'installment' => 1, 'amount' => '300', 'debit_account' => '111005', 'paid_on' => $paidOn];

        $this->assertAnswer(200, ['outcome' => 'booked', 'id_recibos' => 1], $this->send('electronic-payment-voucher', $property, 'electronic_payment:P1:voucher:0'));
        $this->assertAnswer(200, ['outcome' => 'booked', 'id_recibos' => 2], $this->send('ica-electronic-payment-voucher', $ica, 'electronic_payment:P2:voucher:0'));
        $this->assertSame([[$paidOn, '2']], $this->rows($con, 'SELECT fecha, COUNT(*) FROM comprobante_cab GROUP BY fecha'));
        $this->assertSame([[$paidOn, (string) $year, '2']], $this->rows($con, 'SELECT fecha, vigencia, COUNT(*) FROM tesoreciboscaja GROUP BY fecha, vigencia'));

        foreach (['electronic-payment-voucher' => $property, 'ica-electronic-payment-voucher' => ['installment' => 2, ...$ica]] as $endpoint => $payment) {
            $this->assertAnswer(422, ['code' => 'data.payload_invalid', 'message' => 'paid_on debe ser una fecha AAAA-MM-DD.'], $this->send($endpoint, [...$payment, 'electronic_payment_id' => 'P3', 'paid_on' => null], 'k'));
        }
    }

    public function test_the_period_of_an_electronic_payment_of_the_contract_must_be_open(): void
    {
        $con = $this->serve();
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '2020', '2999-01-01')");
        $con->query("INSERT INTO usuarios (cc_usu, est_usu) VALUES ('2020', '1')");
        $payment = $this->propertyTaxPayment();
        $send = fn (array $overrides = []): array => $this->send('electronic-payment-voucher', [...$payment, ...$overrides], 'k');

        $this->assertAnswer(422, ['code' => 'data.period_closed'], $send(['user_document' => '2020']));
        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE valor_inicial = '1010'");
        $this->assertAnswer(422, ['code' => 'data.period_closed'], $send());
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesoreciboscaja), (SELECT COUNT(*) FROM ams_registro_contable)'));

        $con->query("UPDATE dominios SET valor_final = '2000-01-01' WHERE valor_inicial = '1010'");
        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => false], $send(), 'Open for someone.');
        $con->query('DELETE FROM dominios');
        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => true], $send(), 'It is booked: no period stops a repeat.');
        $this->assertAnswer(200, ['outcome' => 'booked', 'replayed' => true], $send(['user_document' => '2020']));
        $this->assertAnswer(409, ['code' => 'data.idempotency_conflict', 'message' => 'Este mensaje ya se recibió con otro contenido.'], $send(['payer_identification' => '901']));
    }

    public function test_a_dry_run_answers_the_entries_and_writes_nothing(): void
    {
        $con = $this->serve();
        $documents = [
            'electronic-payment-voucher' => $this->propertyTaxPayment(),
            'agreement-payment-voucher' => $this->agreementPayment(),
            'forgiveness-vouchers' => ['forgiveness_consecutive' => 4, ...$this->settlement()],
            'exemption-vouchers' => ['exemption_consecutive' => 4, 'kind' => 'exemption', ...$this->settlement()],
        ];
        $count = 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM tesoreciboscaja), (SELECT COUNT(*) FROM ams_registro_contable)';

        foreach ($documents as $endpoint => $document) {
            [$status, $body] = $this->send($endpoint, $document, 'k', ['X-Bridge-Dry-Run: 1']);
            $this->assertSame([200, 'would_book', 'No se guardó nada.'], [$status, $body['outcome'], $body['message']], $endpoint);
            $this->assertSame(['account', 'debit', 'credit'], array_keys($body['entries'][0]));
            $this->assertSame(array_sum(array_column($body['entries'], 'debit')), array_sum(array_column($body['entries'], 'credit')), $endpoint);
            $this->assertSame([['0', '0', '0']], $this->rows($con, $count), $endpoint);
        }
        // What stops the booking stops its dry run.
        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        foreach ($documents as $endpoint => $document) {
            $this->assertAnswer(422, ['code' => 'data.period_closed'], $this->send($endpoint, $document, 'k', ['X-Bridge-Dry-Run: 1']));
        }
        $con->query("UPDATE dominios SET valor_final = '2000-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        // It took no receipt number.
        $this->assertAnswer(200, ['outcome' => 'booked', 'id_recibos' => 1], $this->send('electronic-payment-voucher', $documents['electronic-payment-voucher'], 'k'));
        $this->assertAnswer(422, ['message' => 'Este mensaje no admite simulación.'], $this->call('ica-electronic-payment-voucher', [], headers: ['X-Bridge-Dry-Run: 1']));
        $this->assertAnswer(422, ['message' => 'Este mensaje no admite simulación.'], $this->call('forgiveness-voucher-reversal', [], headers: ['X-Bridge-Dry-Run: 1']));
    }

    public function test_a_settlement_restored_in_ams_is_booked_again(): void
    {
        $con = $this->serve();
        $forgiveness = ['forgiveness_consecutive' => 4, 'booking_cycle' => 0, ...$this->settlement()];
        $reversal = ['forgiveness_consecutive' => 4, 'booking_cycle' => 0, 'user_document' => '1010'];

        $this->assertAnswer(200, ['outcome' => 'nothing_to_reverse', 'message' => 'No había nada contabilizado; queda anotada la reversión.'], $this->call('forgiveness-voucher-reversal', $reversal));
        $this->assertAnswer(409, ['code' => 'data.booking_reversed', 'already_reversed' => true], $this->call('forgiveness-vouchers', $forgiveness));
        $this->assertAnswer(200, ['outcome' => 'booked', 'numerotipo' => 1], $this->call('forgiveness-vouchers', [...$forgiveness, 'booking_cycle' => 1]));
        $this->assertAnswer(200, ['outcome' => 'reversed', 'numerotipo' => 1], $this->call('forgiveness-voucher-reversal', [...$reversal, 'booking_cycle' => 1]));
        $this->assertAnswer(200, ['outcome' => 'booked', 'numerotipo' => 2], $this->call('forgiveness-vouchers', [...$forgiveness, 'booking_cycle' => 2]));
        $this->assertSame([['1', '0'], ['2', '1']], $this->rows($con, 'SELECT numerotipo, estado FROM comprobante_cab ORDER BY numerotipo'));
        $this->assertSame([['2', '2']], $this->rows($con, 'SELECT numerotipo, booking_cycle FROM ams_settlement_vouchers'));
    }

    public function test_an_ica_installment_that_cannot_be_booked_is_refused_with_its_code(): void
    {
        $con = $this->serve();
        $pay = fn (array $overrides = []): array => $this->call('ica-electronic-payment-voucher', [
            'electronic_payment_id' => 'P1', 'id_industria' => 50, 'installment' => 1, 'amount' => 300, 'debit_account' => '111005', ...$overrides,
        ]);

        $this->assertAnswer(409, ['code' => 'data.installment_not_open', 'message' => 'La liquidación de ICA 50 va en la cuota 1, no en la 2.'], $pay(['installment' => 2]));
        $this->assertAnswer(409, ['code' => 'data.installment_not_open'], $pay(['id_industria' => 51]));
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch', 'message' => 'El valor pagado 298.99 no es el de la cuota 300.'], $pay(['amount' => 298.99]));

        $this->seedConceptAccount($con, '04', '130508002', true);
        $con->query("UPDATE conceptoscontables_det SET tipo = 'C' WHERE cuenta = '130508002'");
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch', 'message' => 'Los asientos (600) no concilian con el valor pagado (300) de la liquidación 50.'], $pay());
        $con->query("DELETE FROM conceptoscontables_det WHERE cuenta = '130508002'");

        $con->query("UPDATE conceptoscontables_det SET estado = 'N' WHERE codigo = '04' AND tipo = 'C'");
        $this->assertAnswer(422, ['code' => 'config.accounts_missing', 'missing' => ['concepto 04']], $pay());
        $con->query("UPDATE conceptoscontables_det SET estado = 'S' WHERE codigo = '04' AND tipo = 'C'");

        $con->query("UPDATE tesoingresos_ica_det SET concepto = '00'");
        $this->assertAnswer(422, ['code' => 'config.accounts_missing', 'missing' => ['concepto 04 del ingreso ICA 04']], $pay());
        $con->query("UPDATE tesoingresos_ica_det SET concepto = '04'");

        $con->query('ALTER TABLE tesoindustria_det ADD COLUMN retenciones DOUBLE NOT NULL DEFAULT 1000');
        $this->assertAnswer(
            422,
            ['code' => 'data.payload_invalid', 'message' => 'La liquidación 50 deja un saldo negativo en ica; debe registrarse el recibo en caja.'],
            $pay(),
        );
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoreciboscaja'));
    }

    public function test_a_forgiveness_is_booked_once_and_reversed_once(): void
    {
        $this->serve();
        $forgiveness = ['forgiveness_consecutive' => 4, ...$this->settlement()];

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'numerotipo' => 1], $this->call('forgiveness-vouchers', $forgiveness));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'numerotipo' => 1], $this->call('forgiveness-vouchers', $forgiveness));

        $reversal = ['forgiveness_consecutive' => 4, 'user_document' => '1010'];
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'numerotipo' => 1], $this->call('forgiveness-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('forgiveness-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'nothing_to_reverse', 'replayed' => false, 'nothing_to_reverse' => true], $this->call('forgiveness-voucher-reversal', ['forgiveness_consecutive' => 99, 'user_document' => '1010']));
        $this->assertSame(422, $this->call('forgiveness-vouchers', ['user_document' => '1010'])[0]);
        $this->assertAnswer(422, ['code' => 'data.user_missing'], $this->call('forgiveness-vouchers', [...$forgiveness, 'forgiveness_consecutive' => 5, 'user_document' => '']));

        $this->assertAnswer(200, ['outcome' => 'booked'], $this->call('forgiveness-vouchers', ['forgiveness_consecutive' => 5, ...$this->settlement()]));
        $this->assertAnswer(422, ['code' => 'data.user_missing'], $this->call('forgiveness-voucher-reversal', ['forgiveness_consecutive' => 5]));
    }

    public function test_an_exemption_and_an_exoneration_are_booked_and_reversed(): void
    {
        $this->serve();

        foreach (['exemption', 'exoneration'] as $kind) {
            $document = ['exemption_consecutive' => 6, 'kind' => $kind, ...$this->settlement()];
            $reversal = ['exemption_consecutive' => 6, 'kind' => $kind, 'user_document' => '1010'];

            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'numerotipo' => 1], $this->call('exemption-vouchers', $document));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'numerotipo' => 1], $this->call('exemption-vouchers', $document));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'numerotipo' => 1], $this->call('exemption-voucher-reversal', $reversal));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('exemption-voucher-reversal', $reversal));
        }
        $this->assertSame(422, $this->call('exemption-vouchers', ['kind' => 'other'])[0]);
        $this->assertSame(422, $this->call('exemption-voucher-reversal', ['kind' => 'exemption'])[0]);
    }

    public function test_an_invoice_is_copied_and_its_state_followed(): void
    {
        $con = $this->serve();
        $invoice = $this->invoice();

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => false, 'state' => 'S'], $this->call('property-tax-liquidations', $invoice));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => false, 'state' => 'S'], $this->call('property-tax-liquidations', $invoice));
        $this->assertSame([['31', '900', '138000', 'S']], $this->rows($con, 'SELECT idpredial, tercero, totaliquida, estado FROM tesoliquidapredial'));

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'estado' => 'P'], $this->call('property-tax-liquidation-state', ['consecutive' => 31, 'state' => 'P']));
        $this->assertSame([['S']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => true, 'state' => 'P'], $this->call('property-tax-liquidations', $invoice));

        $this->assertAnswer(404, ['code' => 'data.document_missing'], $this->call('property-tax-liquidation-state', ['consecutive' => 99, 'state' => 'N']));
        $this->assertSame(422, $this->call('property-tax-liquidation-state', ['consecutive' => 31, 'state' => 'X'])[0]);
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch'], $this->call('property-tax-liquidations', [...$invoice, 'total' => '1']));
        $this->assertSame(422, $this->call('property-tax-liquidations', array_diff_key($invoice, ['payer_identification' => null]))[0]);
    }

    public function test_a_payroll_sheet_audit_is_recorded(): void
    {
        $con = $this->serve();
        $audit = ['accion' => 'crear', 'payroll_sheet_id' => '01JSHEET', 'username' => 'ana', 'ip' => '127.0.0.1'];

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'recorded', 'replayed' => false, 'id' => 1], $this->call('payroll-sheet-audit', $audit));
        $this->assertSame(
            [['1', 'Payroll sheet upload', 'Crear', '1010', 'ana', '01JSHEET']],
            $this->rows($con, 'SELECT a.id, f.nombre, a.accion, a.cedula, a.usuario, a.consecutivo FROM hum_auditoria a JOIN hum_funciones f ON f.id = a.hum_funciones_id'),
        );
        $this->assertSame(422, $this->call('payroll-sheet-audit', ['accion' => 'crear'])[0]);
    }

    public function test_a_payroll_sheet_is_audited_once_when_uploaded_and_once_when_voided(): void
    {
        $con = $this->serve();
        $audit = ['accion' => 'Create', 'payroll_sheet_id' => 41, 'username' => 'ana', 'ip' => '192.0.2.10', 'occurred_at' => '2026-12-30T20:04:05+00:00'];
        $create = fn (array $overrides = []): array => $this->send('payroll-sheet-audit', [...$audit, ...$overrides], 'payroll_sheet:41:audit:0');

        $this->assertAnswer(200, ['outcome' => 'recorded', 'message' => 'Auditoría guardada.', 'id' => 1, 'replayed' => false], $create());
        $this->assertAnswer(200, ['outcome' => 'recorded', 'message' => 'Auditoría guardada.', 'id' => 1, 'replayed' => true], $create());
        $this->assertAnswer(409, ['code' => 'data.idempotency_conflict'], $create(['ip' => '192.0.2.11']));
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $create(['occurred_at' => 'someday']));
        $this->assertAnswer(200, ['id' => 2, 'replayed' => false], $this->send('payroll-sheet-audit', [...$audit, 'accion' => 'Void'], 'payroll_sheet:41:audit:1'));

        $this->assertSame([['1', 'Create', '2026-12-30 15:04:05.000'], ['2', 'Void', '2026-12-30 15:04:05.000']], $this->rows($con, 'SELECT id, accion, fecha_hora FROM hum_auditoria ORDER BY id'));
    }

    public function test_a_payroll_audit_an_earlier_release_wrote_is_not_written_again(): void
    {
        $con = $this->serve();
        $con->query("INSERT INTO hum_funciones VALUES (3, 'Payroll sheet upload'), (4, 'Other')");
        $con->query("INSERT INTO hum_auditoria (id, hum_funciones_id, accion, consecutivo) VALUES (6, 4, 'Create', '41'), (8, 3, 'Create', '41')");
        $audit = ['accion' => 'Create', 'payroll_sheet_id' => 41, 'username' => 'ana', 'ip' => '192.0.2.10', 'occurred_at' => '2026-12-30T15:04:05-05:00'];

        $this->assertAnswer(200, ['id' => 8, 'replayed' => true], $this->send('payroll-sheet-audit', $audit, 'k'));
        $this->assertAnswer(200, ['id' => 8, 'replayed' => true], $this->send('payroll-sheet-audit', $audit, 'k'));
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM hum_auditoria'));
    }

    /**
     * A call as an AMS that speaks the contract makes it.
     *
     * @param  array<string, mixed>  $body
     * @param  list<string>  $headers
     * @return array{0: int, 1: array<mixed>}
     */
    private function send(string $endpoint, array $body, string $key, array $headers = []): array
    {
        return $this->call($endpoint, $body, headers: ["Idempotency-Key: {$key}", 'X-Bridge-Contract: 1', ...$headers]);
    }

    /**
     * The last day of last year: a payment booked today that was made in the
     * year of its assessment, which was the current one then.
     *
     * @return array{int, string}
     */
    private function lastYearEnd(): array
    {
        $year = (int) date('Y') - 1;

        return [$year, "{$year}-12-31"];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function propertyTaxPayment(array $overrides = [], ?int $year = null): array
    {
        $detail = ['type' => 'property', 'net_value' => '1000', 'interest' => '0', 'interest_discount' => '0', 'incentive_discount' => '0', 'total' => '1000'];

        return [
            'electronic_payment_id' => 'P1', 'booking_cycle' => 0, 'payable_type' => 'invoice', 'payable_consecutive' => 31, 'cadastral_code' => '010200030000',
            'payer_identification' => '900', 'amount' => '1000', 'paid_on' => date('Y-m-d'), 'debit_account' => '111005',
            'assessments' => [['fiscal_year' => $year ?? (int) date('Y'), 'details' => [$detail]]],
            ...$overrides,
        ];
    }

    /**
     * The electronic payment chart plus what these writes add: the agreement
     * accounts, the write-off concepts, the invoice copy and the payroll
     * audit.
     */
    private function serve(): mysqli
    {
        $con = $this->electronicPaymentDatabase();

        foreach ([
            "ALTER TABLE tesoparametros ADD COLUMN cuentapuente VARCHAR(20) NOT NULL DEFAULT '', ADD COLUMN cuentacaja VARCHAR(20) NOT NULL DEFAULT ''",
            "INSERT INTO tesoparametros (desindustria, desavisos, desbomberil, cuentapuente, cuentacaja) VALUES ('N', 'N', 'N', '290503', '110501')",
            'CREATE TABLE configbasica (nit VARCHAR(20), estado VARCHAR(1))',
            "INSERT INTO configbasica VALUES ('800000000', 'S')",
            'CREATE TABLE tesoliquidapredial (idpredial INT, codigocatastral VARCHAR(30), fecha DATE, vigencia VARCHAR(4), tercero VARCHAR(30), tasamora DOUBLE, descuento DOUBLE, tasapredial DOUBLE, totaliquida DOUBLE, totalpredial DOUBLE, totalbomb DOUBLE, totalmedio DOUBLE, totalinteres DOUBLE, intpredial DOUBLE, intbomb DOUBLE, intmedio DOUBLE, totaldescuentos DOUBLE, concepto VARCHAR(200), estado VARCHAR(1), ord VARCHAR(3), tot VARCHAR(3))',
            'CREATE TABLE tesoliquidapredial_det (idpredial INT, vigliquidada VARCHAR(4), avaluo DOUBLE, tasav DOUBLE, predial DOUBLE, intpredial DOUBLE, bomberil DOUBLE, intbomb DOUBLE, medioambiente DOUBLE, intmedioambiente DOUBLE, descuentos DOUBLE, totaliquidavig DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE tesoliquidapredial_desc (id_predial INT, cod_catastral VARCHAR(30), vigencia VARCHAR(4), descuentointpredial DOUBLE, descuentointbomberil DOUBLE, descuentointambiental DOUBLE, val_alumbrado DOUBLE, cobro_papeleria DOUBLE, estado VARCHAR(1), user VARCHAR(50))',
            'CREATE TABLE tesoprediosavaluos (codigocatastral VARCHAR(30), vigencia VARCHAR(4), pago VARCHAR(1))',
            "INSERT INTO tesoprediosavaluos VALUES ('010200030000', '2026', 'N')",
            'CREATE TABLE hum_funciones (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(100))',
            'CREATE TABLE hum_auditoria (id INT NOT NULL PRIMARY KEY, hum_funciones_id INT, accion VARCHAR(50), cedula VARCHAR(20), usuario VARCHAR(50), ip VARCHAR(50), fecha_hora VARCHAR(30), consecutivo VARCHAR(50))',
            "ALTER TABLE usuarios ADD COLUMN id_usu INT NOT NULL DEFAULT 1, ADD COLUMN nom_usu VARCHAR(100) NOT NULL DEFAULT 'ANA', ADD COLUMN usu_usu VARCHAR(50) NOT NULL DEFAULT 'ana', ADD COLUMN id_rol INT NOT NULL DEFAULT 1, ADD COLUMN foto_usu VARCHAR(100) NULL, ADD COLUMN correo VARCHAR(100) NULL",
            'CREATE TABLE roles (id_rol INT, nom_rol VARCHAR(50))',
        ] as $sql) {
            $con->query($sql);
        }

        foreach (['01', '04', '07'] as $concept) {
            $this->seedConceptAccount($con, $concept === '04' ? '04' : $concept, "5{$concept}", true);
            $this->seedConceptAccount($con, $concept, "1{$concept}", false);
        }

        $this->serveScripts();

        return $con;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function agreementPayment(array $overrides = []): array
    {
        $detail = ['type' => 'property', 'net_value' => '1000', 'interest' => '0', 'interest_discount' => '0', 'incentive_discount' => '0', 'total' => '1000'];

        return [
            'payment_consecutive' => 12, 'agreement_consecutive' => 3, 'cadastral_code' => '010200030000', 'payer_identification' => '900',
            'amount' => '1000', 'paid_on' => date('Y-m-d'), 'concept' => 'Abono acuerdo 3', 'payment_method' => 'bank', 'debit_account' => '111005',
            'settled_assessments' => [['fiscal_year' => (int) date('Y'), 'details' => [$detail]]],
            'agreement' => ['total' => '1000', 'paid_to_date' => '1000', 'settled_to_date' => '1000', 'is_final' => true], 'user_document' => '1010',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settlement(): array
    {
        $detail = ['type' => 'property', 'net_value' => '1000', 'interest' => '0', 'interest_discount' => '0', 'incentive_discount' => '0', 'total' => '1000'];

        return [
            'date' => date('Y-m-d'), 'cadastral_code' => '010200030000', 'owner_identification' => '900', 'amount' => '1000',
            'assessments' => [['fiscal_year' => 2024, 'details' => [$detail]]], 'user_document' => '1010',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function invoice(): array
    {
        $year = array_fill_keys([
            'appraisal', 'rate_per_mille', 'property', 'property_interest', 'property_interest_discount', 'incentive_discount',
            'fire_department', 'fire_department_interest', 'fire_department_interest_discount',
            'environmental', 'environmental_interest', 'environmental_interest_discount',
            'street_lighting', 'administrative_charge', 'total',
        ], '0');

        return [
            'consecutive' => 31, 'cadastral_code' => '010200030000', 'payer_identification' => '900', 'issued_at' => '2026-01-10',
            'concept' => 'Años Liquidados: 2026', 'total' => '138000',
            'years' => [[...$year, 'fiscal_year' => 2026, 'property' => '138000', 'total' => '138000']],
        ];
    }
}
