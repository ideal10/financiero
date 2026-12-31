<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IndustriaComercio;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIca;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use mysqli;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract with AMS's ICA: api/ica-tax-posting.php books a
 * declaration's accrual, a correction's adjustment, a void and a slip's
 * receipt once per `posting_key`, balanced, in an open period. The script
 * runs in PHP's built-in server against the throwaway database.
 */
final class IcaTaxPostingEndpointTest extends TestCase
{
    use ElectronicPaymentTables;
    use OldAnswerKeys;

    private const string TOKEN = 'test-token';

    private const string VOUCHER = 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det';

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

    public function test_an_accrual_is_booked_once_as_a_balanced_type_3_voucher(): void
    {
        $con = $this->serve();

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'tipo_comp' => 3, 'numerotipo' => 1]], $this->post($this->accrual()));
        $this->assertSame([200, ['ok' => true, 'already_processed' => true, 'tipo_comp' => 3, 'numerotipo' => 1]], $this->post($this->accrual()));

        $this->assertSame([
            ['130508001', 665000.0, 0.0], ['410501', 0.0, 665000.0],
            ['130509001', 100000.0, 0.0], ['410502', 0.0, 100000.0],
            ['130510001', 13000.0, 0.0], ['410503', 0.0, 13000.0],
            ['240501', 50000.0, 0.0], ['130508001', 0.0, 50000.0],
        ], $this->voucher($con, 3, 1));
        $this->assertSame([['1']], $this->rows($con, "SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = 3 AND estado = '1'"));
    }

    public function test_an_adjustment_books_the_difference_both_ways_and_the_rounding(): void
    {
        $con = $this->serve();

        $response = $this->post($this->accrual([
            'posting_key' => 'ica_tax_declaration:B:voucher:0',
            'operation' => 'adjustment',
            'replaces_number' => 1,
            'lines' => [['code' => '04', 'amount' => '70000.00', 'label' => 'Industria y comercio'], ['code' => '05', 'amount' => '-10000.00', 'label' => 'Avisos y tableros']],
            'rounding_adjustment' => '400.00',
            'total' => '60400.00',
        ]));

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'tipo_comp' => 3, 'numerotipo' => 1]], $response);
        $this->assertSame([
            ['130508001', 70000.0, 0.0], ['410501', 0.0, 70000.0],
            ['410502', 10000.0, 0.0], ['130509001', 0.0, 10000.0],
            ['130508001', 400.0, 0.0], ['421005', 0.0, 400.0],
        ], $this->voucher($con, 3, 1));
    }

    public function test_a_void_reverses_the_voucher_once(): void
    {
        $con = $this->serve();
        $this->post($this->accrual());

        $this->assertSame([200, ['ok' => true, 'reversed' => true, 'already_reversed' => false, 'tipo_comp' => 2003, 'numerotipo' => 1]], $this->post($this->void()));
        $this->assertSame([200, ['ok' => true, 'already_reversed' => true, 'tipo_comp' => 2003, 'numerotipo' => 1]], $this->post($this->void()));
        $this->assertSame([200, ['ok' => true, 'already_reversed' => true, 'tipo_comp' => 2003, 'numerotipo' => 1]], $this->post($this->void(['posting_key' => 'other'])));
        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->post($this->void(['posting_key' => 'unknown', 'reverses_posting_key' => 'never-booked'])));

        $this->assertSame([['130508001', 0.0, 665000.0], ['410501', 665000.0, 0.0]], array_slice($this->voucher($con, 2003, 1), 0, 2));
    }

    public function test_a_declaration_voided_before_it_is_booked_never_is_and_its_next_cycle_is(): void
    {
        $con = $this->serve();
        // AMS names no booking when it knows of none: the void's own key says the document.
        $void = $this->void(['reverses_posting_key' => null]);

        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->post($void));
        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->post($void));
        $this->assertSame(409, $this->post($this->accrual())[0]);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'tipo_comp' => 3, 'numerotipo' => 1]], $this->post($this->accrual(['posting_key' => 'ica_tax_declaration:A:voucher:1'])));
        $this->assertSame([200, ['ok' => true, 'nothing_to_reverse' => true]], $this->post($this->void()), 'A late void of cycle 0 leaves cycle 1 alone.');
        $this->assertSame([['3']], $this->rows($con, 'SELECT tipo_comp FROM comprobante_cab'));
    }

    public function test_a_dry_run_answers_the_entries_and_writes_nothing(): void
    {
        $con = $this->serve();
        $receipt = $this->accrual(['posting_key' => 'payment_slip:S:voucher:0', 'operation' => 'receipt', 'slip' => ['number' => 7], 'debit_account' => '111005', 'lines' => [['code' => '04', 'amount' => '615000.00', 'label' => 'ICA']], 'total' => '615000.00']);

        foreach ([['130508001', '665000', $this->accrual()], ['130508001', '0', $receipt]] as [$account, $debit, $posting]) {
            [$status, $body] = $this->post($posting, headers: ['X-Bridge-Dry-Run: 1']);
            $this->assertSame([200, $account, $debit], [$status, $body['entries'][0]['account'] ?? null, $body['entries'][0]['debit'] ?? null]);
        }
        $this->assertSame(422, $this->post($this->void(), headers: ['X-Bridge-Dry-Run: 1'])[0]);
        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM tesoreciboscaja), (SELECT COUNT(*) FROM ams_registro_contable)'));
    }

    public function test_a_voucher_annulled_in_contabilidad_is_not_reversed_again(): void
    {
        $con = $this->serve();
        $this->post($this->accrual());
        $con->query("UPDATE comprobante_cab SET estado = '0'");

        $this->assertSame(409, $this->post($this->accrual())[0]);
        $this->assertSame([200, ['ok' => true, 'reversed' => true, 'already_reversed' => false, 'tipo_comp' => 0, 'numerotipo' => 0]], $this->post($this->void()));
        $this->assertSame([['3', '0']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab'));
    }

    public function test_a_declaration_with_nothing_to_book_writes_no_voucher(): void
    {
        $con = $this->serve();

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'tipo_comp' => 0, 'numerotipo' => 0]], $this->post($this->accrual(['lines' => [], 'total' => '0.00'])));
        $this->assertSame([200, ['ok' => true, 'reversed' => true, 'already_reversed' => false, 'tipo_comp' => 0, 'numerotipo' => 0]], $this->post($this->void()));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_a_receipt_is_booked_as_an_ica_cash_receipt_with_its_budget(): void
    {
        $con = $this->serve();

        $response = $this->post([
            'posting_key' => 'ica_tax_payment_slip:S:voucher:0',
            'operation' => 'receipt',
            'tercero' => '900123456',
            'date' => '2025-03-10',
            'declaration' => ['number' => 1, 'version' => 1, 'form_type' => 'annual', 'fiscal_year' => 2024, 'period' => null, 'income_code' => '04'],
            'slip' => ['number' => 7, 'installment' => null],
            'debit_account' => '111005',
            'lines' => [['code' => '04', 'amount' => '615000.00', 'label' => 'Industria y comercio'], ['code' => '05', 'amount' => '100000.00', 'label' => 'Avisos y tableros']],
            'rounding_adjustment' => '0.00',
            'user_document' => '1010',
        ]);

        $this->assertSame([200, ['ok' => true, 'already_processed' => false, 'tipo_comp' => 5, 'numerotipo' => 1]], $response);
        $this->assertSame([['1', '7', '715000', 'S', '2', 'ica_slip', 'S']], $this->rows($con, 'SELECT id_recibos, id_recaudo, valor, estado, tipo, origen_tipo, origen_id FROM tesoreciboscaja'));
        $this->assertSame([
            ['130508001', 0.0, 615000.0], ['111005', 615000.0, 0.0],
            ['130509001', 0.0, 100000.0], ['111005', 100000.0, 0.0],
        ], $this->voucher($con, 5, 1));
        $this->assertSame([['1.1.01.02.200', '615000', '04']], $this->rows($con, 'SELECT cuenta, valor, ingreso FROM pptorecibocajappto'));
        $this->assertSame([['04', '715000']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det'));
    }

    public function test_voiding_a_slip_annuls_its_receipt_with_its_voucher_and_keeps_its_budget(): void
    {
        $con = $this->serve();
        $receipt = $this->accrual(['posting_key' => 'payment_slip:S:voucher:0', 'operation' => 'receipt', 'slip' => ['number' => 7], 'debit_account' => '111005', 'lines' => [['code' => '04', 'amount' => '615000.00', 'label' => 'ICA']], 'total' => '615000.00']);
        $void = $this->void(['posting_key' => 'payment_slip:S:voucher_reversal:0', 'reverses_posting_key' => 'payment_slip:S:voucher:0']);
        $this->post($receipt);

        $this->assertSame([200, ['ok' => true, 'reversed' => true, 'already_reversed' => false, 'tipo_comp' => 0, 'numerotipo' => 0]], $this->post($void));
        $state = "SELECT r.estado, d.estado, (SELECT GROUP_CONCAT(tipo_comp, ' ', estado) FROM comprobante_cab), (SELECT GROUP_CONCAT(DISTINCT estado) FROM comprobante_det), (SELECT SUM(valor) FROM pptorecibocajappto) FROM tesoreciboscaja r JOIN tesoreciboscaja_det d ON d.id_recibos = r.id_recibos";
        $this->assertSame([['N', 'N', '5 0', '0', '615000']], $this->rows($con, $state));

        $this->assertSame(200, $this->post([...$receipt, 'posting_key' => 'payment_slip:S:voucher:1'])[0]);
        $this->assertSame([['1', 'N'], ['2', 'S']], $this->rows($con, 'SELECT id_recibos, estado FROM tesoreciboscaja'));
        // Staff annulled it first: there is nothing left to do.
        ContabilizacionReciboCaja::voidReceipt($con, 2, WriteGuard::forAnyUser(new PeriodoCerrado($con)));
        $this->assertSame([200, ['ok' => true, 'reversed' => true, 'already_reversed' => false, 'tipo_comp' => 0, 'numerotipo' => 0]], $this->post([...$void, 'posting_key' => 'payment_slip:S:voucher_reversal:1', 'reverses_posting_key' => 'payment_slip:S:voucher:1']));
    }

    public function test_what_cannot_be_booked_is_refused_and_nothing_is_written(): void
    {
        $con = $this->serve();

        $this->assertSame([422, ['error' => 'La línea «Retenciones» no tiene concepto contable de Financiero.']], $this->post($this->accrual([
            'lines' => [['code' => null, 'amount' => '-50000.00', 'label' => 'Retenciones']],
        ])));
        $this->assertSame([422, ['error' => 'Las líneas y el ajuste al peso suman 728000, no el total 700000.']], $this->post($this->accrual(['total' => '700000.00'])));
        $this->assertSame([422, ['error' => 'El concepto contable 99 (módulo 4) no tiene cuentas al 2025-03-01.', 'missing' => ['concepto 99']]], $this->post($this->accrual([
            'lines' => [['code' => '99', 'amount' => '1000.00', 'label' => 'Otro']],
            'total' => '1000.00',
        ])));
        $this->assertSame([422, ['error' => 'operation debe ser una de: '.implode(', ', ContabilizacionIca::OPERATIONS).'.']], $this->post($this->accrual(['operation' => 'other'])));

        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertSame([422, ['error' => WriteGuard::CLOSED_PERIOD]], $this->post($this->accrual()));

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM '.RegistroContable::TABLE));
    }

    public function test_the_inbound_token_is_required(): void
    {
        $con = $this->serve();

        $this->assertSame(403, $this->post($this->accrual(), 'wrong')[0]);
        $this->assertSame([], $this->rows($con, "SHOW TABLES LIKE 'ams\\_ica\\_tax%'"));
    }

    /**
     * Financiero's three ICA concepts (04, 05, 06) with a receivable and an
     * income account each, withholdings (P11) with one account, and
     * CUENTA_MILES for the rounding.
     */
    private function seedIcaConcepts(mysqli $con): void
    {
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '04'");
        foreach ([
            ['04', '130508001', true], ['04', '410501', false],
            ['05', '130509001', true], ['05', '410502', false],
            ['06', '130510001', true], ['06', '410503', false],
            ['P11', '240501', false],
        ] as [$concept, $account, $isDebit]) {
            $this->seedConceptAccount($con, $concept, $account, $isDebit);
        }
        $con->query("UPDATE conceptoscontables_det SET tipo = 'C'");
        $con->query("INSERT INTO dominios VALUES ('CUENTA_MILES', '421005', '')");
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function accrual(array $overrides = []): array
    {
        return [
            'posting_key' => 'ica_tax_declaration:A:voucher:0',
            'operation' => 'accrual',
            'tercero' => '900123456',
            'date' => '2025-03-01',
            'declaration' => ['number' => 1, 'version' => 1, 'form_type' => 'annual', 'fiscal_year' => 2024, 'period' => null, 'income_code' => '04'],
            'lines' => [
                ['code' => '04', 'amount' => '665000.00', 'label' => 'Impuesto de industria y comercio'],
                ['code' => '05', 'amount' => '100000.00', 'label' => 'Avisos y tableros'],
                ['code' => '06', 'amount' => '13000.00', 'label' => 'Sobretasa bomberil'],
                ['code' => 'P11', 'amount' => '-50000.00', 'label' => 'Retenciones'],
            ],
            'rounding_adjustment' => '0.00',
            'total' => '728000.00',
            'user_document' => '1010',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function void(array $overrides = []): array
    {
        return [
            'posting_key' => 'ica_tax_declaration:A:voucher_reversal:0',
            'operation' => 'void',
            'tercero' => '900123456',
            'date' => '2025-03-05',
            'declaration' => ['number' => 1, 'version' => 1, 'form_type' => 'annual', 'fiscal_year' => 2024, 'period' => null, 'income_code' => '04'],
            'reverses_posting_key' => 'ica_tax_declaration:A:voucher:0',
            'reason' => 'Error de digitación',
            'user_document' => '1010',
            ...$overrides,
        ];
    }

    /**
     * @return list<array{0: string, 1: float, 2: float}>
     */
    private function voucher(mysqli $con, int $type, int $number): array
    {
        $statement = $con->prepare(self::VOUCHER);
        $statement->bind_param('ii', $type, $number);
        $statement->execute();

        return array_map(
            fn (array $row): array => [(string) $row[0], (float) $row[1], (float) $row[2]],
            $statement->get_result()->fetch_all(MYSQLI_NUM),
        );
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  list<string>  $headers
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function post(array $body, string $token = self::TOKEN, array $headers = []): array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", ['Content-Type: application/json', "Authorization: Bearer {$token}", ...$headers]),
            'content' => json_encode($body, JSON_THROW_ON_ERROR),
            'ignore_errors' => true,
        ]]);
        $response = (string) file_get_contents("http://{$this->address}/api/ica-tax-posting.php", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
    }

    /**
     * Starts the endpoint on a free local port, connected to a new database.
     */
    private function serve(): mysqli
    {
        $con = $this->electronicPaymentDatabase();
        $this->seedIcaConcepts($con);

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
