<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoElectronico;

use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use mysqli;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract with AMS: api/electronic-payment-voucher.php (property
 * tax) and api/ica-electronic-payment-voucher.php book a payment once per
 * cycle, and api/electronic-payment-voucher-reversal.php undoes it. The
 * scripts run in PHP's built-in server against the throwaway database.
 */
final class ElectronicPaymentEndpointsTest extends TestCase
{
    use ElectronicPaymentTables;
    use OldAnswerKeys;

    /** A voucher for a booking already reversed: it books nothing, so it is not a success. */
    private const array ALREADY_REVERSED = [409, ['error' => 'La reversión de este registro ya se recibió.', 'already_reversed' => true]];

    private const string TOKEN = 'test-token';

    private const string PAYMENT = '01JEXAMPLE0000000000000001';

    private const string RECEIPTS = 'SELECT r.id_recibos, r.estado, d.estado, c.estado, (SELECT GROUP_CONCAT(DISTINCT l.estado) FROM comprobante_det l WHERE l.tipo_comp = 5 AND l.numerotipo = r.id_recibos), (SELECT COUNT(*) FROM pptorecibocajappto p WHERE p.idrecibo = r.id_recibos)
        FROM tesoreciboscaja r JOIN tesoreciboscaja_det d ON d.id_recibos = r.id_recibos JOIN comprobante_cab c ON c.tipo_comp = 5 AND c.numerotipo = r.id_recibos ORDER BY r.id_recibos';

    /** @var resource|null */
    private $server = null;

    private string $address = '';

    #[After]
    protected function stopServer(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
        }
    }

    public function test_a_payment_is_booked_once_and_reversed_once(): void
    {
        $con = $this->serve();

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 1]], $this->bookPropertyTax());
        $this->assertSame([200, ['ok' => true, 'already_processed' => true, 'id_recibos' => 1]], $this->bookPropertyTax());
        $this->assertSame([['1', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
        $this->assertSame([200, ['ok' => true, 'already_reversed' => true]], $this->reverse(0));
    }

    public function test_only_a_higher_cycle_books_a_reversed_payment_again(): void
    {
        $con = $this->serve();
        $this->bookPropertyTax();
        $this->reverse(0);

        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(), 'A replay without a cycle is of cycle 0.');
        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(0));
        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookPropertyTax(1));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(0), 'Nor with cycle 1 booked.');

        $this->assertSame([200, ['ok' => true, 'already_reversed' => true]], $this->reverse(0), 'A late reversal of cycle 0 leaves cycle 1 alone.');
        $this->assertSame([['1', 'N', 'N', '0', '0', '1'], ['2', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(1));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(1));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1'], ['2', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
    }

    public function test_reversing_a_cycle_whose_booking_is_late_undoes_the_earlier_one_for_good(): void
    {
        $con = $this->serve();
        $this->bookPropertyTax(0);

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(1));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(1));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
    }

    public function test_a_payment_never_booked_has_nothing_to_reverse(): void
    {
        $con = $this->serve();

        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->reverse(0));
        $this->assertSame([['electronic_payment', '0', null, '1']], $this->rows($con, 'SELECT tipo_documento, ciclo, referencia, reversado_en IS NOT NULL FROM ams_registro_contable'));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(0), 'A booking that arrives after its reversal is over.');
        $this->assertSame(self::ALREADY_REVERSED, $this->bookIca(1), 'AMS does not say which kind of payment it reversed.');

        $this->bookPropertyTax(1);
        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->reverse(0, ['electronic_payment_id' => 'OTHER']));
        $this->assertSame([['S', 'electronic_payment', self::PAYMENT]], $this->rows($con, 'SELECT estado, origen_tipo, origen_id FROM tesoreciboscaja'));
    }

    public function test_a_booking_made_before_cycles_existed_is_reversed_and_booked_again(): void
    {
        $con = $this->serve();
        $this->createRegistriesWithoutCycles($con);
        $this->bookIca(1);
        $con->query('ALTER TABLE ams_ica_payment_vouchers DROP COLUMN booking_cycle, DROP COLUMN reversed_at');

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookIca(1));
        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookIca(1, 1));
    }

    public function test_a_closed_period_stops_the_reversal_of_the_user_ams_names(): void
    {
        $con = $this->serve();
        $this->bookPropertyTax();
        $con->query("UPDATE dominios SET valor_final = '2999-01-01'");

        $this->assertSame([422, ['error' => WriteGuard::CLOSED_PERIOD]], $this->reverse(0, ['user_document' => '1010']));
        $this->assertSame([422, ['error' => 'Falta el campo user_document.']], $this->reverse(0, ['user_document' => null]));
        $this->assertSame([['1', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));
        $this->assertSame([200, ['ok' => true, 'already_processed' => true, 'id_recibos' => 1]], $this->bookPropertyTax());

        $con->query("UPDATE dominios SET valor_final = '2000-01-01'");
        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['user_document' => '1010']));
    }

    public function test_without_a_user_the_period_must_be_open_for_someone(): void
    {
        $con = $this->serve();
        $con->query("UPDATE dominios SET valor_final = '2999-01-01'");
        $this->bookPropertyTax();
        $closed = [422, ['error' => WriteGuard::CLOSED_PERIOD]];

        $this->assertSame($closed, $this->reverse(0));
        $con->query("INSERT INTO usuarios VALUES ('2020', '1'), ('3030', '0')");
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '2020', ''), ('PERMISO_MODIFICA_DOC', '3030', '2000-01-01'), ('PERMISO_MODIFICA_DOC', '4040', '2000-01-01')");
        $this->assertSame($closed, $this->reverse(0), 'Nor does a user without a lock date, a disabled one or a deleted one open it.');
        $this->assertSame([['1', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));

        $con->query("UPDATE dominios SET valor_final = '" . date('Y-m-d') . "' WHERE valor_inicial = '2020'");
        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
    }

    public function test_a_closed_period_does_not_change_the_answer_when_nothing_is_written(): void
    {
        $con = $this->serve();
        $this->bookPropertyTax();
        $this->reverse(0);
        $con->query('DELETE FROM dominios');

        $this->assertSame([200, ['ok' => true, 'already_reversed' => true]], $this->reverse(0));
        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->reverse(0, ['electronic_payment_id' => 'OTHER']));
        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookPropertyTax(1), 'A booking is dated today and is not checked.');
    }

    public function test_a_voucher_in_a_closed_bank_reconciliation_is_not_reversed(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 9');

        $this->assertSame([422, ['error' => ComprobanteStore::IN_CLOSED_RECONCILIATION]], $this->reverse(0));
        $this->assertSame([['1', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));
        $this->assertSame(['1', 'S'], $this->liquidation($con));
    }

    public function test_an_ica_installment_is_given_back_and_can_be_booked_again(): void
    {
        $con = $this->serve();
        // The reversal copy a liquidation may have, which no payment touches.
        $con->query("INSERT INTO tesoindustria VALUES (50, '2025', '900', 900, 'R', 3, 0, '401', '04')");
        $this->bookIca(1);
        $this->assertSame(['1', 'S'], $this->liquidation($con));

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(['0', 'S'], $this->liquidation($con));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
        $this->assertSame([['0', 'R']], $this->rows($con, "SELECT pagos, estado FROM tesoindustria WHERE tipo_mov = '401'"));

        $this->assertSame([200, ['ok' => true, 'already_reversed' => true]], $this->reverse(0));
        $this->assertSame(self::ALREADY_REVERSED, $this->bookIca(1));
        $this->assertSame(['0', 'S'], $this->liquidation($con));

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookIca(1, 1));
        $this->assertSame(['1', 'S'], $this->liquidation($con));
    }

    public function test_reversing_the_last_ica_installment_reopens_the_liquidation(): void
    {
        $con = $this->serve();
        foreach ([1, 2, 3] as $installment) {
            $this->bookIca($installment, 0, "P{$installment}");
        }
        $this->assertSame(['3', 'P'], $this->liquidation($con));

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['electronic_payment_id' => 'P3']));
        $this->assertSame(['2', 'S'], $this->liquidation($con));

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 4]], $this->bookIca(3, 0, 'P4'), 'Another payment can pay it.');
        $this->assertSame(['3', 'P'], $this->liquidation($con));
    }

    public function test_an_ica_installment_with_later_ones_paid_is_refused_until_they_are_reversed(): void
    {
        $con = $this->serve();
        $this->bookIca(1, 0, 'P1');
        $this->bookIca(2, 0, 'P2');

        $this->assertSame(
            [422, ['error' => 'La liquidación de ICA 50 tiene cuotas posteriores pagadas (va en la 2); reviértalas antes que la cuota 1.']],
            $this->reverse(0, ['electronic_payment_id' => 'P1']),
        );
        $this->assertSame([['1', 'S', 'S', '1', '1', '1'], ['2', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));
        $this->assertSame(['2', 'S'], $this->liquidation($con));

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['electronic_payment_id' => 'P2']));
        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['electronic_payment_id' => 'P1']));
        $this->assertSame(['0', 'S'], $this->liquidation($con));
    }

    public function test_one_payment_of_several_ica_installments_is_reversed_whole(): void
    {
        $con = $this->serve();
        foreach ([1, 2, 3] as $installment) {
            $this->bookIca($installment);
        }

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(['0', 'S'], $this->liquidation($con));
        $this->assertSame([['N', 'electronic_payment', self::PAYMENT, '3']], $this->rows($con, 'SELECT estado, origen_tipo, origen_id, COUNT(*) FROM tesoreciboscaja GROUP BY estado, origen_tipo, origen_id'));
    }

    public function test_a_payment_whose_receipt_was_annulled_on_its_screen_is_over(): void
    {
        $con = $this->serve();
        $this->bookPropertyTax(0);
        $con->query("UPDATE comprobante_cab SET estado = '0'");
        $con->query("UPDATE tesoreciboscaja SET estado = 'N'");

        $this->assertSame(self::ALREADY_REVERSED, $this->bookPropertyTax(0));
        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookPropertyTax(1));
        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(1));
    }

    public function test_an_installment_that_arrives_after_the_reversal_of_its_payment_is_refused(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        $this->reverse(0);

        $this->assertSame(self::ALREADY_REVERSED, $this->bookIca(2), 'It was never booked, but its payment is over.');
        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'id_recibos' => 2]], $this->bookIca(1, 1));
        $this->assertSame(['1', 'S'], $this->liquidation($con));
    }

    public function test_an_installment_booked_while_its_payment_is_reversed_is_undone_too(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        // As if that booking had not finished: it has locked its payment, and its rows are not seen yet.
        $other = $this->secondConnection();
        $tables = ['ams_ica_payment_vouchers', 'ams_registro_contable'];
        foreach ($tables as $table) {
            $con->query("CREATE TABLE booked_{$table} AS SELECT * FROM {$table}");
            $con->query("DELETE FROM {$table}");
        }
        $other->begin_transaction();
        $other->query("SELECT 1 FROM ams_registro_contable WHERE tipo_documento = 'electronic_payment' AND documento = '" . self::PAYMENT . "' FOR UPDATE");
        foreach ($tables as $table) {
            $other->query("INSERT INTO {$table} SELECT * FROM booked_{$table}");
        }
        $this->commitShortly($other);

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(['0', 'S'], $this->liquidation($con));
        $this->assertSame([['1', 'N', 'N', '0', '0', '1']], $this->rows($con, self::RECEIPTS));
    }

    public function test_the_installment_of_an_annulled_ica_liquidation_is_refused(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        $con->query("UPDATE tesoindustria SET estado = 'R'");

        $this->assertSame(422, $this->reverse(0)[0]);
        $this->assertSame([['1', 'S', 'S', '1', '1', '1']], $this->rows($con, self::RECEIPTS));
    }

    public function test_a_receipt_annulled_on_its_screen_still_gives_the_ica_installment_back(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        // As CashReceiptAnnulment leaves it: voided and reopened, with the installment still counted.
        $con->query("UPDATE comprobante_cab SET estado = '0'");
        $con->query("UPDATE comprobante_det SET estado = '0'");
        $con->query("UPDATE tesoreciboscaja SET estado = 'N'");

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(['0', 'S'], $this->liquidation($con));
    }

    public function test_a_receipt_annulled_at_the_desk_gave_its_ica_installment_back_already(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        $this->bookIca(2, payment: '01JEXAMPLE0000000000000002');
        // As the desk leaves the second one now: voided, and its installment given back.
        ContabilizacionReciboCaja::voidReceipt($con, 2, WriteGuard::forAnyUser(new PeriodoCerrado($con)));
        $con->query('UPDATE tesoindustria SET pagos = 1');

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['electronic_payment_id' => '01JEXAMPLE0000000000000002']));
        $this->assertSame(['1', 'S'], $this->liquidation($con));

        // Paid again with another receipt, the count is of that one.
        $this->bookIca(2, payment: '01JEXAMPLE0000000000000003');
        ContabilizacionReciboCaja::voidReceipt($con, 3, WriteGuard::forAnyUser(new PeriodoCerrado($con)));
        $con->query('UPDATE tesoindustria SET pagos = 1');
        $this->bookIca(2, payment: '01JEXAMPLE0000000000000004');
        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0, ['electronic_payment_id' => '01JEXAMPLE0000000000000003']));
        $this->assertSame(['2', 'S'], $this->liquidation($con));
        $this->assertSame([['1', 'S'], ['2', 'N'], ['3', 'N'], ['4', 'S']], $this->rows($con, 'SELECT id_recibos, estado FROM tesoreciboscaja'));
    }

    public function test_the_reversal_of_a_receipt_staff_annulled_does_not_need_its_liquidation(): void
    {
        $con = $this->serve();
        $this->bookIca(1);
        ContabilizacionReciboCaja::voidReceipt($con, 1, WriteGuard::forAnyUser(new PeriodoCerrado($con)));
        $con->query("UPDATE tesoindustria SET estado = 'R'");

        $this->assertSame([200, ['ok' => true, 'reversed' => true]], $this->reverse(0));
        $this->assertSame(['1', 'R'], $this->liquidation($con));
    }

    public function test_invalid_requests_are_refused(): void
    {
        $this->serve();

        $this->assertSame([422, ['error' => 'Falta el campo electronic_payment_id.']], $this->post('electronic-payment-voucher-reversal', ['booking_cycle' => 0]));
        $this->assertSame([422, ['error' => 'Falta el campo booking_cycle.']], $this->post('electronic-payment-voucher-reversal', ['electronic_payment_id' => 'P1']));
        $this->assertSame([422, ['error' => 'booking_cycle debe ser un entero no negativo.']], $this->bookPropertyTax(-1));
        $this->assertSame([422, ['error' => 'booking_cycle debe ser un entero no negativo.']], $this->bookIca(1, -1));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->post('electronic-payment-voucher-reversal', [], 'wrong'));
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function bookPropertyTax(?int $cycle = null): array
    {
        $detail = ['type' => 'property', 'net_value' => 1000, 'interest' => 0, 'interest_discount' => 0, 'incentive_discount' => 0, 'total' => 1000];

        return $this->post('electronic-payment-voucher', [
            'electronic_payment_id' => self::PAYMENT, 'payable_type' => 'invoice', 'payable_consecutive' => 31, 'cadastral_code' => '010200030000',
            'payer_identification' => '900', 'amount' => 1000, 'debit_account' => '111005',
            'assessments' => [['fiscal_year' => (int) date('Y'), 'details' => [$detail]]],
            ...($cycle === null ? [] : ['booking_cycle' => $cycle]),
        ]);
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function bookIca(int $installment, ?int $cycle = null, string $payment = self::PAYMENT): array
    {
        return $this->post('ica-electronic-payment-voucher', [
            'electronic_payment_id' => $payment, 'id_industria' => 50, 'installment' => $installment, 'amount' => 300, 'debit_account' => '111005',
            ...($cycle === null ? [] : ['booking_cycle' => $cycle]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function reverse(int $cycle, array $input = []): array
    {
        return $this->post('electronic-payment-voucher-reversal', ['electronic_payment_id' => self::PAYMENT, 'booking_cycle' => $cycle, ...$input]);
    }

    /**
     * @return list<string|null>
     */
    private function liquidation(mysqli $con): array
    {
        return $this->rows($con, "SELECT pagos, estado FROM tesoindustria WHERE tipo_mov = '201'")[0];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function post(string $endpoint, array $body, string $token = self::TOKEN): array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAuthorization: Bearer {$token}",
            'content' => json_encode($body, JSON_THROW_ON_ERROR),
            'ignore_errors' => true,
        ]]);
        $response = (string) file_get_contents("http://{$this->address}/api/{$endpoint}.php", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
    }

    /**
     * Starts the endpoints on a free local port, connected to a new database.
     */
    private function serve(): mysqli
    {
        $con = $this->electronicPaymentDatabase();

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $this->address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $environment = [
            ...getenv(),
            'TENANCY_ENABLED' => 'false',
            'AMS_INBOUND_TOKEN' => self::TOKEN,
            'DB_HOST' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'DB_PORT' => getenv('PROPERTY_TAX_TEST_DB_PORT') ?: '3306',
            'DB_DATABASE' => (string) $this->database,
            'DB_USERNAME' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'DB_PASSWORD' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ];
        $discard = ['file', '/dev/null', 'w'];
        $server = proc_open([PHP_BINARY, '-S', $this->address, '-t', dirname(__DIR__, 5)], [['file', '/dev/null', 'r'], $discard, $discard], $pipes, null, $environment);
        $this->assertNotFalse($server);
        $this->server = $server;

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $connection = @stream_socket_client("tcp://{$this->address}", $code, $message, 1);
            if ($connection !== false) {
                fclose($connection);

                return $con;
            }
            usleep(50_000);
        }
        $this->fail('The test server did not start.');
    }
}
