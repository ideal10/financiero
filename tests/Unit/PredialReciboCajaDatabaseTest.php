<?php

declare(strict_types=1);

namespace Tests\Unit;

use mysqli;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__.'/ThrowawayDatabase.php';
require_once __DIR__.'/../../Modelos/Tesoreria/Predial/ContabilidadPredialShared.php';

/**
 * The chart lookups and the writes of a predial cash receipt, against tables
 * with the production columns. The server runs in strict SQL mode here, which
 * production does not: the inserts must not lean on implicit column defaults.
 */
final class PredialReciboCajaDatabaseTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_an_income_codes_concepts_come_from_its_own_latest_year_once_each(): void
    {
        $con = $this->chart();

        // Code 02 stopped at 2022 while code 01 has 2023 rows; a concept row is duplicated.
        foreach ([['01', '20', '2022', 'old'], ['01', '20', '2023', 'new'], ['01', '26', '2023', 'bomberil'], ['01', '26', '2023', 'bomberil'], ['02', '22', '2022', 'prior']] as [$codigo, $concepto, $vigencia, $cuentapres]) {
            $con->query("INSERT INTO tesoingresos_predial_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente) VALUES ('{$codigo}', '{$concepto}', '4', 'PR', '100', '{$cuentapres}', '', 'S', '{$vigencia}', 'F')");
        }

        $this->assertSame([['20', 'new'], ['26', 'bomberil']], array_map(fn (array $fila): array => [$fila['concepto'], $fila['cuentapres']], predial_ingresos_de($con, '01')));
        $this->assertSame([['22', 'prior']], array_map(fn (array $fila): array => [$fila['concepto'], $fila['cuentapres']], predial_ingresos_de($con, '02')));
    }

    public function test_an_unknown_income_code_is_refused(): void
    {
        $con = $this->chart();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('codigo 03');

        predial_ingresos_de($con, '03');
    }

    public function test_a_concepts_accounts_come_from_its_own_latest_parametrization(): void
    {
        $con = $this->chart();

        $this->seedConceptAccount($con, '21', '130507002', 'S', '2020-01-01');
        $this->seedConceptAccount($con, '21', '130507009', 'S', '2022-01-01');
        $this->seedConceptAccount($con, '21', '130507000', 'S', '2024-01-01', 'N');
        // Concept 35 was parametrized later than the predial (21) and must still resolve.
        $this->seedConceptAccount($con, '35', '131190001', 'S', '2025-01-01');
        $this->seedConceptAccount($con, '35', '411090001', 'N', '2025-01-01');

        $this->assertSame(['130507009'], array_column(predial_cuentas_contables($con, '21'), 'cuenta'));
        $this->assertEqualsCanonicalizing(['131190001', '411090001'], array_column(predial_cuentas_contables($con, '35'), 'cuenta'));
        $this->assertSame([], predial_cuentas_contables($con, '34'));
    }

    public function test_a_receipt_is_written_with_every_required_column(): void
    {
        $con = $this->chart();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        $asientos = [
            'lineas' => [
                ['cuenta' => '130507004', 'detalle' => 'Ingreso Impuesto Predial Otras Vigencias 2018', 'debito' => 0.0, 'credito' => 1188.0],
                ['cuenta' => '111006097', 'detalle' => 'Ingreso Impuesto Predial Otras Vigencias 2018', 'debito' => 1188.0, 'credito' => 0.0],
            ],
            'presupuesto' => [['cuenta' => '1.1.01.01.200.02', 'valor' => 1188.0, 'vigencia' => 2026, 'ingreso' => '04', 'fuente' => '1.2.1.0.00']],
            'recibo_det' => [['codigo' => '04', 'valor' => 1188.0]],
        ];

        $idRecibo = predial_registrar_recibo_caja($con, $asientos, str_repeat('Pago electronico ', 10), 1188.0, '17300000', '111006097', 32670, 2026);

        $recibo = $con->query("SELECT * FROM tesoreciboscaja WHERE id_recibos = {$idRecibo}")->fetch_assoc();
        $this->assertSame(
            ['32670', 'banco', '', '111006097', '1188', 'S', '1', 'AMS', '101', '2026'],
            [$recibo['id_recaudo'], $recibo['recaudado'], $recibo['cuentacaja'], $recibo['cuentabanco'], $recibo['valor'], $recibo['estado'], $recibo['tipo'], $recibo['usuario'], $recibo['tipo_mov'], $recibo['vigencia']]
        );
        $this->assertSame(100, strlen($recibo['descripcion']));

        $cab = $con->query("SELECT * FROM comprobante_cab WHERE tipo_comp = 5 AND numerotipo = {$idRecibo}")->fetch_assoc();
        $this->assertSame(['1188', '1188', '1188', '0', '1'], [$cab['total'], $cab['total_debito'], $cab['total_credito'], $cab['diferencia'], $cab['estado']]);

        $det = $con->query("SELECT cuenta, tercero, centrocosto, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo FROM comprobante_det WHERE id_comp = '5 {$idRecibo}' ORDER BY id_det")->fetch_all(MYSQLI_ASSOC);
        $this->assertSame([
            ['cuenta' => '130507004', 'tercero' => '17300000', 'centrocosto' => '01', 'valdebito' => '0', 'valcredito' => '1188', 'estado' => '1', 'vigencia' => '2026', 'tipo_comp' => '5', 'numerotipo' => (string) $idRecibo],
            ['cuenta' => '111006097', 'tercero' => '17300000', 'centrocosto' => '01', 'valdebito' => '1188', 'valcredito' => '0', 'estado' => '1', 'vigencia' => '2026', 'tipo_comp' => '5', 'numerotipo' => (string) $idRecibo],
        ], $det);

        $presupuesto = $con->query("SELECT cuenta, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptorecibocajappto WHERE idrecibo = {$idRecibo}")->fetch_all(MYSQLI_NUM);
        $this->assertSame([['1.1.01.01.200.02', '1188', '2026', 'N', '04', '1.2.1.0.00', '16', 'CSF', '1']], $presupuesto);

        $this->assertSame([['04', '1188', 'S']], $con->query("SELECT ingreso, valor, estado FROM tesoreciboscaja_det WHERE id_recibos = {$idRecibo}")->fetch_all(MYSQLI_NUM));
    }

    /**
     * The tables a receipt reads and writes, with the production columns.
     */
    private function chart(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);

        foreach ([
            "CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL)",
            "INSERT INTO tesoingresos_predial VALUES ('01', 'IMPUESTO PREDIAL URBANO VIGENCIA ACTUAL', '', 'S', '', '', ''), ('02', 'IMPUESTO PREDIAL URBANO VIGENCIA ANTERIOR', '', 'S', '', '', '')",
            "CREATE TABLE tesoingresos_predial_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL)",
            "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            "CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)",
            "CREATE TABLE comprobante_cab (id_comp DOUBLE NOT NULL AUTO_INCREMENT, numerotipo DOUBLE NOT NULL, tipo_comp INT NOT NULL, fecha DATE NOT NULL, concepto VARCHAR(500) NOT NULL, total DOUBLE NOT NULL, total_debito DOUBLE NOT NULL, total_credito DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (id_comp, numerotipo, estado))",
            "CREATE TABLE comprobante_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp VARCHAR(10) NOT NULL, cuenta VARCHAR(10) NOT NULL, tercero VARCHAR(100) NOT NULL, centrocosto VARCHAR(2) NOT NULL, detalle VARCHAR(400) NOT NULL, cheque VARCHAR(50) NOT NULL, valdebito DOUBLE NOT NULL, valcredito DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo_comp INT NOT NULL, numerotipo DOUBLE NOT NULL, numacti DOUBLE NOT NULL, cantarticulo DOUBLE NOT NULL, bodega_ubicacion VARCHAR(100) DEFAULT NULL, cedula_catastral VARCHAR(30) NOT NULL)",
            "CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(30) NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
