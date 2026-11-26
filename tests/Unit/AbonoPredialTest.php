<?php

declare(strict_types=1);

namespace {
    if (! function_exists('insertAuditoria')) {
        /**
         * Stand-in for funcionesSP.inc.php's audit writer, which needs a session.
         */
        function insertAuditoria(string $tabla, string $nombreIdFuncion, int $intFuncion, string $strAccion, string $strConsecutivo): void
        {
            $GLOBALS['auditoria'][] = [$strAccion, $strConsecutivo];
        }
    }
}

namespace Tests\Unit {
    use AMS\ApiException;
    use mysqli;
    use PHPUnit\Framework\TestCase;
    use RuntimeException;

    require_once __DIR__.'/ThrowawayDatabase.php';
    require_once __DIR__.'/../../tesoreria/predial_abonos/crear/ContabilidadTrait.php';
    require_once __DIR__.'/../../tesoreria/predial_abonos/crear/LiquidacionTrait.php';
    require_once __DIR__.'/../../tesoreria/predial_abonos/crear/ReciboTrait.php';
    require_once __DIR__.'/../../tesoreria/predial_abonos/crear/AbonoTrait.php';

    /**
     * Stands in for AMS: records the calls and answers like the bridge does.
     */
    final class FakeAmsAgreements
    {
        /** @var array<int, array{string, mixed}> */
        public $calls = [];

        /** @var int */
        public $nextConsecutive = 254;

        /** @var \Throwable|null */
        public $reverseFails;

        /**
         * @param  array<int, array{number: int, amount: float}>  $installments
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
     * The abono screen's save path (teso-abonosPredialCrear.php) against tables
     * with the production columns, the Cubarral chart and a fake AMS. The server
     * runs in strict SQL mode, which production does not, so every insert must
     * give each required column a value.
     */
    final class AbonoPredialTest extends TestCase
    {
        use ThrowawayDatabase;

        private const CEDULA = '010001000009001';

        private const BANCO = '111005008';

        private const PUENTE = '240720003';

        /** @var FakeAmsAgreements */
        private $ams;

        public function test_an_abono_takes_the_ams_payment_number_and_books_both_comprobantes(): void
        {
            $abonos = $this->abonos();

            $id = $abonos->insertAbono('admin', $this->solicitud(2026, 391921.0), '201', 'S', '2026-11-14');

            $this->assertSame(254, $id);
            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 391921.0]]]]], $this->ams->calls);

            $abono = $this->con->query("SELECT * FROM tesoabono WHERE id_abono = 254 AND tipomovimiento = '201'")->fetch_assoc();
            $this->assertSame(['254', 'S', '391921'], [$abono['cierre'], $abono['estado'], $abono['valortotal']]);
            $this->assertGreaterThan(0, (int) $abono['recibo']);

            $recibo = $this->con->query("SELECT id_recaudo, valor, cuentabanco, tipo_mov FROM tesoreciboscaja WHERE id_recibos = {$abono['recibo']}")->fetch_row();
            $this->assertSame(['254', '391921', self::BANCO, '101'], $recibo);

            // The receipt settles the fiscal year on the bridge account, by the shared rules.
            $this->assertSame(391921.0, $this->neto('5 '.$abono['recibo'], self::PUENTE));
            $this->assertSame(0.0, $this->neto('5 '.$abono['recibo']));
            $this->assertSame(0.0, $this->neto('5 '.$abono['recibo'], '130562001'), 'bomberil receivable must be settled');

            // The money enters the bank against the bridge (type 34, numbered like the AMS payment).
            $this->assertSame(391921.0, $this->neto('34 254', self::BANCO));
            $this->assertSame(-391921.0, $this->neto('34 254', self::PUENTE));

            $this->assertSame([['P']], $this->con->query("SELECT estado FROM tesoacuerdopredial_det WHERE idacuerdo = 53 AND vigencia = '2026'")->fetch_all());
            $this->assertSame(['Crear', '254'], end($GLOBALS['auditoria']));
        }

        public function test_an_abono_that_settles_no_year_still_reaches_ams_and_books_the_bridge(): void
        {
            $abonos = $this->abonos();
            $solicitud = $this->solicitud(2026, 100000.0);
            $solicitud['acuerdo']['detalle'][1]['estado'] = 'S';

            $abonos->insertAbono('admin', $solicitud, '201', 'S', '2026-11-14');

            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 100000.0]]]]], $this->ams->calls);
            $this->assertSame('0', $this->con->query("SELECT recibo FROM tesoabono WHERE id_abono = 254")->fetch_row()[0]);
            $this->assertSame(100000.0, $this->neto('34 254', self::BANCO));
        }

        public function test_the_cash_is_spread_over_what_is_still_owed_on_each_cuota(): void
        {
            $abonos = $this->abonos();
            $solicitud = $this->solicitud(2026, 150000.0);
            $solicitud['acuerdo']['detalle'][1]['estado'] = 'S';
            // An earlier abono already paid 300,000 of the first 394,421 cuota.
            $solicitud['acuerdo']['abono'] = 300000;

            $abonos->insertAbono('admin', $solicitud, '201', 'S', '2026-11-14');

            $this->assertSame([['record', [53, [['number' => 1, 'amount' => 94421.0], ['number' => 2, 'amount' => 55579.0]]]]], $this->ams->calls);
        }

        public function test_an_abono_larger_than_the_debt_is_refused_before_reaching_ams(): void
        {
            $abonos = $this->abonos();

            try {
                $abonos->insertAbono('admin', $this->solicitud(2026, 9000000.0), '201', 'S', '2026-11-14');
                $this->fail('The abono should have been refused.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('supera', $e->getMessage());
            }

            $this->assertSame([], $this->ams->calls);
            $this->assertNothingWritten();
        }


        public function test_a_local_failure_after_ams_recorded_the_payment_reverses_it_there(): void
        {
            $abonos = $this->abonos();
            // The number AMS hands out is already taken by an abono here.
            $this->con->query("INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre, recaudado, cuentacaja, cuentabanco, usuario, recibo) VALUES (254, 53, '2025-09-09', '1', 1, 'x', 'S', '201', 0, 'banco', '', '', 'x', 0)");

            try {
                $abonos->insertAbono('admin', $this->solicitud(2026, 391921.0), '201', 'S', '2026-11-14');
                $this->fail('The abono should have been refused.');
            } catch (\Exception $e) {
                $this->assertStringContainsString('254', $e->getMessage());
            }

            $this->assertSame(['reverse', 254], $this->ams->calls[1]);
            $this->assertSame('1', $this->con->query('SELECT COUNT(*) FROM tesoabono')->fetch_row()[0]);
            $this->assertSame('0', $this->con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
        }

        public function test_reversing_an_abono_undoes_its_receipt_and_its_ams_payment(): void
        {
            $abonos = $this->abonos();
            $abonos->insertAbono('admin', $this->solicitud(2026, 391921.0), '201', 'S', '2026-11-14');
            $recibo = (int) $this->con->query('SELECT recibo FROM tesoabono WHERE id_abono = 254')->fetch_row()[0];

            $reversa = $abonos->revertAbono(254, 'admin', '401', 'N', 'Reversion de prueba', '2026-11-15');

            $this->assertSame(255, $reversa);
            $this->assertSame(['reverse', 254], end($this->ams->calls));
            $this->assertSame('N', $this->con->query("SELECT estado FROM tesoabono WHERE id_abono = 254 AND tipomovimiento = '201'")->fetch_row()[0]);
            $this->assertSame('N', $this->con->query("SELECT estado FROM tesoreciboscaja WHERE id_recibos = {$recibo}")->fetch_row()[0]);

            // Every account the receipt touched nets to zero; its budget lines are gone.
            foreach ($this->con->query("SELECT DISTINCT cuenta FROM comprobante_det WHERE id_comp = '5 {$recibo}'")->fetch_all() as [$cuenta]) {
                $this->assertSame(0.0, $this->neto('5 '.$recibo, $cuenta), "Account {$cuenta} should net to zero.");
            }
            $this->assertSame('0', $this->con->query("SELECT COUNT(*) FROM pptorecibocajappto WHERE idrecibo = {$recibo}")->fetch_row()[0]);

            $this->assertSame('0', $this->con->query("SELECT estado FROM comprobante_cab WHERE tipo_comp = 34 AND numerotipo = 254")->fetch_row()[0]);
            $this->assertSame(-391921.0, $this->neto('2034 255', self::BANCO));
            $this->assertSame([['S']], $this->con->query("SELECT estado FROM tesoacuerdopredial_det WHERE idacuerdo = 53 AND vigencia = '2026'")->fetch_all());
        }

        public function test_nothing_changes_locally_when_ams_cannot_reverse_the_payment(): void
        {
            $abonos = $this->abonos();
            $abonos->insertAbono('admin', $this->solicitud(2026, 391921.0), '201', 'S', '2026-11-14');
            $antes = $this->snapshot();
            $this->ams->reverseFails = new ApiException('AMS is down', 503);

            $this->expectException(ApiException::class);

            try {
                $abonos->revertAbono(254, 'admin', '401', 'N', 'Reversion de prueba', '2026-11-15');
            } finally {
                $this->assertSame($antes, $this->snapshot());
            }
        }

        public function test_a_payment_ams_does_not_know_does_not_block_the_reversal(): void
        {
            $abonos = $this->abonos();
            $abonos->insertAbono('admin', $this->solicitud(2026, 391921.0), '201', 'S', '2026-11-14');
            $this->ams->reverseFails = new ApiException('Not found', 404);

            $this->assertSame(255, $abonos->revertAbono(254, 'admin', '401', 'N', 'Reversion de prueba', '2026-11-15'));
        }

        public function test_the_ams_payment_of_each_kind_of_abono(): void
        {
            $abonos = $this->abonos();
            $this->con->query("INSERT INTO tesoreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov) VALUES
                (900, 0, '2026-08-01', 2026, 312, 'banco', '', '', 1, 'S', '1', 'x', 'AMS', ''),
                (42873, 0, '2025-09-09', 2025, 32001, 'banco', '', '', 1, 'S', '1', 'x', 'x', '')");

            // Saved by this screen: one number for both.
            $this->assertSame(254, $abonos->pagoAmsDeAbono(['id_abono' => '254', 'cierre' => '254', 'recibo' => '910']));
            // Saved by the earlier v0.2 screen: cierre left empty, the receipt holds the AMS payment.
            $this->assertSame(312, $abonos->pagoAmsDeAbono(['id_abono' => '201', 'cierre' => '0', 'recibo' => '900']));
            // Legacy, migrated by DFU with consecutive = id_abono; cierre is the old liquidation.
            $this->assertSame(253, $abonos->pagoAmsDeAbono(['id_abono' => '253', 'cierre' => '32001', 'recibo' => '42873']));
            $this->assertSame(180, $abonos->pagoAmsDeAbono(['id_abono' => '180', 'cierre' => '0', 'recibo' => '0']));
        }

        public function test_reversing_an_unknown_abono_is_refused(): void
        {
            $abonos = $this->abonos();

            $this->expectException(\Exception::class);
            $this->expectExceptionMessage('no existe');

            $abonos->revertAbono(999, 'admin', '401', 'N', 'x', '2026-11-15');
        }

        /**
         * The abono screen's save path over a fresh tenant: agreement 53 of
         * Cubarral (two cuotas, fiscal year 2026 urban), its chart and parameters.
         */
        private function abonos()
        {
            $con = $this->throwawayDatabase();
            $this->createConceptAccountsTable($con);
            $this->createVoucherTables($con);

            foreach ([
                "CREATE TABLE tesoabono (id_abono INT NOT NULL, idacuerdo INT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL, estado ENUM('S','N','R') NOT NULL, tipomovimiento VARCHAR(3) NOT NULL, cierre INT NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, usuario VARCHAR(20) DEFAULT NULL, recibo INT NOT NULL DEFAULT 0, PRIMARY KEY (id_abono, tipomovimiento))",
                "CREATE TABLE tesoabono_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_abono INT NOT NULL, vigencia VARCHAR(4) NOT NULL, codcatastral VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipomovimiento VARCHAR(3) NOT NULL)",
                "CREATE TABLE tesoacuerdopredial (idacuerdo INT NOT NULL PRIMARY KEY, codcatastral VARCHAR(30) NOT NULL, vigencia VARCHAR(4) NOT NULL)",
                "INSERT INTO tesoacuerdopredial VALUES (53, '".self::CEDULA."', '2026')",
                "CREATE TABLE tesoacuerdopredial_det (idacuerdo INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)",
                "INSERT INTO tesoacuerdopredial_det VALUES (53, '2025', 'P'), (53, '2026', 'S')",
                "CREATE TABLE tesoparametros (cuentapuente VARCHAR(30) NOT NULL, cuentacaja VARCHAR(30) NOT NULL)",
                "INSERT INTO tesoparametros VALUES ('".self::PUENTE."', '110505001')",
                "CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL)",
                "INSERT INTO tesoingresos_predial VALUES ('01', 'IMPUESTO PREDIAL URBANO VIGENCIA ACTUAL'), ('02', 'IMPUESTO PREDIAL URBANO VIGENCIA ANTERIOR')",
                "CREATE TABLE tesoingresos_predial_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, cuentapres VARCHAR(40) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL)",
                "INSERT INTO tesoingresos_predial_det (codigo, concepto, cuentapres, vigencia, fuente) VALUES ('01', '20', '1.1.01.01.200.01', '2023', '1.2.1.0.00'), ('01', '24', '1.1.01.01.014.01', '2023', '1.2.3.1.01'), ('01', '26', '1.1.01.02.212', '2023', '1.2.3.1.14'), ('01', '28', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('01', '29', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('01', '30', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('02', '22', '1.1.01.01.200.01', '2023', '1.2.1.0.00'), ('02', '24', '1.1.01.01.014.01', '2023', '1.2.3.1.01'), ('02', '26', '1.1.01.02.212', '2023', '1.2.3.1.14'), ('02', '28', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('02', '29', '1.1.02.03.002', '2023', '1.2.1.0.00'), ('02', '30', '1.1.02.03.002', '2023', '1.2.1.0.00')",
                "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL) AUTO_INCREMENT=48266",
                "CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)",
                "CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(30) NOT NULL)",
            ] as $sql) {
                $con->query($sql);
            }

            foreach ([['20', '130507001', 'S'], ['20', '410507001', 'N'], ['22', '130507003', 'S'], ['22', '410507003', 'N'], ['24', '240719001', 'N'], ['24', '240719001', 'S'], ['26', '130562001', 'S'], ['26', '410562001', 'N'], ['28', '130507001', 'S'], ['28', '410507002', 'N'], ['29', '240719002', 'N'], ['29', '240719002', 'S'], ['30', '138435002', 'S'], ['30', '411003002', 'N']] as [$codigo, $cuenta, $debito]) {
                $this->seedConceptAccount($con, $codigo, $cuenta, $debito);
            }

            $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
            $GLOBALS['auditoria'] = [];
            $this->ams = new FakeAmsAgreements;

            return new class($con, $this->ams)
            {
                use \ContabilidadTrait, \LiquidacionTrait, \ReciboTrait, \AbonoTrait;

                /** @var mysqli */
                private $linkbd;

                private $ams;

                private $intTipoComp = 34;

                private $intTipoRevertComp = 2034;

                private $intDiferencia = 0;

                private $chrCentroCosto = '01';

                private $intEstadoCont = 1;

                public function __construct(mysqli $con, FakeAmsAgreements $ams)
                {
                    $this->linkbd = $con;
                    $this->ams = $ams;
                }

                public function propertyTax()
                {
                    return $this->ams;
                }
            };
        }

        /**
         * What the abono screen posts for agreement 53: fiscal year 2025 already
         * paid, 2026 (abono 253's year in Cubarral) marked as settled by this abono.
         *
         * @return array<string, mixed>
         */
        private function solicitud(int $vigencia, float $abono): array
        {
            return [
                'cuenta' => ['cuenta' => self::BANCO],
                'recaudado' => 'banco',
                'abono' => $abono,
                'acuerdo' => [
                    'id' => 53, 'codigo' => self::CEDULA, 'documento' => '17300000', 'vigencia' => '2026', 'abono' => 0,
                    'concepto' => 'abono Nro. 1 del acuerdo de pago predial Nro. 53',
                    'cuotas' => [['cuota' => 1, 'valor' => 394421, 'estado' => 'S'], ['cuota' => 2, 'valor' => 384302, 'estado' => 'S']],
                    'detalle' => [
                        ['vigencia' => '2025', 'estado' => 'P', 'is_pago' => true, 'total_liquidacion' => 384302],
                        ['vigencia' => (string) $vigencia, 'estado' => 'P', 'is_pago' => false, 'predial' => 334568, 'predial_descuento' => 0, 'predial_intereses' => 1733, 'bomberil' => 16729, 'bomberil_intereses' => 87, 'ambiental' => 38604, 'ambiental_intereses' => 200, 'alumbrado' => 0, 'total_liquidacion' => 391921],
                    ],
                ],
            ];
        }

        private function neto(string $idComp, ?string $cuenta = null): float
        {
            $filtro = $cuenta === null ? '' : " AND cuenta = '{$cuenta}'";

            return (float) $this->con->query("SELECT COALESCE(SUM(valdebito) - SUM(valcredito), 0) FROM comprobante_det WHERE id_comp = '{$idComp}'{$filtro}")->fetch_row()[0];
        }

        private function assertNothingWritten(): void
        {
            foreach (['tesoabono', 'tesoabono_det', 'tesoreciboscaja', 'comprobante_cab', 'comprobante_det', 'pptorecibocajappto'] as $tabla) {
                $this->assertSame('0', $this->con->query("SELECT COUNT(*) FROM {$tabla}")->fetch_row()[0], "{$tabla} should be empty.");
            }
        }

        /**
         * @return array<string, array<int, array<int, string|null>>>
         */
        private function snapshot(): array
        {
            $estado = [];

            foreach (['tesoabono', 'tesoabono_det', 'tesoacuerdopredial_det', 'tesoreciboscaja', 'comprobante_cab', 'comprobante_det', 'pptorecibocajappto'] as $tabla) {
                $estado[$tabla] = $this->con->query("SELECT * FROM {$tabla}")->fetch_all();
            }

            return $estado;
        }
    }
}
