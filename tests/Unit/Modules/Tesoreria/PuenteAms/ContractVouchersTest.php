<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use Modules\Tesoreria\PuenteAms\RegistroContable;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Http\ServesApiScripts;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;

/**
 * The example messages of the bridge contract that book a voucher, posted to
 * their scripts over the chart of Cubarral. What each account must end with
 * was worked out by hand from the example, in pesos: positive debited,
 * negative credited. Then what the daily comparison reads of it, and each one
 * with its amounts wrong.
 */
final class ContractVouchersTest extends TestCase
{
    use ElectronicPaymentTables;
    use GeneratesCases;
    use ServesApiScripts;

    private const string BANK = '111006001';

    private const string BRIDGE = '290503';

    /**
     * @return array<string, array{string, array<string, int>, array{string, string}}> the last: its amount, and what api/bridge-records.php says it debited and credited
     */
    public static function examples(): array
    {
        return [
            // 2025: 100,000 + (25,000 - 5,000) and 15,000 + 3,000. 2026: 110,000 - 11,000, 16,500 and 4,500. Charge: 12,000.
            'electronic payment' => ['electronic_payment_voucher', [
                self::BANK => 270_000, '419510001' => 11_000,
                '130507003' => -100_000, '410507002' => -20_000, '240719001' => -31_500, '240719002' => -3_000,
                '130507001' => -110_000, '410545001' => -4_500, '411090001' => -12_000,
            ], ['270000', '270000']],
            // The payment, 129,000, enters the bridge account; the two years, 258,000 with the earlier payment, leave it.
            'last agreement payment' => ['agreement_payment_voucher', [
                self::BANK => 129_000, self::BRIDGE => -129_000 + 258_000, '419510001' => 11_000,
                '130507003' => -100_000, '410507002' => -20_000, '240719001' => -31_500, '240719002' => -3_000,
                '130507001' => -110_000, '410545001' => -4_500,
            ], ['129000', '129000']],
            // The amount, 138,000, has 23,000 of interest that no settlement books.
            'forgiveness' => ['forgiveness_voucher', ['5101' => 100_000, '1101' => -100_000, '5103' => 15_000, '1103' => -15_000], ['115000', '115000']],
            'exemption' => ['exemption_voucher', ['5107' => 100_000, '1107' => -100_000, '5109' => 15_000, '1109' => -15_000], ['115000', '115000']],
            'ICA return' => ['ica_tax_posting', ['130508009' => 209_700, '410509' => -209_700, '130508001' => 300, '421005' => -300], ['210000', '210000']],
            // 100,000 of tax, 300,000 withheld and 5,000 of voluntary payment: the taxpayer is owed 200,000.
            'ICA return with a balance in favour' => ['ica_tax_posting_favor', [
                '130508009' => 100_000, '410509' => -100_000, '240501' => 300_000, '130508001' => -300_000 + 5_000, '410501' => -5_000,
            ], ['5000', '405000']],
            'ICA slip' => ['ica_tax_posting_receipt', [self::BANK => 210_000, '130508009' => -210_000], ['210000', '210000']],
        ];
    }

    /**
     * @param  array<string, int>  $expected
     * @param  array{string, string}  $compared
     */
    #[DataProvider('examples')]
    public function test_an_example_books_the_entries_worked_out_by_hand(string $message, array $expected, array $compared): void
    {
        $con = $this->serve();
        ksort($expected);
        $example = $this->example($message);
        $post = fn (string ...$headers): array => $this->post($example, $example['request'], ...$headers);

        [$status, $body] = $post('X-Bridge-Dry-Run: 1');
        $this->assertSame([200, 'would_book'], [$status, $body['outcome']], (string) json_encode($body));
        $this->assertSame($expected, $this->balances($body['entries']));

        [$status, $body] = $post();
        $this->assertSame([200, 'booked'], [$status, $body['outcome']], (string) json_encode($body));
        $saved = $con->query('SELECT cuenta AS account, CAST(valdebito AS CHAR) AS debit, CAST(valcredito AS CHAR) AS credit FROM comprobante_det')->fetch_all(MYSQLI_ASSOC);
        $this->assertSame($expected, $this->balances($saved));

        $booking = $this->call('bridge-records?kind=bookings')[1]['items'][0];
        $this->assertSame([$compared[0], $compared[1], $compared[1], true], [$booking['amount'], $booking['debit'], $booking['credit'], $booking['active']]);
    }

    /**
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function wrongAmounts(): array
    {
        $agreement = ['total' => '258000', 'paid_to_date' => '258000', 'settled_to_date' => '258000', 'is_final' => true];

        return [
            'the payment is a peso more than its parts' => ['electronic_payment_voucher', ['amount' => '270001'], 'data.amount_mismatch'],
            'the charge is a peso less' => ['electronic_payment_voucher', ['administrative_charge' => '11999'], 'data.amount_mismatch'],
            'a payment with cents' => ['electronic_payment_voucher', ['amount' => '270000.00'], 'data.payload_invalid'],
            'a payment that is a number' => ['electronic_payment_voucher', ['amount' => 270000], 'data.payload_invalid'],
            'a negative charge' => ['electronic_payment_voucher', ['administrative_charge' => '-12000'], 'data.payload_invalid'],
            'assessments that are not a list' => ['electronic_payment_voucher', ['assessments' => 'x'], 'data.payload_invalid'],
            'the last payment does not reach the total' => ['agreement_payment_voucher', ['agreement' => [...$agreement, 'paid_to_date' => '257999']], 'data.amount_mismatch'],
            'the last payment leaves a year unsettled' => ['agreement_payment_voucher', ['agreement' => [...$agreement, 'settled_to_date' => '138000']], 'data.amount_mismatch'],
            'the agreement was for more' => ['agreement_payment_voucher', ['agreement' => [...$agreement, 'total' => '258001']], 'data.amount_mismatch'],
            'how the agreement stands is not said' => ['agreement_payment_voucher', ['agreement' => null], 'data.payload_invalid'],
            'the agreement in cents' => ['agreement_payment_voucher', ['agreement' => [...$agreement, 'total' => 258000.5]], 'data.payload_invalid'],
            'an agreement payment with cents' => ['agreement_payment_voucher', ['amount' => '129000.50'], 'data.payload_invalid'],
            'an agreement payment of nothing' => ['agreement_payment_voucher', ['amount' => '0'], 'data.payload_invalid'],
            'the forgiveness is a peso less than its years' => ['forgiveness_voucher', ['amount' => '137999'], 'data.amount_mismatch'],
            'a forgiveness without its amount' => ['forgiveness_voucher', ['amount' => null], 'data.payload_invalid'],
            'only the principal of the exemption' => ['exemption_voucher', ['amount' => '115000'], 'data.amount_mismatch'],
            'the balance in favour is left out' => ['ica_tax_posting_favor', ['favor_balance' => null], 'data.amount_mismatch'],
            'the balance in favour is a cent off' => ['ica_tax_posting_favor', ['favor_balance' => '200000.01'], 'data.amount_mismatch'],
            'a return with fractions of a cent' => ['ica_tax_posting', ['total' => '210000.001'], 'data.payload_invalid'],
            'the slip is a peso more than its lines' => ['ica_tax_posting_receipt', ['total' => '210001'], 'data.amount_mismatch'],
            'the slip does not say what it collected' => ['ica_tax_posting_receipt', ['total' => null], 'data.payload_invalid'],
            'the slip has a rounding nobody would book' => ['ica_tax_posting_receipt', ['rounding_adjustment' => '300'], 'data.amount_mismatch'],
        ];
    }

    public function test_an_example_with_wrong_amounts_is_refused_and_nothing_is_written(): void
    {
        $con = $this->serve();

        foreach (self::wrongAmounts() as $case => [$message, $changes, $code]) {
            $example = $this->example($message);
            [$status, $body] = $this->post($example, [...$example['request'], ...$changes]);

            $this->assertSame([422, $code], [$status, $body['code'] ?? null], $case.': '.json_encode($body));
        }
        $this->assertNothingIsWritten($con);
    }

    public function test_a_charge_that_is_not_set_up_stops_the_payment_until_it_is(): void
    {
        $con = $this->serve();
        $example = $this->example('electronic_payment_voucher');
        $con->query("DELETE FROM tesoingresos_predial_det WHERE codigo = '01' AND concepto = '35'");

        [$status, $body] = $this->post($example, $example['request']);

        $this->assertSame([422, 'config.accounts_missing', ['concepto 35 del código de ingreso predial 01']], [$status, $body['code'], $body['missing']]);
        $this->assertNothingIsWritten($con);

        $con->query("INSERT INTO tesoingresos_predial_det VALUES ('01', '35', '1.1.02.02.015', '2022', '1.2.1.0.00')");
        $this->assertAnswer(200, ['outcome' => 'booked'], $this->post($example, $example['request']));
        $this->assertSame([['270000', '270000']], $this->rows($con, "SELECT r.valor, SUM(d.valdebito) FROM tesoreciboscaja r JOIN comprobante_det d ON d.tipo_comp = 5 AND d.numerotipo = r.id_recibos AND d.cuenta = '".self::BANK."'"));
    }

    public function test_an_agreement_payment_that_settles_only_a_year_with_nothing_to_pay_has_no_receipt(): void
    {
        $con = $this->serve();
        $example = $this->example('agreement_payment_voucher');
        $nothing = ['type' => 'property', 'gross_value' => '0', 'net_value' => '0', 'incentive_discount' => '0', 'interest' => '5000', 'interest_discount' => '5000', 'total' => '0'];

        $this->assertAnswer(200, ['outcome' => 'booked', 'id_recibos' => []], $this->post($example, [
            ...$example['request'],
            'settled_assessments' => [['fiscal_year' => 2024, 'details' => [$nothing]]],
            'agreement' => ['total' => '258000', 'paid_to_date' => '129000', 'settled_to_date' => '0', 'is_final' => false],
        ]));

        $this->assertSame([['34', '129000', '129000']], $this->rows($con, 'SELECT tipo_comp, total_debito, total_credito FROM comprobante_cab'));
    }

    public function test_a_write_off_concept_with_one_account_is_refused(): void
    {
        $con = $this->serve();
        $example = $this->example('forgiveness_voucher');
        $con->query("DELETE FROM conceptoscontables_det WHERE cuenta = '1101'");

        $this->assertAnswer(
            422,
            ['code' => 'config.accounts_missing', 'message' => 'El asiento no cuadra: débitos 115000 y créditos 15000. Revise las cuentas de los conceptos contables.'],
            $this->post($example, $example['request']),
        );
        $this->assertNothingIsWritten($con);
    }

    public function test_an_ams_older_than_the_contract_is_read_as_before(): void
    {
        $con = $this->serve();
        $endpoint = static fn (array $example): string => basename($example['path']);

        $payment = $this->example('electronic_payment_voucher');
        $this->assertAnswer(200, ['outcome' => 'booked'], $this->call($endpoint($payment), [...$payment['request'], 'amount' => 270000.0, 'administrative_charge' => 12000]));
        $agreement = $this->example('agreement_payment_voucher');
        $this->assertAnswer(200, ['outcome' => 'booked'], $this->call($endpoint($agreement), array_diff_key([...$agreement['request'], 'amount' => '129000.50'], ['agreement' => 0])));
        $forgiveness = $this->example('forgiveness_voucher');
        $this->assertAnswer(200, ['outcome' => 'booked'], $this->call($endpoint($forgiveness), array_diff_key($forgiveness['request'], ['amount' => 0])));

        $this->assertSame([['270000.00'], ['129000.50'], ['115000.00']], $this->rows($con, 'SELECT valor FROM '.RegistroContable::TABLE.' ORDER BY id'));
        $this->assertSame([['129000.5']], $this->rows($con, 'SELECT SUM(valdebito) FROM comprobante_det WHERE tipo_comp = 34'));
        // What does not add up would leave the receipt and the bank apart, whoever sends it.
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch'], $this->call($endpoint($forgiveness), [...$forgiveness['request'], 'forgiveness_consecutive' => 6, 'amount' => 1]));
    }

    private function assertNothingIsWritten(mysqli $con): void
    {
        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM tesoreciboscaja), (SELECT COUNT(*) FROM '.RegistroContable::TABLE.')'));
    }

    /**
     * @return array<string, mixed>
     */
    private function example(string $message): array
    {
        return json_decode((string) file_get_contents(dirname(__DIR__, 4)."/Fixtures/AmsBridge/v1/{$message}.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $example
     * @param  array<string, mixed>  $request
     * @return array{0: int, 1: array<mixed>}
     */
    private function post(array $example, array $request, string ...$headers): array
    {
        $sent = array_map(static fn (string $name, string $value): string => "{$name}: {$value}", array_keys($example['headers']), $example['headers']);

        return $this->call(basename($example['path']), $request, headers: [...$sent, ...$headers]);
    }

    private function serve(): mysqli
    {
        $con = $this->electronicPaymentDatabase();
        foreach ([
            "ALTER TABLE tesoparametros ADD COLUMN cuentapuente VARCHAR(20) NOT NULL DEFAULT '', ADD COLUMN cuentacaja VARCHAR(20) NOT NULL DEFAULT ''",
            "INSERT INTO tesoparametros VALUES ('N', 'N', 'N', '".self::BRIDGE."', '110501')",
            "INSERT INTO usuarios VALUES ('1000000001', '1')",
            "INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1000000001', '2000-01-01'), ('CUENTA_MILES', '421005', '')",
            'CREATE TABLE configbasica (nit VARCHAR(20), estado VARCHAR(1))',
            'DELETE FROM conceptoscontables_det',
            'DELETE FROM tesoingresos_predial_det',
            'DELETE FROM tesoingresos_predial',
        ] as $sql) {
            $con->query($sql);
        }

        // ICA's concepts are of type C, and share codes with the write-offs of type PR.
        foreach (['04' => ['130508001', '410501'], 'P01' => ['130508009', '410509'], 'P11' => [null, '240501']] as $concept => [$receivable, $other]) {
            if ($receivable !== null) {
                $this->seedConceptAccount($con, (string) $concept, $receivable, true);
            }
            $this->seedConceptAccount($con, (string) $concept, $other, false);
        }
        $con->query("UPDATE conceptoscontables_det SET tipo = 'C'");
        foreach (['01', '03', '07', '09'] as $concept) {
            $this->seedConceptAccount($con, $concept, "51{$concept}", true);
            $this->seedConceptAccount($con, $concept, "11{$concept}", false);
        }
        foreach (CubarralChart::ACCOUNTS as $concept => $accounts) {
            foreach ($accounts as [$account, $isDebit]) {
                $this->seedConceptAccount($con, (string) $concept, $account, $isDebit);
            }
        }
        foreach (['01', '02', '03', '04'] as $code) {
            $con->query("INSERT INTO tesoingresos_predial VALUES ('{$code}', 'PREDIAL')");
            foreach (CubarralChart::incomeConcepts($code) as $concept) {
                $con->query("INSERT INTO tesoingresos_predial_det VALUES ('{$code}', '{$concept['concept']}', '{$concept['budget_account']}', '2022', '{$concept['source']}')");
            }
        }
        $con->query(RegistroContable::CREATE_TABLE);
        $this->serveScripts();

        return $con;
    }
}
