<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

/**
 * The ICA electronic payment receipt (ica_registrar_recibo_caja) writes its
 * type 5 voucher through VoucherStore.
 */
final class IcaElectronicReceiptTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_receipt_voucher_is_written_through_the_store_and_linked_to_the_receipt(): void
    {
        $con = $this->database();

        $receipt = ica_registrar_recibo_caja($con, $this->settlement(), $this->entries(500.0, 500.0), 1, 'Pago electronico ICA', 500.0, '111005', '2026-12-10', 2026, WriteGuard::amsElectronicPayment());

        $this->assertSame([['5', (string) $receipt, '2026-12-10', '0', '500', '500', '1']], $con->query('SELECT tipo_comp, numerotipo, fecha, total, total_debito, total_credito, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([
            ["5 {$receipt}", '111005', '900', '01', '500', '0', '1', '2026', '5', (string) $receipt],
            ["5 {$receipt}", '410505', '900', '01', '0', '500', '1', '2026', '5', (string) $receipt],
        ], $con->query('SELECT id_comp, cuenta, tercero, centrocosto, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo FROM comprobante_det ORDER BY id_det')->fetch_all());
        $this->assertSame(
            $con->query('SELECT id_comp FROM comprobante_cab')->fetch_row()[0],
            $con->query("SELECT CAST(id_comp AS UNSIGNED) FROM tesoreciboscaja WHERE id_recibos = {$receipt}")->fetch_row()[0],
        );
        $this->assertSame(['1', 'S'], $con->query('SELECT pagos, estado FROM tesoindustria')->fetch_row());
    }

    public function test_an_unbalanced_receipt_is_refused(): void
    {
        $con = $this->database();

        $this->expectExceptionObject(new InvalidComprobanteWrite(ComprobanteChangeRules::UNBALANCED));

        ica_registrar_recibo_caja($con, $this->settlement(), $this->entries(500.0, 400.0), 1, 'Pago electronico ICA', 500.0, '111005', '2026-12-10', 2026, WriteGuard::amsElectronicPayment());
    }

    /**
     * @return array<string, mixed>
     */
    private function settlement(): array
    {
        return ['id_industria' => 50, 'tercero' => '900', 'ncuotas' => 2];
    }

    /**
     * @return array{lineas: list<array<string, mixed>>, presupuesto: list<array<string, mixed>>, recibo_det: list<array<string, mixed>>}
     */
    private function entries(float $debit, float $credit): array
    {
        return [
            'lineas' => [
                ['cuenta' => '111005', 'detalle' => 'Industria y Comercio', 'debito' => $debit, 'credito' => 0.0],
                ['cuenta' => '410505', 'detalle' => 'Industria y Comercio', 'debito' => 0.0, 'credito' => $credit],
            ],
            'presupuesto' => [],
            'recibo_det' => [['codigo' => '01', 'valor' => 500.0]],
        ];
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        foreach ([
            'CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(30) NOT NULL)',
            "CREATE TABLE tesoindustria (id_industria INT NOT NULL, tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, pagos INT NOT NULL, ncuotas INT NOT NULL)",
            "INSERT INTO tesoindustria VALUES (50, '201', 'S', 0, 2)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
