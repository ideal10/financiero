<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;
use RuntimeException;

/**
 * The chart lookups and the writes of a property tax cash receipt, against tables
 * with the production columns. The server runs in strict SQL mode here, which
 * production does not: the inserts must not lean on implicit column defaults.
 */
final class ContabilizacionReciboCajaDatabaseTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_an_income_codes_concepts_come_from_its_own_latest_year_once_each(): void
    {
        $con = $this->chart();

        // Code 02 stopped at 2022 while code 01 has 2023 rows; a concept row is duplicated.
        $rows = [
            ['01', '20', '2022', 'old'],
            ['01', '20', '2023', 'new'],
            ['01', '26', '2023', 'fire'],
            ['01', '26', '2023', 'fire'],
            ['02', '22', '2022', 'prior'],
        ];

        foreach ($rows as [$incomeCode, $concept, $year, $budgetAccount]) {
            $con->query(
                "INSERT INTO tesoingresos_predial_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora,
                    estado, vigencia, fuente)
                 VALUES ('{$incomeCode}', '{$concept}', '4', 'PR', '100', '{$budgetAccount}', '', 'S', '{$year}', 'F')"
            );
        }

        $conceptAndAccount = fn (array $row): array => [$row['concept'], $row['budget_account']];

        $this->assertSame([['20', 'new'], ['26', 'fire']], array_map($conceptAndAccount, ContabilizacionReciboCaja::incomeConcepts($con, '01')));
        $this->assertSame([['22', 'prior']], array_map($conceptAndAccount, ContabilizacionReciboCaja::incomeConcepts($con, '02')));
    }

    public function test_an_unknown_income_code_is_refused(): void
    {
        $con = $this->chart();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('código de ingreso predial 03');

        ContabilizacionReciboCaja::incomeConcepts($con, '03');
    }

    public function test_a_concepts_accounts_come_from_its_own_latest_parametrization(): void
    {
        $con = $this->chart();

        $this->seedConceptAccount($con, '21', '130507002', true, '2020-01-01');
        $this->seedConceptAccount($con, '21', '130507009', true, '2022-01-01');
        $this->seedConceptAccount($con, '21', '130507000', true, '2024-01-01', false);
        // Concept 35 was parametrized later than the property tax (21) and must still resolve.
        $this->seedConceptAccount($con, '35', '131190001', true, '2025-01-01');
        $this->seedConceptAccount($con, '35', '411090001', false, '2025-01-01');

        $this->assertSame(
            [['account' => '130507009', 'is_debit' => true, 'is_credit' => false]],
            ContabilizacionReciboCaja::conceptAccounts($con, '21')
        );
        $this->assertEqualsCanonicalizing(['131190001', '411090001'], array_column(ContabilizacionReciboCaja::conceptAccounts($con, '35'), 'account'));
        $this->assertSame([], ContabilizacionReciboCaja::conceptAccounts($con, '34'));
    }

    public function test_a_receipt_is_written_with_every_required_column(): void
    {
        $con = $this->chart();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        $description = 'Ingreso Impuesto Predial Otras Vigencias 2018';
        $entries = [
            'lines' => [
                ['account' => '130507004', 'description' => $description, 'debit' => 0.0, 'credit' => 1188.0],
                ['account' => '111006097', 'description' => $description, 'debit' => 1188.0, 'credit' => 0.0],
            ],
            'budget' => [['account' => '1.1.01.01.200.02', 'amount' => 1188.0, 'fiscal_year' => 2026, 'income_code' => '04', 'source' => '1.2.1.0.00']],
            'receipt_details' => [['income_code' => '04', 'amount' => 1188.0]],
        ];

        $receiptId = ContabilizacionReciboCaja::recordReceipt($con, $entries, str_repeat('Pago electronico ', 10), 1188.0, '17300000', '111006097', 32670, '2025-12-31', WriteGuard::amsElectronicPayment());

        $receipt = $con->query("SELECT * FROM tesoreciboscaja WHERE id_recibos = {$receiptId}")->fetch_assoc();
        $this->assertSame(
            ['32670', 'banco', '', '111006097', '1188', 'S', '1', 'AMS', '101', '2025', '2025-12-31'],
            [$receipt['id_recaudo'], $receipt['recaudado'], $receipt['cuentacaja'], $receipt['cuentabanco'], $receipt['valor'], $receipt['estado'], $receipt['tipo'], $receipt['usuario'], $receipt['tipo_mov'], $receipt['vigencia'], $receipt['fecha']]
        );
        $this->assertSame(100, strlen($receipt['descripcion']));

        $header = $con->query("SELECT * FROM comprobante_cab WHERE tipo_comp = 5 AND numerotipo = {$receiptId}")->fetch_assoc();
        $this->assertSame(['1188', '1188', '1188', '0', '1', '2025-12-31'], [$header['total'], $header['total_debito'], $header['total_credito'], $header['diferencia'], $header['estado'], $header['fecha']]);
        $this->assertSame($header['id_comp'], (string) (int) $receipt['id_comp'], 'The receipt keeps the id of its voucher.');

        $lines = $con->query("SELECT cuenta, tercero, centrocosto, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo FROM comprobante_det WHERE id_comp = '5 {$receiptId}' ORDER BY id_det")->fetch_all(MYSQLI_ASSOC);
        $this->assertSame([
            ['cuenta' => '130507004', 'tercero' => '17300000', 'centrocosto' => '01', 'valdebito' => '0', 'valcredito' => '1188', 'estado' => '1', 'vigencia' => '2025', 'tipo_comp' => '5', 'numerotipo' => (string) $receiptId],
            ['cuenta' => '111006097', 'tercero' => '17300000', 'centrocosto' => '01', 'valdebito' => '1188', 'valcredito' => '0', 'estado' => '1', 'vigencia' => '2025', 'tipo_comp' => '5', 'numerotipo' => (string) $receiptId],
        ], $lines);

        $budget = $con->query("SELECT cuenta, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptorecibocajappto WHERE idrecibo = {$receiptId}")->fetch_all(MYSQLI_NUM);
        $this->assertSame([['1.1.01.01.200.02', '1188', '2026', 'N', '04', '1.2.1.0.00', '16', 'CSF', '1']], $budget);

        $this->assertSame([['04', '1188', 'S']], $con->query("SELECT ingreso, valor, estado FROM tesoreciboscaja_det WHERE id_recibos = {$receiptId}")->fetch_all(MYSQLI_NUM));
    }

    /**
     * The tables a receipt reads and writes, with the production columns.
     */
    private function chart(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        $this->createVoucherTables($con);

        foreach ([
            "CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL)",
            "INSERT INTO tesoingresos_predial VALUES ('01', 'IMPUESTO PREDIAL URBANO VIGENCIA ACTUAL', '', 'S', '', '', ''), ('02', 'IMPUESTO PREDIAL URBANO VIGENCIA ANTERIOR', '', 'S', '', '', '')",
            "CREATE TABLE tesoingresos_predial_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL)",
            "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            "CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)",
            "CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(30) NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
