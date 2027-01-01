<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Audit\AuditContext;
use Error;
use GuzzleHttp\Psr7\Response;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoGuardado;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredial;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredialRecorder;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\EstadosCuentaAms;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\FacturaVigenciasSaldadas;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAbono;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\NumeracionAbonos;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\SalidasSender;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\PredialChart;
use Tests\Unit\RunsMigration;

/**
 * Payments of the desk to an agreement, with an AMS that answers as the
 * contract says, or does not. Agreement 53 owes 2025 (138000) and 2026
 * (120000), of the account statement 300.
 */
final class AbonoPredialRecorderTest extends TestCase
{
    use FakesAmsAnswers;
    use PredialChart;
    use RunsMigration;

    private const string USER = '1010';

    private const string KEY = '7b0e4b9e-0000-4000-8000-000000000001';

    private const string OTHER_KEY = '7b0e4b9e-0000-4000-8000-000000000002';

    private const string CASH = '110505';

    private const string BANK = '111005';

    private const string BRIDGE = '240720';

    public function test_a_payment_that_settles_no_year_stays_here(): void
    {
        $con = $this->database();

        $saved = $this->pay($con, '100000.50');

        $this->assertEquals(new AbonoGuardado(1, ''), $saved);
        $this->assertSame([], $this->amsPaths());
        $this->assertSame([['53', '2026-12-29', '900000001', '100000.5', 'Abono Nro. 1', '201', 'S', 'caja', self::CASH, self::USER, '0', '0', self::KEY]], $this->rows($con, 'SELECT idacuerdo, fecha, tercero, valortotal, concepto, tipomovimiento, estado, recaudado, cuentabanco, usuario, cierre, recibo, clave FROM tesoabono'));
        $this->assertSame([[self::CASH, '100000.5', '0', '01'], [self::BRIDGE, '0', '100000.5', '01']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito, centrocosto FROM comprobante_det WHERE tipo_comp = 34 AND numerotipo = 1 ORDER BY id_det'));
        $this->assertSame([['34', '1', '2026-12-29', '100000.5']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, total FROM comprobante_cab'));
        $this->assertSame([['2025', 'S'], ['2026', 'S']], $this->rows($con, 'SELECT vigencia, estado FROM tesoacuerdopredial_det ORDER BY vigencia'));
        $this->assertSame([], $this->rows($con, 'SELECT id FROM ams_salidas'));
    }

    public function test_the_years_it_settles_become_an_ams_invoice_paid_by_a_receipt(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $saved = $this->pay($con, '258000', ['recaudado' => 'banco', 'cuenta' => self::BANK]);

        $this->assertEquals(new AbonoGuardado(1, 'aviso a AMS enviado'), $saved);
        $this->assertSame(['GET /account-statements/300', 'POST /authorized-invoices', 'POST /payment-receipts'], $this->amsPaths());
        $this->assertSame(self::contractExample('authorized_invoice')['request'], $this->amsBody(1));
        $this->assertSame(
            ['authorized_invoice', 1203, '258000', '258000', '0', '2026-12-30', 501],
            array_values(array_intersect_key($this->amsBody(2), array_flip(['document_type', 'consecutive', 'amount', 'received', 'desk_fee', 'collected_on', 'receipt_number']))),
        );

        $this->assertSame([['1203', '501', 'banco', self::BANK]], $this->rows($con, 'SELECT cierre, recibo, recaudado, cuentabanco FROM tesoabono'));
        $this->assertSame([['2025', '010000010001000', '138000', 'S', '201'], ['2026', '010000010001000', '120000', 'S', '201']], $this->rows($con, 'SELECT vigencia, codcatastral, valor, estado, tipomovimiento FROM tesoabono_det ORDER BY vigencia'));
        $this->assertSame([['2025', 'P'], ['2026', 'P']], $this->rows($con, 'SELECT vigencia, estado FROM tesoacuerdopredial_det ORDER BY vigencia'));
        $this->assertSame([['S'], ['S']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
        $this->assertSame(
            [['501', '1203', '258000', '2026-12-30', 'banco', self::BANK, 'ANA', 'S', 'Años liquidados: 2025 2026', 'agreement_payment', '1']],
            $this->rows($con, 'SELECT id_recibos, id_recaudo, valor, fecha, recaudado, cuentabanco, usuario, estado, descripcion, origen_tipo, origen_id FROM tesoreciboscaja'),
        );

        // The money enters the bridge account and leaves it for the incomes of the years.
        $this->assertSame([['5', '501', '2026-12-30'], ['34', '1', '2026-12-29']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha FROM comprobante_cab ORDER BY tipo_comp'));
        $this->assertSame([['5', '258000', '0'], ['34', '0', '258000']], $this->rows($con, 'SELECT tipo_comp, SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE cuenta = '.self::BRIDGE.' GROUP BY tipo_comp ORDER BY tipo_comp'));
        $this->assertSame([], $this->rows($con, 'SELECT tipo_comp FROM comprobante_det GROUP BY tipo_comp HAVING SUM(valdebito) <> SUM(valcredito)'));
        $this->assertSame([['fin:desk:'.self::KEY.':annul', 'resuelto', '0'], ['fin:receipt:501:0', 'enviado', '1']], $this->rows($con, 'SELECT llave, estado, intentos FROM ams_salidas ORDER BY id'));
        $this->assertTrue((new CopiaLiquidacion($con))->isCollected(1203));
    }

    /** The years are settled from the oldest one, each whole, with what earlier payments left over. */
    public function test_a_later_payment_settles_with_what_was_left_over(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025]);
        $this->pay($con, '150000');
        $this->assertSame(['01JGF0000000000000000000A1'], $this->amsBody(1)['assessment_ids']);
        $this->assertSame([['2025', 'P'], ['2026', 'S']], $this->rows($con, 'SELECT vigencia, estado FROM tesoacuerdopredial_det ORDER BY vigencia'));

        $this->amsWillSettle([2026], 1204);
        $saved = $this->pay($con, '108000', ['clave' => self::OTHER_KEY]);

        $this->assertSame(2, $saved->number);
        $this->assertSame(['01JGF0000000000000000000A2'], $this->amsBody(4)['assessment_ids']);
        $this->assertSame([['1', '1203', '501'], ['2', '1204', '502']], $this->rows($con, 'SELECT id_abono, cierre, recibo FROM tesoabono ORDER BY id_abono'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT SUM(valdebito) - SUM(valcredito) FROM comprobante_det WHERE cuenta = '.self::BRIDGE));
    }

    /** What AMS says each year is worth is booked, whatever the agreement has. */
    public function test_the_amounts_are_those_of_ams(): void
    {
        $con = $this->database();
        $con->query('UPDATE tesoacuerdopredial_det SET valtotal = valtotal - 0.6');
        $this->amsWillSettle([2025, 2026]);

        $this->pay($con, '257998');

        $this->assertSame([['258000']], $this->rows($con, 'SELECT valor FROM tesoreciboscaja'));
        $this->assertSame([['138000'], ['120000']], $this->rows($con, 'SELECT valor FROM tesoabono_det ORDER BY vigencia'));
    }

    public function test_more_than_what_is_owed_is_not_received(): void
    {
        $con = $this->database();

        $this->assertRefused('El valor del abono no puede superar a la deuda actual (258000).', false, fn () => $this->pay($con, '258000.01'));
        $this->pay($con, '100000');
        $this->assertRefused('El valor del abono no puede superar a la deuda actual (158000).', false, fn () => $this->pay($con, '158001', ['clave' => self::OTHER_KEY]));
        $this->assertSame([], $this->amsPaths());
    }

    public function test_what_is_missing_here_is_known_before_ams_is_asked(): void
    {
        $con = $this->database();
        $pay = fn (array $input = []) => $this->pay($con, '258000', $input);

        $this->assertRefused('El acuerdo 99 no existe o no está activo.', false, static fn () => $pay(['acuerdo' => '99']));
        $this->assertRefused('La cuenta bancaria no existe o está inactiva.', false, static fn () => $pay(['recaudado' => 'banco', 'cuenta' => '999']));
        $con->query("UPDATE dominios SET valor_final = '2026-12-30' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertRefused(null, false, $pay);
        $con->query("UPDATE dominios SET valor_final = '2020-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $con->query("UPDATE tesoparametros SET cuentapuente = ''");
        $this->assertRefused('Falta la cuenta puente en Parametrización › Parámetros Tesorería.', false, $pay);

        $this->assertSame([], $this->amsPaths());
        $this->assertNothingSaved($con);
        $this->assertSame([], $this->rows($con, 'SELECT id FROM ams_salidas'));
    }

    /** The answer of the screen was lost and the person saves again. */
    public function test_saving_it_twice_is_one_payment(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025, 2026]);
        $first = $this->pay($con, '258000');
        $calls = count($this->amsCalls);

        $this->assertEquals($first, $this->pay($con, '258000'));

        $this->assertCount($calls, $this->amsCalls);
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesoabono'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesoreciboscaja'));
    }

    /**
     * The answer was lost, and the person goes on with another payment without
     * opening the screen again: it is not taken for the first one.
     *
     * @param  array<string, string>  $input
     */
    #[DataProvider('otherPayments')]
    public function test_the_key_of_a_saved_payment_is_not_used_for_another(string $amount, array $input): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 54, 'codcatastral' => '010000010001001', 'tercero' => '900000001', 'recibo' => '301', 'vigencia' => '2026', 'valor_pago' => 90000, 'estado' => 'S']);
        $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 54, 'vigencia' => '2026', 'valtotal' => 90000, 'estado' => 'S']);
        $this->pay($con, '1000');

        $this->assertRefused('La pantalla ya guardó el abono 1 (acuerdo 53, $1,000.00), que no es este. Si este falta, guárdelo otra vez.', true, fn () => $this->pay($con, $amount, $input));

        $this->assertSame([['1', '1000']], $this->rows($con, 'SELECT id_abono, valortotal FROM tesoabono'));
        $this->assertSame(2, $this->pay($con, $amount, ['clave' => self::OTHER_KEY] + $input)->number);
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function otherPayments(): array
    {
        return [
            'of another agreement' => ['1000', ['acuerdo' => '54']],
            'of another amount' => ['1000.01', []],
            'of another day' => ['1000', ['fecha' => '2026-12-28']],
            'in a bank' => ['1000', ['recaudado' => 'banco', 'cuenta' => self::BANK]],
        ];
    }

    /** Both clicks got the same invoice; the second waits for the number of the first. */
    public function test_two_clicks_at_once_are_one_payment(): void
    {
        $con = $this->database();
        $this->pay($con, '1000', ['clave' => self::OTHER_KEY]);
        (new SalidasRepository($con))->createTable();
        $this->amsWillAnswerStatement();
        $this->amsAnswers->append(function (): Response {
            $other = $this->secondConnection();
            $other->begin_transaction();
            $this->assertSame(2, (new NumeracionAbonos($other))->next());
            $this->assertTrue((new FacturaVigenciasSaldadas($other, $this->ams(), new EstadosCuentaAms($this->amsPropertyTax())))->keep(self::KEY));
            $other->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco, recibo, clave)
                VALUES (2, 53, '2026-12-29', '900000001', 257000, 'x', 'S', '201', 1203, 'caja', '', '', 501, '".self::KEY."')");
            $this->commitShortly($other);

            return new Response(201, [], json_encode(self::contractExample('authorized_invoice')['answers'][1]['body'], JSON_THROW_ON_ERROR));
        });

        $this->assertSame(2, $this->pay($con, '257000')->number);

        $this->assertSame([['1'], ['2']], $this->rows($con, 'SELECT id_abono FROM tesoabono ORDER BY id_abono'));
        $this->assertSame([], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'), 'The other one saves it.');
        $this->assertSame([['resuelto']], $this->rows($con, 'SELECT estado FROM ams_salidas'));
    }

    /** AMS made the invoice, but its answer never came: the same key gets it back. */
    public function test_when_the_answer_is_lost_the_same_key_tries_again(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillNotAnswer();

        $this->assertRefused('AMS no responde. Intente de nuevo en unos minutos.', false, fn () => $this->pay($con, '258000'));

        $this->assertNothingSaved($con);
        $this->assertArmed($con);
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->flush($con), 'It is not due yet.');

        $con->query('UPDATE ams_salidas SET proximo_intento = NOW() + INTERVAL 5 SECOND');
        $this->amsWillAnswerStatement();
        $this->amsAnswers->append(function () use ($con): Response {
            $this->assertArmed($con);

            return new Response(201, [], json_encode(self::contractExample('authorized_invoice')['answers'][1]['body'], JSON_THROW_ON_ERROR));
        });
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->pay($con, '258000');

        $this->assertSame($this->amsCalls[1]['request']->getHeaderLine('Idempotency-Key'), $this->amsCalls[3]['request']->getHeaderLine('Idempotency-Key'));
        $this->assertSame([['1', '1203']], $this->rows($con, 'SELECT id_abono, cierre FROM tesoabono'));
        $this->assertSame([['resuelto'], ['enviado']], $this->rows($con, 'SELECT estado FROM ams_salidas ORDER BY id'));
    }

    /** Nobody came back: the annulment leaves alone, whether AMS has the invoice or not. */
    public function test_when_the_process_dies_the_annulment_leaves_by_itself(): void
    {
        foreach (['recorded', 'nothing_to_reverse'] as $outcome) {
            $con = $this->database();
            $this->amsCalls = [];
            $this->amsWillAnswerStatement();
            $this->amsAnswers->append(static fn () => throw new Error('killed'));
            try {
                $this->pay($con, '258000');
                $this->fail('It was killed.');
            } catch (Error $e) {
                $this->assertSame('killed', $e->getMessage());
            }
            $this->assertArmed($con);

            $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
            $this->amsWillAnswerAs('invoice_annulment', $outcome);
            $this->assertSame(['sent' => 1, 'failed' => 0], $this->flush($con));

            $example = self::contractExample('invoice_annulment');
            $this->assertSame([$example['request'], $example['headers']['Idempotency-Key']], [$this->amsBody(1), $this->amsCalls[1]['request']->getHeaderLine('Idempotency-Key')]);
            $this->assertSame([['enviado', $example['content_hash']]], $this->rows($con, 'SELECT estado, huella FROM ams_salidas'));
            $this->assertNothingSaved($con);
        }
    }

    /** The screen comes back after its annulment left: nothing is asked with that key again. */
    public function test_a_key_whose_annulment_left_is_spent(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillNotAnswer();
        $this->assertRefused(null, false, fn () => $this->pay($con, '258000'));
        $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        $this->amsWillAnswerAs('invoice_annulment', 'nothing_to_reverse');
        $this->flush($con);

        $this->amsWillAnswerStatement();
        $this->assertRefused('El intento anterior se demoró demasiado y su liquidación se anuló en AMS. Guarde el abono otra vez.', true, fn () => $this->pay($con, '258000'));
        $this->assertSame('GET /account-statements/300', $this->amsPaths()[3]);
        $this->assertCount(4, $this->amsCalls);

        $this->amsWillSettle([2025, 2026]);
        $this->assertSame(1, $this->pay($con, '258000', ['clave' => self::OTHER_KEY])->number);
    }

    /** Its annulment failed once and waits for an hour: AMS would refuse the years until it leaves. */
    public function test_the_annulment_of_a_spent_key_does_not_wait(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillNotAnswer();
        $this->assertRefused(null, false, fn () => $this->pay($con, '258000'));
        $con->query('UPDATE ams_salidas SET intentos = 5, proximo_intento = NOW() + INTERVAL 1 HOUR');

        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');
        $this->assertRefused(null, true, fn () => $this->pay($con, '258000'));

        $this->assertSame([['enviado']], $this->rows($con, 'SELECT estado FROM ams_salidas'));
    }

    /** The years of the invoice are the ones marked as paid: it cannot be of others. */
    public function test_an_invoice_of_other_years_is_not_used(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillAnswer(201, $this->invoiceOf([2025], 1203));
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');

        $this->assertRefused('AMS creó la liquidación con otras vigencias.', true, fn () => $this->pay($con, '258000'));

        $this->assertNothingSaved($con);
        $this->assertSame('POST /invoice-annulments', $this->amsPaths()[2]);
    }

    /** `recibo` is corrected by hand, and older releases kept other numbers in it. */
    public function test_the_statement_of_another_property_is_not_used(): void
    {
        $con = $this->database();
        $this->amsWillAnswer(200, $this->statement('019999990001000'));

        $this->assertRefused('El estado de cuenta 300 de AMS no es del predio 010000010001000 del acuerdo. Corrija tesoacuerdopredial.recibo antes de registrar el abono.', false, fn () => $this->pay($con, '258000'));

        $this->assertSame(['GET /account-statements/300'], $this->amsPaths());
        $this->assertNothingSaved($con);
    }

    /** comun.inc turns the errors of mysqli off for the legacy screens. */
    public function test_a_line_that_cannot_be_written_undoes_it_all_on_a_legacy_screen(): void
    {
        $con = $this->database();
        $con->query("CREATE TRIGGER refuse BEFORE INSERT ON tesoreciboscaja_det FOR EACH ROW SIGNAL SQLSTATE '45000'");
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');
        $log = ini_set('error_log', '/dev/null');
        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            $this->assertRefused('No se guardó el abono: ocurrió un error inesperado. Intente de nuevo.', true, fn () => $this->pay($con, '258000'));
        } finally {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            ini_set('error_log', (string) $log);
        }

        $this->assertNothingSaved($con);
    }

    /** The annulment left while AMS was making the invoice: the payment is not saved on an annulled one. */
    public function test_an_invoice_whose_annulment_left_meanwhile_is_not_used(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsAnswers->append(function () use ($con): Response {
            $con->query("UPDATE ams_salidas SET estado = 'enviado', intentos = 1");

            return new Response(201, [], json_encode(self::contractExample('authorized_invoice')['answers'][0]['body'], JSON_THROW_ON_ERROR));
        });

        $this->assertRefused('No se guardó el abono: El intento anterior se demoró demasiado y su liquidación se anuló en AMS. Guarde el abono otra vez.', true, fn () => $this->pay($con, '258000'));

        $this->assertNothingSaved($con);
    }

    /** The request arrives in AMS after its annulment. */
    public function test_a_creation_that_arrives_after_its_annulment_is_refused(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'booking_reversed');
        $this->amsWillAnswerAs('invoice_annulment', 'nothing_to_reverse');

        $this->assertRefused('La reversión de este registro ya se recibió.', true, fn () => $this->pay($con, '258000'));

        $this->assertNothingSaved($con);
        $this->assertSame('POST /invoice-annulments', $this->amsPaths()[2]);
    }

    /** Nothing of a payment that fails is left, here or in AMS. */
    public function test_a_save_that_fails_annuls_the_invoice_at_once(): void
    {
        $con = $this->database();
        $this->takeMessageKey($con, 'fin:receipt:501:0');
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');

        $log = ini_set('error_log', '/dev/null');
        $this->assertRefused('No se guardó el abono: ocurrió un error inesperado. Intente de nuevo.', true, fn () => $this->pay($con, '258000'));
        ini_set('error_log', (string) $log);

        $this->assertNothingSaved($con);
        $this->assertSame('POST /invoice-annulments', $this->amsPaths()[2]);
        $this->assertSame([['enviado']], $this->rows($con, "SELECT estado FROM ams_salidas WHERE tipo = 'invoice_annulment'"));
    }

    public function test_a_year_without_its_accounts_is_not_saved_by_halves(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM conceptoscontables_det');
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');
        $this->amsWillNotAnswer();

        $message = $this->assertRefused(null, true, fn () => $this->pay($con, '258000'));

        $this->assertStringStartsWith('No se guardó el abono: ', $message);
        $this->assertStringNotContainsString('inesperado', $message);
        $this->assertNothingSaved($con);
        $this->assertSame([['pendiente', '1']], $this->rows($con, 'SELECT estado, intentos FROM ams_salidas'), 'The cron sends it again.');
    }

    /** Another desk paid the same agreement meanwhile: what this one settles has changed. */
    public function test_a_payment_saved_meanwhile_is_seen(): void
    {
        $con = $this->database();
        $this->amsWillAnswerStatement();
        $this->amsAnswers->append(function (): Response {
            $other = $this->secondConnection();
            $other->begin_transaction();
            $number = (new NumeracionAbonos($other))->next();
            $other->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco)
                VALUES ({$number}, 53, '2026-12-29', '900000001', 120000, 'x', 'S', '201', 0, 'caja', '', '')");
            $this->commitShortly($other);

            return new Response(201, [], json_encode($this->invoiceOf([2025], 1203), JSON_THROW_ON_ERROR));
        });
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');

        $this->assertRefused('No se guardó el abono: El acuerdo recibió otro abono mientras se guardaba este. Recargue la pantalla y revíselo.', true, fn () => $this->pay($con, '138000'));

        $this->assertSame([['1', '120000']], $this->rows($con, 'SELECT id_abono, valortotal FROM tesoabono'));
        $this->assertSame([], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'));
        $this->assertSame('POST /invoice-annulments', $this->amsPaths()[2]);
    }

    public function test_a_reversal_owes_the_years_again_and_annuls_the_invoice(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025, 2026]);
        $this->pay($con, '258000', ['recaudado' => 'banco', 'cuenta' => self::BANK]);
        $before = count($this->amsCalls);
        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025, 2026], 1203)['years'], 'amount' => '258000']);
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');

        $this->assertEquals(new AbonoGuardado(2, 'aviso a AMS enviado'), $this->reverse($con, 1));

        $this->assertSame(['GET /documents/1203', 'POST /payment-receipt-reversals', 'POST /invoice-annulments'], array_slice($this->amsPaths(), $before), 'AMS does not annul a paid one.');
        $this->assertSame(['fin:receipt:501:0', 501], [$this->amsBody($before + 1)['receipt_key'], $this->amsBody($before + 1)['receipt_number']]);
        $annulment = $this->amsBody($before + 2);
        $key = $this->amsCalls[$before + 2]['request']->getHeaderLine('Idempotency-Key');
        $this->assertSame(['authorized_invoice', 1203], [$annulment['document_type'], $annulment['consecutive']]);
        $this->assertSame(str_replace(':annul', ':invoice', $key), $annulment['invoice_key']);
        $this->assertStringNotContainsString(self::KEY, $key, 'The armed one was closed and its key is not used again.');

        $this->assertSame([['1', '201', 'N', '2026-12-29'], ['2', '401', 'S', '2026-12-30']], $this->rows($con, 'SELECT id_abono, tipomovimiento, estado, fecha FROM tesoabono ORDER BY id_abono'));
        $this->assertSame([['258000', '1203', '501', 'banco', self::BANK, 'Se devuelve']], $this->rows($con, 'SELECT valortotal, cierre, recibo, recaudado, cuentabanco, concepto FROM tesoabono WHERE id_abono = 2'));
        $this->assertSame([['1', '2025', 'N'], ['1', '2026', 'N'], ['2', '2025', 'S'], ['2', '2026', 'S']], $this->rows($con, 'SELECT id_abono, vigencia, estado FROM tesoabono_det ORDER BY id'));
        $this->assertSame([['S'], ['S']], $this->rows($con, 'SELECT estado FROM tesoacuerdopredial_det'));
        $this->assertSame([['N'], ['N']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoreciboscaja'));
        $this->assertSame([['5', '501', '2026-12-30'], ['34', '1', '2026-12-29'], ['2005', '501', '2026-12-30'], ['2034', '2', '2026-12-30']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha FROM comprobante_cab ORDER BY tipo_comp'));
        $this->assertSame([], $this->rows($con, 'SELECT cuenta FROM comprobante_det GROUP BY cuenta HAVING SUM(valdebito) <> SUM(valcredito)'));
        $this->assertFalse((new CopiaLiquidacion($con))->isCollected(1203));

        $this->assertRefused('El abono 1 no existe o ya fue reversado.', false, fn () => $this->reverse($con, 1));
        $this->amsWillSettle([2025, 2026], 1204);
        $this->assertSame(3, $this->pay($con, '258000', ['clave' => self::OTHER_KEY])->number, 'The years can be settled again.');
    }

    /** AMS may have sent the invoice for the copy before the payment was saved: the cash desk would offer it. */
    public function test_the_copy_of_the_invoice_follows_the_payment(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 1203, 'codigocatastral' => '010000010001000', 'estado' => 'S']);
        $state = fn (): string => $this->rows($con, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = 1203')[0][0];
        $this->amsWillSettle([2025, 2026]);

        $this->pay($con, '258000');
        $this->assertSame('P', $state());

        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025, 2026], 1203)['years']]);
        $this->amsWillNotAnswer();
        $this->reverse($con, 1);
        $this->assertSame('N', $state());
    }

    /** The invoice was in the copy before the payment was saved, and a cash desk collected it. */
    public function test_an_invoice_another_receipt_collected_is_not_used(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado, valor, origen_tipo, origen_id) VALUES (77, 1203, '1', 'S', 258000, 'authorized_invoice', '1203')");
        $this->amsWillAnswerStatement();
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');
        $this->amsWillAnswerAs('invoice_annulment', 'document_paid');
        $log = ini_set('error_log', '/dev/null');

        $this->assertRefused('No se guardó el abono: La liquidación 1203 de las vigencias que salda ya se recaudó en otro recibo de caja.', true, fn () => $this->pay($con, '258000'));

        ini_set('error_log', (string) $log);
        $this->assertSame([], $this->rows($con, 'SELECT id_abono FROM tesoabono'));
        $this->assertSame([['77']], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'));
    }

    public function test_a_payment_that_settled_no_year_is_reversed_without_ams(): void
    {
        $con = $this->database();
        $this->pay($con, '100000');

        $this->assertEquals(new AbonoGuardado(2, ''), $this->reverse($con, 1));

        $this->assertSame([], $this->amsPaths());
        $this->assertSame([[self::BRIDGE, '100000', '0'], [self::CASH, '0', '100000']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 2034 AND numerotipo = 2 ORDER BY cuenta DESC'));
    }

    /** AMS is not even asked. The payments of other agreements, and the reversed ones, do not count. */
    public function test_only_the_newest_payment_of_an_agreement_is_reversed(): void
    {
        $con = $this->database();
        $this->pay($con, '1000');
        $this->pay($con, '2000', ['clave' => self::OTHER_KEY]);
        $con->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco, recibo) VALUES (3, 54, '2026-12-30', '1', 1, 'x', 'S', '201', 0, 'caja', '', '', 0)");

        $this->assertRefused('Solo se puede reversar el último abono del acuerdo 53, que es el 2.', false, fn () => $this->reverse($con, 1));
        $this->assertSame([], $this->amsPaths());
        $this->assertSame([['1', 'S'], ['2', 'S'], ['3', 'S']], $this->rows($con, 'SELECT id_abono, estado FROM tesoabono ORDER BY id_abono'));

        $this->assertSame([4, 5], [$this->reverse($con, 2)->number, $this->reverse($con, 1)->number]);
    }

    public function test_a_payment_saved_while_ams_answers_is_reversed_first(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025]);
        $this->pay($con, '150000');
        $this->amsAnswers->append(function (): Response {
            $other = $this->secondConnection();
            $other->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco, recibo) VALUES (2, 53, '2026-12-30', '1', 1, 'x', 'S', '201', 0, 'caja', '', '', 0)");

            return new Response(200, [], json_encode(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025], 1203)['years']] + self::contractExample('document')['answers'][0]['body'], JSON_THROW_ON_ERROR));
        });

        $this->assertRefused('No se reversó el abono: Solo se puede reversar el último abono del acuerdo 53, que es el 2.', false, fn () => $this->reverse($con, 1));

        $this->assertSame([['1', 'S'], ['2', 'S']], $this->rows($con, 'SELECT id_abono, estado FROM tesoabono ORDER BY id_abono'));
    }

    /** It is reversed here all the same, and AMS hears of it when it is back. */
    public function test_a_reversal_waits_for_ams_in_the_outbox(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025, 2026]);
        $this->pay($con, '258000');
        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025, 2026], 1203)['years']]);
        $this->amsWillNotAnswer();

        $this->assertSame('aviso a AMS pendiente', $this->reverse($con, 1)->notice);

        $this->assertSame([['authorized_invoice:1203', 'payment_receipt_reversal', 'pendiente'], ['authorized_invoice:1203', 'invoice_annulment', 'pendiente']], $this->rows($con, "SELECT grupo, tipo, estado FROM ams_salidas WHERE estado = 'pendiente' ORDER BY id"));
    }

    public function test_two_reversals_at_once_are_one(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025, 2026]);
        $this->pay($con, '258000');
        $this->amsAnswers->append(function (): Response {
            $other = $this->secondConnection();
            $other->begin_transaction();
            (new NumeracionAbonos($other))->next();
            $other->query("UPDATE tesoabono SET estado = 'N' WHERE id_abono = 1");
            $this->commitShortly($other);

            return new Response(200, [], json_encode(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025, 2026], 1203)['years']] + self::contractExample('document')['answers'][0]['body'], JSON_THROW_ON_ERROR));
        });

        $this->assertRefused('No se reversó el abono: El abono 1 no existe o ya fue reversado.', false, fn () => $this->reverse($con, 1));

        $this->assertSame([['5'], ['34']], $this->rows($con, 'SELECT tipo_comp FROM comprobante_cab ORDER BY tipo_comp'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT id_abono FROM tesoabono'));
    }

    /** One from before the keys, whose invoice was already annulled in AMS. */
    public function test_an_invoice_already_annulled_is_left_alone(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado, valor, descripcion) VALUES (77, 900, '1', 'S', 138000, 'Años liquidados: 2025')");
        $con->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco, recibo) VALUES (7, 53, '2026-01-10', '900000001', 138000, 'x', 'S', '201', 900, 'caja', '', '', 77)");
        $con->query("INSERT INTO tesoabono_det (id_abono, vigencia, codcatastral, valor, estado, tipomovimiento) VALUES (7, '2025', '010000010001000', 138000, 'S', '201')");
        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 900, 'state' => 'annulled', 'years' => $this->invoiceOf([2025], 900)['years']]);
        $this->amsWillAnswerAs('payment_receipt_reversal', 'nothing_to_reverse');

        $this->assertSame([8, 'aviso a AMS enviado'], array_values((array) $this->reverse($con, 7)));

        $this->assertSame(['GET /documents/900', 'POST /payment-receipt-reversals'], $this->amsPaths());
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoreciboscaja WHERE id_recibos = 77'));
    }

    public function test_nothing_is_reversed_when_ams_cannot_say_what_the_invoice_is(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025, 2026]);
        $this->pay($con, '258000');
        $this->amsWillNotAnswer();

        $this->assertRefused('AMS no responde. Intente de nuevo en unos minutos.', false, fn () => $this->reverse($con, 1));

        $this->assertSame([['1', 'S']], $this->rows($con, 'SELECT id_abono, estado FROM tesoabono'));
    }

    public function test_the_migration_adds_what_the_code_adds_by_itself(): void
    {
        $con = $this->database();
        $key = fn (): array => $this->rows($con, "SHOW COLUMNS FROM tesoabono LIKE 'clave'");
        $this->pay($con, '1000');
        $added = $key();
        $con->query('ALTER TABLE tesoabono DROP COLUMN clave');

        $this->migrate($con, '2026_12_31_000188_add_clave_to_tesoabono');

        $this->assertSame([$added, 1], [$key(), count($added)]);
    }

    public function test_both_leave_their_audit_detail(): void
    {
        $con = $this->database();
        $this->amsWillSettle([2025]);
        $this->pay($con, '150000');
        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 1203, 'state' => 'paid', 'years' => $this->invoiceOf([2025], 1203)['years']]);
        $this->amsWillNotAnswer();
        $this->reverse($con, 1);

        $entries = $this->rows($con, 'SELECT accion, consecutivo, modulo_id, opcion_id, usuario_id, detalle FROM auditoria ORDER BY id');
        $this->assertSame([['crear', '1', '4', '63', '7'], ['reversar', '2', '4', '63', '7']], array_map(static fn (array $entry): array => array_slice($entry, 0, 5), $entries));
        foreach (['010000010001000', '900000001', '$150,000.00', '1203', '501', '2025', '$138,000.00', 'Abono Nro. 1'] as $value) {
            $this->assertStringContainsString($value, $entries[0][5]);
        }
        foreach (['Se devuelve', '$150,000.00', '1203: se anula', '2025'] as $value) {
            $this->assertStringContainsString($value, $entries[1][5]);
        }
    }

    /**
     * @param  array<string, string>  $input
     */
    private function pay(mysqli $con, string $amount, array $input = []): AbonoGuardado
    {
        return $this->recorder($con)->record(AbonoPredial::fromInput($input + [
            'clave' => self::KEY, 'acuerdo' => '53', 'abono' => $amount, 'recaudado' => 'caja', 'cuenta' => '', 'concepto' => 'Abono Nro. 1', 'fecha' => '2026-12-29',
        ]), self::USER, 'ANA', $this->audit());
    }

    private function reverse(mysqli $con, int $number): AbonoGuardado
    {
        return $this->recorder($con)->reverse($number, 'Se devuelve', '2026-12-30', self::USER, $this->audit());
    }

    private function recorder(mysqli $con): AbonoPredialRecorder
    {
        return new AbonoPredialRecorder($con, $this->ams(), new EstadosCuentaAms($this->amsPropertyTax()));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 7, '192.0.2.20', '2026-12-30 09:00:00');
    }

    /** @return array{sent: int, failed: int} */
    private function flush(mysqli $con): array
    {
        return (new SalidasSender($con, $this->ams()))->flush();
    }

    private function amsWillAnswerStatement(): void
    {
        $this->amsWillAnswer(200, $this->statement());
    }

    /**
     * @return array<string, mixed>
     */
    private function statement(string $cadastralCode = '010000010001000'): array
    {
        return ['consecutive' => 300, 'property' => ['cadastral_code' => $cadastralCode], 'year_amounts' => [], 'assessments' => [
            ['id' => '01JGF0000000000000000000A1', 'fiscal_year' => 2025],
            ['id' => '01JGF0000000000000000000A2', 'fiscal_year' => 2026],
        ]];
    }

    /**
     * The whole conversation of a payment that settles these years.
     *
     * @param  list<int>  $years
     */
    private function amsWillSettle(array $years, int $consecutive = 1203): void
    {
        $this->amsWillAnswerStatement();
        $this->amsWillAnswer(201, $this->invoiceOf($years, $consecutive));
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
    }

    /**
     * @param  list<int>  $years
     * @return array<string, mixed>
     */
    private function invoiceOf(array $years, int $consecutive): array
    {
        $body = self::contractExample('authorized_invoice')['answers'][0]['body'];
        $body['years'] = array_values(array_filter($body['years'], static fn (array $year): bool => in_array($year['fiscal_year'], $years, true)));

        return ['consecutive' => $consecutive, 'amount' => (string) array_sum(array_column($body['years'], 'total'))] + $body;
    }

    /**
     * @param  string|null  $message  null when it does not matter
     * @return string the message it gave
     */
    private function assertRefused(?string $message, bool $isKeySpent, callable $action): string
    {
        try {
            $action();
        } catch (InvalidAbono $e) {
            $this->assertSame([$message ?? $e->getMessage(), $isKeySpent], [$e->getMessage(), $e->isKeySpent]);

            return $e->getMessage();
        }
        $this->fail('It went on.');
    }

    private function assertNothingSaved(mysqli $con): void
    {
        foreach (['tesoabono', 'tesoabono_det', 'tesoreciboscaja', 'comprobante_cab', 'auditoria'] as $table) {
            $this->assertSame([['0']], $this->rows($con, "SELECT COUNT(*) FROM {$table}"), $table);
        }
        $this->assertSame([['S'], ['S']], $this->rows($con, 'SELECT estado FROM tesoacuerdopredial_det'));
        $this->assertSame([['N'], ['N']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
    }

    /** Its annulment is there, and leaves in some ten minutes. */
    private function assertArmed(mysqli $con): void
    {
        $this->assertSame(
            [['fin:desk:'.self::KEY.':annul', 'desk:'.self::KEY, 'pendiente', '0', '1']],
            $this->rows($con, 'SELECT llave, grupo, estado, intentos, proximo_intento BETWEEN NOW() + INTERVAL 590 SECOND AND NOW() + INTERVAL 600 SECOND FROM ams_salidas'),
        );
    }

    private function database(): mysqli
    {
        $con = $this->chart();
        $con->query('ALTER TABLE tesoreciboscaja AUTO_INCREMENT = 501');
        $con->query('CREATE TABLE tesoabono_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_abono INT NOT NULL, vigencia VARCHAR(4) NOT NULL,
            codcatastral VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipomovimiento VARCHAR(3) NOT NULL)');
        $this->insert($con, 'tesoparametros', ['cuentacaja' => self::CASH, 'cuentapuente' => self::BRIDGE, 'cobro_ambiental' => 'N']);
        foreach (['01' => 'PREDIAL VIGENCIA ACTUAL', '02' => 'PREDIAL VIGENCIA ANTERIOR', '03' => 'OTRO', '04' => 'OTRO'] as $income => $name) {
            $this->insert($con, 'tesoingresos_predial', ['codigo' => $income, 'nombre' => $name]);
        }
        $this->insert($con, 'tesobancosctas', ['cuenta' => self::BANK, 'tercero' => '1', 'ncuentaban' => '123', 'tipo' => 'Ahorros', 'estado' => 'S']);
        $this->insert($con, 'centrocostos_seccionpresupuestal', ['id_sp' => '16']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => self::USER, 'valor_final' => '2020-01-01', 'tipo' => '2026']);
        $this->insert($con, 'terceros', ['cedulanit' => '900000001', 'razonsocial' => 'PERSONA DE PRUEBA']);
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 53, 'codcatastral' => '010000010001000', 'tercero' => '900000001', 'recibo' => '300', 'vigencia' => '2026', 'valor_pago' => 258000, 'estado' => 'S']);
        foreach (['2025' => 138000, '2026' => 120000] as $year => $total) {
            $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 53, 'vigencia' => (string) $year, 'valtotal' => $total, 'estado' => 'S']);
            $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '010000010001000', 'vigencia' => (string) $year, 'pago' => 'N']);
        }

        return $con;
    }
}
