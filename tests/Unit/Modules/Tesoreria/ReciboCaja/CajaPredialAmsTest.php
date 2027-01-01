<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\SalidasSender;
use Modules\Tesoreria\ReciboCaja\CobroRecibo;
use Modules\Tesoreria\ReciboCaja\DeudaPredial;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRecorder;
use Modules\Tesoreria\ReciboCaja\ReciboGuardado;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;

/**
 * The cash desk and AMS, with the documents of the bridge contract: the debt
 * is AMS's, nothing is collected without its answer, and each receipt and each
 * annulment is told once, in order, whether AMS is there or not.
 */
final class CajaPredialAmsTest extends TestCase
{
    use FakesAmsAnswers;
    use PredialChart;

    private const string USER = '1010';

    public function test_the_receipt_is_told_as_the_contract_says(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $saved = $this->collect($con, 1201);

        $this->assertSame([501, 'aviso a AMS enviado'], [$saved->number, $saved->notice]);
        $this->assertSame(['GET /documents/1201', 'POST /payment-receipts'], $this->amsPaths());
        $example = self::contractExample('payment_receipt');
        $this->assertSame($example['request'], $this->amsBody(1));
        $this->assertSame($example['headers']['Idempotency-Key'], $this->amsCalls[1]['request']->getHeaderLine('Idempotency-Key'));
        $this->assertSame([['270000', 'S', 'invoice', '1201']], $this->rows($con, 'SELECT valor, estado, origen_tipo, origen_id FROM tesoreciboscaja'));
        $this->assertSame([['P', 'invoice']], $this->rows($con, 'SELECT estado, ams_document_type FROM tesoliquidapredial'), 'Financiero had no copy of it.');
        $this->assertSame([[$example['content_hash'], 'enviado', self::USER]], $this->rows($con, 'SELECT huella, estado, creado_por FROM ams_salidas'));
    }

    /** With the entity's own fee and less money than was owed, of an authorized invoice. */
    public function test_a_short_payment_with_a_fee_is_told_as_the_contract_says(): void
    {
        $con = $this->database(505);
        $this->amsWillAnswerDocument(['document_type' => 'authorized_invoice', 'consecutive' => 1204]);
        $this->amsWillAnswerAs('payment_receipt_short', 'recorded');

        $this->collect($con, 1204, ['pago' => 'menor', 'recibido' => '274500'], new CobroRecibo(self::FEE_INCOME, '5000', true));

        $this->assertSame(self::contractExample('payment_receipt_short')['request'], $this->amsBody(1));
        $this->assertSame([['authorized_invoice', '1204']], $this->rows($con, 'SELECT origen_tipo, origen_id FROM tesoreciboscaja'));
        $this->assertSame([['authorized_invoice:1204']], $this->rows($con, 'SELECT grupo FROM ams_salidas'));
    }

    public function test_an_excess_is_told_apart_from_the_document(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->collect($con, 1201, ['pago' => 'mayor', 'recibido' => '270300', 'mayor_destino' => 'saldo']);

        $this->assertSame(['270000', '270300', '0', ['kind' => 'excess', 'amount' => '300']], array_values(array_intersect_key($this->amsBody(1), array_flip(['amount', 'received', 'desk_fee', 'adjustment']))));
    }

    public function test_the_annulment_is_told_as_the_contract_says(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->collect($con, 1201);
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');

        $this->assertSame('aviso a AMS enviado', $this->annul($con, 501));

        $example = self::contractExample('payment_receipt_reversal');
        $this->assertSame([$example['request'], $example['headers']['Idempotency-Key']], [$this->amsBody(2), $this->amsCalls[2]['request']->getHeaderLine('Idempotency-Key')]);
        $this->assertSame([['S', 'N']], $this->rows($con, 'SELECT (SELECT estado FROM tesoliquidapredial), (SELECT GROUP_CONCAT(DISTINCT pago) FROM tesoprediosavaluos)'));
    }

    /** What is collected is what AMS says now, not what the copy or the screen had. */
    public function test_an_old_copy_is_replaced_before_collecting(): void
    {
        $con = $this->database(501);
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 1201, 'codigocatastral' => 'VIEJO', 'fecha' => '2026-01-01', 'tercero' => '1', 'totaliquida' => 99, 'estado' => 'S', 'ams_revision' => 3]);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 1201, 'vigliquidada' => '2026', 'predial' => 99, 'totaliquidavig' => 99, 'estado' => 'S']);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->collect($con, 1201);

        $this->assertSame([['270000']], $this->rows($con, 'SELECT valor FROM tesoreciboscaja'));
        $this->assertSame([['270000', '010000010001000', '3', 'P']], $this->rows($con, 'SELECT totaliquida, codigocatastral, ams_revision, estado FROM tesoliquidapredial'));
    }

    public function test_opening_a_document_brings_it_from_ams(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();

        $this->debt($con)->open('1201');

        $this->assertSame([['1201', 'S', '270000']], $this->rows($con, 'SELECT idpredial, estado, totaliquida FROM tesoliquidapredial'));
        $this->assertSame([], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'));
        $preview = $this->recorder($con)->preview($this->input(1201), CobroRecibo::none());
        $this->assertSame(['', 270000.0], [$preview['error'], (float) $preview['settlement']->total()]);
    }

    /**
     * @param  callable(self): void  $answer
     */
    #[DataProvider('noDebt')]
    public function test_nothing_is_collected_without_a_debt_ams_confirms(callable $answer, string $message, string $copyState): void
    {
        foreach (['open', 'collect'] as $action) {
            $con = $this->database(501);
            $this->insert($con, 'tesoliquidapredial', ['idpredial' => 1201, 'codigocatastral' => '010000010001000', 'totaliquida' => 270000, 'estado' => 'S']);
            $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 1201, 'vigliquidada' => '2026', 'estado' => 'S']);
            $answer($this);

            try {
                $action === 'open' ? $this->debt($con)->open('1201') : $this->collect($con, 1201);
                $this->fail("{$action}: it went on.");
            } catch (InvalidReciboCaja $e) {
                $this->assertSame($message, $e->getMessage());
            }
            $this->assertSame([], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'));
            $this->assertSame([], $this->rows($con, 'SELECT id FROM ams_salidas'));
            $this->assertSame([[$copyState]], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'), $action);
            $this->assertSame($copyState === 'P' ? 'S' : 'N', $this->rows($con, "SELECT pago FROM tesoprediosavaluos WHERE vigencia = '2026'")[0][0]);
        }
    }

    /**
     * @return array<string, array{callable, string, string}>
     */
    public static function noDebt(): array
    {
        $silence = 'AMS no responde. No se puede confirmar la deuda; intente de nuevo.';

        return [
            'silence' => [static fn (self $test) => $test->amsWillNotAnswer(), $silence, 'S'],
            'an error' => [static fn (self $test) => $test->amsWillRefuse('temporary.internal', 500), $silence, 'S'],
            'an AMS from before the contract' => [static fn (self $test) => $test->amsWillAnswer(200, ['consecutive' => 1201, 'state' => 'open']), $silence, 'S'],
            'a bad token' => [static fn (self $test) => $test->amsWillRefuse('config.token_invalid', 403, 'El token no es el de esta entidad.'), 'El token no es el de esta entidad. No se puede confirmar la deuda; intente de nuevo.', 'S'],
            'no document' => [static fn (self $test) => $test->amsWillAnswerAs('document', 'document_missing'), 'El documento 1201 no existe en AMS.', 'S'],
            'already paid' => [static fn (self $test) => $test->amsWillAnswerDocument(['state' => 'paid']), 'El documento 1201 ya está pagado en AMS.', 'P'],
            'annulled' => [static fn (self $test) => $test->amsWillAnswerDocument(['state' => 'annulled']), 'El documento 1201 está anulado en AMS.', 'N'],
            'without payer' => [static fn (self $test) => $test->amsWillAnswerDocument(['payer' => null]), 'El documento 1201 no tiene contribuyente en AMS: asígnelo allá para poder recaudarlo.', 'S'],
            'another document' => [static fn (self $test) => $test->amsWillAnswerDocument(['consecutive' => 1202]), 'AMS envió otro documento en lugar del 1201. No se puede confirmar la deuda; intente de nuevo.', 'S'],
            'that does not add up' => [static fn (self $test) => $test->amsWillAnswerDocument(['amount' => '1']), 'AMS envió el documento 1201 con datos que no se pueden recaudar: Los totales de las vigencias (270000) no suman el total de la factura 1.', 'S'],
        ];
    }

    public function test_a_number_that_is_not_one_is_not_asked_to_ams(): void
    {
        $con = $this->database(501);
        foreach (['', '0', '12a', '-3', '1201/../9'] as $number) {
            try {
                $this->debt($con)->open($number);
                $this->fail("It asked for {$number}.");
            } catch (InvalidReciboCaja $e) {
                $this->assertSame("No hay una liquidación activa número {$number}.", $e->getMessage());
            }
        }
        $this->assertSame([], $this->amsPaths());
    }

    public function test_the_property_tax_is_received_in_whole_pesos(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();

        $this->expectExceptionObject(new InvalidReciboCaja('El predial se recauda en pesos enteros: escriba lo recibido sin centavos.'));
        $this->collect($con, 1201, ['pago' => 'menor', 'recibido' => '269999.50']);
    }

    /** AMS answered before the other cash desk's receipt reached it. */
    public function test_opening_a_document_just_collected_does_not_open_its_copy(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->debt($con)->open('1201');
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado) VALUES (400, 1201, '1', 'S')");
        $con->query("UPDATE tesoliquidapredial SET estado = 'P'");
        $this->amsWillAnswerDocument();

        $this->debt($con)->open('1201');

        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    /** Both saw the debt; the second waits for the first and finds the document collected. */
    public function test_two_cash_desks_do_not_collect_the_same_document(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->debt($con)->open('1201');
        $other = $this->secondConnection();
        $other->begin_transaction();
        $other->query('SELECT 1 FROM tesoliquidapredial WHERE idpredial = 1201 FOR UPDATE');
        $other->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado) VALUES (400, 1201, '1', 'S')");
        $other->query("UPDATE tesoliquidapredial SET estado = 'P'");
        $this->commitShortly($other);
        $this->amsWillAnswerDocument();

        try {
            $this->collect($con, 1201);
            $this->fail('It was collected twice.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame('Ya Existe un Recibo de Caja para esta Liquidacion Predial', $e->getMessage());
        }
        $this->assertSame([['400']], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
        $other->close();
    }

    /**
     * Receipt 400 is annulled before AMS hears of either thing, and 501
     * collects the document again: the reversal of 400 arrives late, says it is
     * 400's, and 501 stands.
     */
    public function test_a_late_reversal_is_of_its_receipt_and_not_of_the_next_one(): void
    {
        $con = $this->database(400);
        $this->amsWillAnswerDocument();
        $this->amsWillNotAnswer();
        $this->assertSame('aviso a AMS pendiente', $this->collect($con, 1201)->notice);
        $this->amsWillNotAnswer();
        $this->assertSame('aviso a AMS pendiente', $this->annul($con, 400));

        // 501: AMS answers what is owed, but still takes none of the notices.
        $con->query('ALTER TABLE tesoreciboscaja AUTO_INCREMENT = 501');
        $this->amsWillNotAnswer();
        $this->amsWillAnswerDocument();
        $this->amsWillNotAnswer();
        $this->assertSame([501, 'aviso a AMS pendiente'], array_values((array) $this->collect($con, 1201)));

        $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        $before = count($this->amsCalls);
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->assertSame(['sent' => 3, 'failed' => 0], (new SalidasSender($con, $this->ams()))->flush());

        $keys = array_map(static fn (array $call): string => $call['request']->getHeaderLine('Idempotency-Key'), array_slice((array) $this->amsCalls, $before));
        $this->assertSame(['fin:receipt:400:0', 'fin:receipt:400:0:reversal', 'fin:receipt:501:0'], $keys);
        $this->assertSame(['fin:receipt:400:0', 400], [$this->amsBody($before + 1)['receipt_key'], $this->amsBody($before + 1)['receipt_number']]);
        $this->assertSame([['400', 'N'], ['501', 'S']], $this->rows($con, 'SELECT id_recibos, estado FROM tesoreciboscaja ORDER BY id_recibos'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    /** AMS does have it as paid, by the receipt whose annulment it has not heard of. */
    public function test_a_paid_document_whose_annulment_is_not_told_yet_keeps_its_copy_open(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->collect($con, 1201);
        $this->amsWillNotAnswer();
        $this->annul($con, 501);

        $this->amsWillNotAnswer();
        $this->amsWillAnswerDocument(['state' => 'paid']);
        try {
            $this->debt($con)->open('1201');
            $this->fail('A paid document was opened.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame('El documento 1201 ya está pagado en AMS. Hay avisos de este documento que AMS todavía no recibe.', $e->getMessage());
        }
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));

        // Once AMS is back, asking for the debt tells it first.
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');
        $this->amsWillAnswerDocument();
        $this->debt($con)->open('1201');
        $this->assertSame(['POST /payment-receipt-reversals', 'GET /documents/1201'], array_slice($this->amsPaths(), -2));
    }

    /** A receipt annulled before anybody tried to tell it leaves AMS alone. */
    public function test_a_receipt_ams_never_heard_of_is_annulled_in_silence(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillRefuse('config.token_invalid', 403);
        $this->assertSame('aviso a AMS pendiente', $this->collect($con, 1201)->notice);
        $calls = count($this->amsCalls);

        $this->assertSame('', $this->annul($con, 501));

        $this->assertCount($calls, $this->amsCalls);
        $this->assertSame([['resuelto'], ['resuelto']], $this->rows($con, 'SELECT estado FROM ams_salidas'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    /** AMS annulled the document meanwhile, and nothing more will come from it: it never knew of the receipt. */
    public function test_a_document_ams_annulled_meanwhile_is_not_owed_when_its_receipt_is_annulled(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillRefuse('config.token_invalid', 403);
        $this->collect($con, 1201);
        (new CopiaLiquidacion($con))->saveVersion(1201, 2, str_repeat('0', 64), 'N');

        $this->annul($con, 501);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    /** The citizen paid online in the seconds between the answer and the notice. */
    public function test_a_refused_notice_is_shown_and_waits_for_staff(): void
    {
        $con = $this->database(501);
        $this->amsWillAnswerDocument();
        $this->amsWillAnswerAs('payment_receipt', 'document_paid');

        $this->assertSame('AMS rechazó el aviso y hay que revisarlo: El documento ya está pagado.', $this->collect($con, 1201)->notice);

        $this->assertSame([['revisar', 'data.document_paid']], $this->rows($con, 'SELECT estado, codigo FROM ams_salidas'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoreciboscaja'));
    }

    /**
     * @param  array<string, string>  $payment
     */
    private function collect(mysqli $con, int $document, array $payment = [], ?CobroRecibo $fee = null): ReciboGuardado
    {
        return $this->recorder($con)->record($this->input($document, $payment), self::USER, 'ANA', 'x', $fee ?? CobroRecibo::none(), $this->audit());
    }

    /**
     * @param  array<string, string>  $payment
     */
    private function input(int $document, array $payment = []): ReciboCaja
    {
        return ReciboCaja::fromInput([
            'tipo' => '1', 'liquidacion' => (string) $document, 'fecha' => '2026-12-30', 'vigencia' => '2026', 'numero' => '9999',
            'modo' => 'caja', 'cuenta' => '', 'cash_box' => '1', 'concepto' => '', 'nota' => '', 'acepta_aviso' => '', ...$payment,
        ]);
    }

    private function annul(mysqli $con, int $receipt): string
    {
        return (new ReciboCajaAnnulment($con, new PeriodoCerrado($con), new ReciboPredialAnnulment($con), new AvisoReciboCaja($con, $this->ams())))->annul($receipt, self::USER, $this->audit());
    }

    private function recorder(mysqli $con): ReciboCajaRecorder
    {
        return new ReciboCajaRecorder($con, new ReciboCajaCatalog($con), new PeriodoCerrado($con), $this->debt($con), new AvisoReciboCaja($con, $this->ams()));
    }

    private function debt(mysqli $con): DeudaPredial
    {
        return new DeudaPredial($con, $this->ams());
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 7, '192.0.2.20', '2026-12-30 09:00:00');
    }

    private function database(int $nextReceipt): mysqli
    {
        $con = $this->chart();
        $con->query("ALTER TABLE tesoreciboscaja AUTO_INCREMENT = {$nextReceipt}");
        $this->insert($con, 'tesoparametros', ['cuentacaja' => '110505', 'cobro_ambiental' => 'N']);
        $this->insert($con, 'teso_cajas', ['id' => 1, 'nombre' => 'Caja principal', 'cuenta' => '110505', 'principal' => 1, 'estado' => 'S']);
        $this->insert($con, 'centrocostos_seccionpresupuestal', ['id_sp' => '16']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => self::USER, 'valor_final' => '2020-01-01', 'tipo' => '2026']);
        $this->insert($con, 'terceros', ['cedulanit' => '900000001', 'razonsocial' => 'PERSONA DE PRUEBA']);
        foreach (['RECIBO_MENOR_VALOR_CUENTA' => '580490', 'RECIBO_MENOR_VALOR_TOPE' => '1000', 'RECIBO_SALDO_FAVOR_CUENTA' => '249039'] as $name => $value) {
            $this->insert($con, 'dominios', ['nombre_dominio' => $name, 'valor_inicial' => $value]);
        }
        foreach (['2025', '2026'] as $year) {
            $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '010000010001000', 'vigencia' => $year, 'pago' => 'N']);
        }

        return $con;
    }
}
