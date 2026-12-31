<?php

declare(strict_types=1);

namespace {
    if (! function_exists('insertAuditoria')) {
        /**
         * Stand-in for funcionesSP.inc.php's audit writer, which needs a session.
         */
        function insertAuditoria(string $table, string $functionIdColumn, int $functionId, string $action, string $consecutive): void
        {
            $GLOBALS['audit'][] = [$action, $consecutive];
        }
    }
}

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos {
    use AMS\ApiException;
    use AMS\PropertyTax;
    use Modules\Contabilidad\PeriodoCerrado;
    use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
    use Modules\Contabilidad\Comprobante\WriteGuard;
    use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
    use PHPUnit\Framework\TestCase;
    use Tests\Unit\ThrowawayDatabase;

    /**
     * Stands in for AMS: records the calls and answers like the bridge does.
     * It never reaches the HTTP client, so the parent constructor is skipped.
     */
    final class FakeAmsAgreements extends PropertyTax
    {
        /** @var array<int, array{string, mixed}> */
        public $calls = [];

        /** @var int */
        public $nextConsecutive = 254;

        /** @var \Throwable|null */
        public $reverseFails;

        public function __construct()
        {
        }

        /**
         * @param array<int, array{number: int, amount: float}> $installments
         *
         * @return array<string, mixed>
         */
        public function recordAgreementPayment(int $agreementConsecutive, array $installments): array
        {
            $this->calls[] = ['record', [$agreementConsecutive, $installments]];

            return ['consecutive' => $this->nextConsecutive];
        }

        /**
         * @return array<string, mixed>
         */
        public function reverseAgreementPayment(int $consecutive): array
        {
            $this->calls[] = ['reverse', $consecutive];

            if ($this->reverseFails !== null) {
                throw $this->reverseFails;
            }

            return ['consecutive' => $consecutive];
        }
    }

    /**
     * Agreement payments recorded at the cash desk (AbonoAcuerdoService, behind
     * teso-abonosPredialCrear.php) against tables with the production columns,
     * the Cubarral chart and a fake AMS. The server runs in strict SQL mode,
     * which production does not, so every insert must give each required
     * column a value.
     */
    final class AbonoAcuerdoServiceTest extends TestCase
    {
        use ThrowawayDatabase;

        private const CADASTRAL_CODE = '010001000009001';

        private const BANK = '111005008';

        private const BRIDGE = '240720003';

        /** @var FakeAmsAgreements */
        private $ams;

        public function test_a_payment_takes_the_ams_payment_number_and_books_both_vouchers(): void
        {
            $service = $this->service();

            $id = $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());

            $this->assertSame(254, $id);
            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 391921.0]]]]], $this->ams->calls);

            $payment = $this->con->query("SELECT * FROM tesoabono WHERE id_abono = 254 AND tipomovimiento = '201'")->fetch_assoc();
            $this->assertSame(['254', 'S', '391921', 'banco', self::BANK], [$payment['cierre'], $payment['estado'], $payment['valortotal'], $payment['recaudado'], $payment['cuentabanco']]);
            $this->assertGreaterThan(0, (int) $payment['recibo']);

            $receipt = $this->con->query("SELECT id_recaudo, valor, cuentabanco, tipo_mov, origen_tipo, origen_id FROM tesoreciboscaja WHERE id_recibos = {$payment['recibo']}")->fetch_row();
            $this->assertSame(['254', '391921', self::BANK, '101', 'agreement_payment', '254'], $receipt);

            // The receipt settles the fiscal year on the bridge account, by the shared rules.
            $this->assertSame(391921.0, $this->net('5 ' . $payment['recibo'], self::BRIDGE));
            $this->assertSame(0.0, $this->net('5 ' . $payment['recibo']));
            $this->assertSame(0.0, $this->net('5 ' . $payment['recibo'], '130562001'), 'the fire department receivable must be settled');

            // The money enters the bank against the bridge (type 34, numbered like the AMS payment).
            $this->assertSame(391921.0, $this->net('34 254', self::BANK));
            $this->assertSame(-391921.0, $this->net('34 254', self::BRIDGE));

            $this->assertSame([['P']], $this->con->query("SELECT estado FROM tesoacuerdopredial_det WHERE idacuerdo = 53 AND vigencia = '2026'")->fetch_all());
            $this->assertSame(['Crear', '254'], end($GLOBALS['audit']));
        }

        public function test_a_payment_collected_in_cash_debits_the_cash_account_on_both_vouchers(): void
        {
            $service = $this->service();
            $request = $this->paymentRequest(391921.0);
            $request['collected_via'] = 'cash';
            $request['bank_account'] = '';

            $service->record('admin', $request, '2026-11-14', $this->guard());

            $this->assertSame(391921.0, $this->net('34 254', '110505001'));
            $this->assertSame(['caja', '110505001'], $this->con->query('SELECT recaudado, cuentabanco FROM tesoabono WHERE id_abono = 254')->fetch_row());
        }

        public function test_a_payment_that_settles_no_year_still_reaches_ams_and_books_the_bridge(): void
        {
            $service = $this->service();
            $request = $this->paymentRequest(100000.0);
            $request['settled_years'] = [];

            $service->record('admin', $request, '2026-11-14', $this->guard());

            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 100000.0]]]]], $this->ams->calls);
            $this->assertSame('0', $this->con->query('SELECT recibo FROM tesoabono WHERE id_abono = 254')->fetch_row()[0]);
            $this->assertSame(100000.0, $this->net('34 254', self::BANK));
        }

        public function test_the_cash_is_spread_over_what_is_still_owed_on_each_installment(): void
        {
            $service = $this->service();
            $request = $this->paymentRequest(150000.0);
            $request['settled_years'] = [];
            // An earlier payment already paid 300,000 of the first 394,421 installment.
            $request['agreement']['paid_amount'] = 300000.0;

            $service->record('admin', $request, '2026-11-14', $this->guard());

            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 94421.0], ['number' => 2, 'amount' => 55579.0]]]]], $this->ams->calls);
        }

        public function test_a_payment_larger_than_the_debt_is_refused_before_reaching_ams(): void
        {
            $service = $this->service();

            try {
                $service->record('admin', $this->paymentRequest(9000000.0), '2026-11-14', $this->guard());
                $this->fail('The payment should have been refused.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('exceeds', $e->getMessage());
            }

            $this->assertSame([], $this->ams->calls);
            $this->assertNothingWritten();
        }

        public function test_a_local_failure_after_ams_recorded_the_payment_reverses_it_there(): void
        {
            $service = $this->service();
            // The number AMS hands out is already taken by a payment here.
            $this->con->query(
                "INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado,
                    cuentacaja, cuentabanco, usuario, recibo)
                 VALUES (254, 53, '2025-09-09', '1', 1, 'x', 'S', '201', 0, 'banco', '', '', 'x', 0)"
            );

            try {
                $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());
                $this->fail('The payment should have been refused.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('254', $e->getMessage());
            }

            $this->assertSame(['reverse', 254], $this->ams->calls[1]);
            $this->assertSame('1', $this->con->query('SELECT COUNT(*) FROM tesoabono')->fetch_row()[0]);
            $this->assertSame('0', $this->con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
        }

        public function test_reversing_a_payment_undoes_its_receipt_and_its_ams_payment(): void
        {
            $service = $this->service();
            $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());
            $receiptId = (int) $this->con->query('SELECT recibo FROM tesoabono WHERE id_abono = 254')->fetch_row()[0];

            $reversalId = $service->reverse(254, 'admin', 'Reversion de prueba', '2026-11-15', $this->guard());

            $this->assertSame(255, $reversalId);
            $this->assertSame(['reverse', 254], end($this->ams->calls));
            $this->assertSame('N', $this->con->query("SELECT estado FROM tesoabono WHERE id_abono = 254 AND tipomovimiento = '201'")->fetch_row()[0]);
            $this->assertSame('N', $this->con->query("SELECT estado FROM tesoreciboscaja WHERE id_recibos = {$receiptId}")->fetch_row()[0]);

            // The receipt's voucher stays and its reversal (2005, same number) offsets it: every account nets to zero.
            $this->assertSame([['5', '1'], ['2005', '1']], $this->con->query("SELECT tipo_comp, estado FROM comprobante_cab WHERE numerotipo = {$receiptId} ORDER BY tipo_comp")->fetch_all());
            foreach ($this->con->query("SELECT DISTINCT cuenta FROM comprobante_det WHERE id_comp = '5 {$receiptId}'")->fetch_all() as [$account]) {
                $this->assertSame(0.0, $this->net('5 ' . $receiptId, $account) + $this->net('2005 ' . $receiptId, $account), "Account {$account} should net to zero.");
            }
            $this->assertNotSame('0', $this->con->query("SELECT COUNT(*) FROM pptorecibocajappto WHERE idrecibo = {$receiptId}")->fetch_row()[0], 'The budget lines of an annulled receipt stay.');

            // The payment's voucher stays active and the 2034 offsets it.
            $this->assertSame('1', $this->con->query('SELECT estado FROM comprobante_cab WHERE tipo_comp = 34 AND numerotipo = 254')->fetch_row()[0]);
            $this->assertSame(0.0, $this->net('34 254', self::BANK) + $this->net('2034 255', self::BANK));
            $this->assertSame(-391921.0, $this->net('2034 255', self::BANK));
            $this->assertSame([['S']], $this->con->query("SELECT estado FROM tesoacuerdopredial_det WHERE idacuerdo = 53 AND vigencia = '2026'")->fetch_all());
        }

        public function test_nothing_changes_locally_when_ams_cannot_reverse_the_payment(): void
        {
            $service = $this->service();
            $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());
            $before = $this->snapshot();
            $this->ams->reverseFails = new ApiException('AMS is down', 503);

            $this->expectException(ApiException::class);

            try {
                $service->reverse(254, 'admin', 'Reversion de prueba', '2026-11-15', $this->guard());
            } finally {
                $this->assertSame($before, $this->snapshot());
            }
        }

        public function test_a_payment_ams_does_not_know_does_not_block_the_reversal(): void
        {
            $service = $this->service();
            $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());
            $this->ams->reverseFails = new ApiException('Not found', 404);

            $this->assertSame(255, $service->reverse(254, 'admin', 'Reversion de prueba', '2026-11-15', $this->guard()));
        }

        public function test_the_ams_payment_of_each_kind_of_local_payment(): void
        {
            $service = $this->service();
            $this->con->query(
                "INSERT INTO tesoreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor,
                    estado, tipo, descripcion, usuario, tipo_mov)
                 VALUES (900, 0, '2026-08-01', 2026, 312, 'banco', '', '', 1, 'S', '1', 'x', 'AMS', ''),
                    (42873, 0, '2025-09-09', 2025, 32001, 'banco', '', '', 1, 'S', '1', 'x', 'x', '')"
            );

            // Saved by this service: one number for both.
            $this->assertSame(254, $service->amsPaymentOf(['id' => 254, 'closing' => 254, 'receipt' => 910]));
            // Saved by the earlier v0.2 screen: cierre left empty, the receipt holds the AMS payment.
            $this->assertSame(312, $service->amsPaymentOf(['id' => 201, 'closing' => 0, 'receipt' => 900]));
            // Legacy, migrated by DFU with consecutive = id_abono; cierre is the old liquidation.
            $this->assertSame(253, $service->amsPaymentOf(['id' => 253, 'closing' => 32001, 'receipt' => 42873]));
            $this->assertSame(180, $service->amsPaymentOf(['id' => 180, 'closing' => 0, 'receipt' => 0]));
        }

        public function test_a_payment_in_a_period_closed_to_the_user_is_refused_and_reversed_in_ams(): void
        {
            $service = $this->service();
            $this->con->query("UPDATE dominios SET valor_final = '2027-01-01'");

            try {
                $service->record('admin', $this->paymentRequest(391921.0), '2026-11-14', $this->guard());
                $this->fail('The payment should have been refused.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame(WriteGuard::CLOSED_PERIOD, $e->getMessage());
            }

            $this->assertSame(['reverse', 254], end($this->ams->calls));
            $this->assertNothingWritten();
        }

        public function test_reversing_an_unknown_payment_is_refused(): void
        {
            $service = $this->service();

            $this->expectException(\Exception::class);
            $this->expectExceptionMessage('does not exist');

            $service->reverse(999, 'admin', 'x', '2026-11-15', $this->guard());
        }

        /**
         * The cash-desk payment service over a fresh tenant: agreement 53 of
         * Cubarral (two installments, fiscal year 2026 urban), its chart and
         * treasury accounts.
         */
        private function service(): AbonoAcuerdoService
        {
            $con = $this->throwawayDatabase();
            $this->createConceptAccountsTable($con);
            $this->createVoucherTables($con);

            foreach (
                [
                    "CREATE TABLE tesoabono (id_abono INT NOT NULL, idacuerdo INT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL,
                        valortotal DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL, estado ENUM('S','N','R') NOT NULL,
                        tipomovimiento VARCHAR(3) NOT NULL, cierre INT NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL,
                        cuentabanco VARCHAR(30) NOT NULL, usuario VARCHAR(20) DEFAULT NULL, recibo INT NOT NULL DEFAULT 0,
                        PRIMARY KEY (id_abono, tipomovimiento))",
                    'CREATE TABLE tesoabono_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_abono INT NOT NULL, vigencia VARCHAR(4) NOT NULL,
                        codcatastral VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipomovimiento VARCHAR(3) NOT NULL)',
                    'CREATE TABLE tesoacuerdopredial (idacuerdo INT NOT NULL PRIMARY KEY, codcatastral VARCHAR(30) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
                    "INSERT INTO tesoacuerdopredial VALUES (53, '" . self::CADASTRAL_CODE . "', '2026')",
                    'CREATE TABLE tesoacuerdopredial_det (idacuerdo INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
                    "INSERT INTO tesoacuerdopredial_det VALUES (53, '2025', 'P'), (53, '2026', 'S')",
                    'CREATE TABLE tesoparametros (cuentapuente VARCHAR(30) NOT NULL, cuentacaja VARCHAR(30) NOT NULL)',
                    "INSERT INTO tesoparametros VALUES ('" . self::BRIDGE . "', '110505001')",
                    'CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL)',
                    "INSERT INTO tesoingresos_predial VALUES ('01', 'IMPUESTO PREDIAL URBANO VIGENCIA ACTUAL'), ('02', 'IMPUESTO PREDIAL URBANO VIGENCIA ANTERIOR')",
                    'CREATE TABLE tesoingresos_predial_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL,
                        cuentapres VARCHAR(40) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL)',
                    "INSERT INTO tesoingresos_predial_det (codigo, concepto, cuentapres, vigencia, fuente) VALUES
                        ('01', '20', '1.1.01.01.200.01', '2023', '1.2.1.0.00'), ('01', '24', '1.1.01.01.014.01', '2023', '1.2.3.1.01'),
                        ('01', '26', '1.1.01.02.212', '2023', '1.2.3.1.14'), ('01', '28', '1.1.02.03.002', '2023', '1.2.1.0.00'),
                        ('01', '29', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('01', '30', '1.1.02.03.002', '2023', '1.2.1.0.00'),
                        ('02', '22', '1.1.01.01.200.01', '2023', '1.2.1.0.00'), ('02', '24', '1.1.01.01.014.01', '2023', '1.2.3.1.01'),
                        ('02', '26', '1.1.01.02.212', '2023', '1.2.3.1.14'), ('02', '28', '1.1.02.03.002', '2023', '1.2.1.0.00'),
                        ('02', '29', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('02', '30', '1.1.02.03.002', '2023', '1.2.1.0.00')",
                    'CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL,
                        vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL,
                        cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL,
                        descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL) AUTO_INCREMENT=48266',
                    'CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL,
                        valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
                    'CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL,
                        valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL,
                        productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL,
                        vigencia_gasto VARCHAR(30) NOT NULL)',
                ] as $sql
            ) {
                $con->query($sql);
            }

            $chart = [
                ['20', '130507001', true], ['20', '410507001', false], ['22', '130507003', true], ['22', '410507003', false],
                ['24', '240719001', false], ['24', '240719001', true], ['26', '130562001', true], ['26', '410562001', false],
                ['28', '130507001', true], ['28', '410507002', false], ['29', '240719002', false], ['29', '240719002', true],
                ['30', '138435002', true], ['30', '411003002', false],
            ];

            foreach ($chart as [$concept, $account, $isDebit]) {
                $this->seedConceptAccount($con, $concept, $account, $isDebit);
            }

            $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100))');
            $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2020-01-01')");
            $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
            $GLOBALS['audit'] = [];
            $this->ams = new FakeAmsAgreements();

            return new AbonoAcuerdoService($con, $this->ams);
        }

        /**
         * A payment on agreement 53 that settles fiscal year 2026 (payment 253's
         * year in Cubarral); 2025 was already paid.
         *
         * @return array<string, mixed>
         */
        private function paymentRequest(float $amount): array
        {
            return [
                'amount' => $amount,
                'collected_via' => 'bank',
                'bank_account' => self::BANK,
                'agreement' => [
                    'consecutive' => 53,
                    'cadastral_code' => self::CADASTRAL_CODE,
                    'payer_identification' => '17300000',
                    'fiscal_year' => '2026',
                    'concept' => 'abono Nro. 1 del acuerdo de pago predial Nro. 53',
                    'paid_amount' => 0.0,
                    'installments' => [['number' => 1, 'amount' => 394421.0], ['number' => 2, 'amount' => 384302.0]],
                ],
                'settled_years' => [
                    [
                        'property' => 33456800,
                        'property_interest' => 173300,
                        'fire_department' => 1672900,
                        'fire_department_interest' => 8700,
                        'environmental' => 3860400,
                        'environmental_interest' => 20000,
                        'environmental_charged' => true,
                        'total' => 39192100,
                    ] + ContabilizacionReciboCaja::emptyYear(2026),
                ],
            ];
        }

        /**
         * The cashier 1001, whose period is open from 2020.
         */
        private function guard(): WriteGuard
        {
            return WriteGuard::forUser(new PeriodoCerrado($this->con), '1001');
        }

        private function net(string $voucherId, ?string $account = null): float
        {
            $filter = $account === null ? '' : " AND cuenta = '{$account}'";

            return (float) $this->con->query(
                "SELECT COALESCE(SUM(valdebito) - SUM(valcredito), 0) FROM comprobante_det WHERE id_comp = '{$voucherId}'{$filter}"
            )->fetch_row()[0];
        }

        private function assertNothingWritten(): void
        {
            foreach (['tesoabono', 'tesoabono_det', 'tesoreciboscaja', 'comprobante_cab', 'comprobante_det', 'pptorecibocajappto'] as $table) {
                $this->assertSame('0', $this->con->query("SELECT COUNT(*) FROM {$table}")->fetch_row()[0], "{$table} should be empty.");
            }
        }

        /**
         * @return array<string, array<int, array<int, string|null>>>
         */
        private function snapshot(): array
        {
            $state = [];

            foreach (['tesoabono', 'tesoabono_det', 'tesoacuerdopredial_det', 'tesoreciboscaja', 'comprobante_cab', 'comprobante_det', 'pptorecibocajappto'] as $table) {
                $state[$table] = $this->con->query("SELECT * FROM {$table}")->fetch_all();
            }

            return $state;
        }
    }
}
