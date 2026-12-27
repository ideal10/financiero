<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoTerceros;

use Closure;
use Modules\Tesoreria\PagoTerceros\InvalidPagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoTercerosAsiento;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRecorder;
use PHPUnit\Framework\TestCase;

final class PagoTercerosRecorderTest extends TestCase
{
    use ThirdPartyPaymentTables;

    private const string HEADERS = 'SELECT tercero, banco, cheque, transferencia, valor, mes, concepto, cc, estado, fecha, ajuste, anos, desde, hasta, diferencia FROM tesopagoterceros';

    public function test_it_saves_the_payment_its_documents_and_the_voucher(): void
    {
        $con = $this->paymentDatabase();

        $this->assertSame(1, $this->pay($con, ['conceptos' => [['I', '90']]]));

        $this->assertSame([['900', '111006', '', 'TR-9', '300', '03', 'Pago de marzo', '01', 'S', '2026-04-10', '', '2026', '2026-03-01', '2026-03-31', '0']], $this->rows($con, self::HEADERS));
        $this->assertSame([['1', '90', 'I', '300', '290579', 'S', '03', '2026', '01', '', '70', 'ingreso-interno']], $this->rows($con, 'SELECT id_pago, movimiento, tipo, valor, cuenta, estado, mes, anio, cc, destino, consecutivo, origen FROM tesopagoterceros_det'));
        $this->assertSame([['12', '1', '2026-04-10', '300', '300', '1']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp <> 102'));
        $detail = 'PAGO RECAUDO A TERCERO DESDE 2026-03-01 HASTA 2026-03-31 - I - 90 - TURISMO - Liquidación de ingresos internos 70';
        $this->assertSame([['290579', '900', $detail, 'TR-9', '300', '0'], ['111006', '900', $detail, 'TR-9', '0', '300']], $this->rows($con, 'SELECT cuenta, tercero, detalle, cheque, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det'));
    }

    public function test_the_difference_of_rounding_goes_to_its_account_both_ways(): void
    {
        $con = $this->paymentDatabase();

        $this->pay($con, ['ajuste' => '1']);
        $this->assertSame([['3000', '-0.5', '1']], $this->rows($con, 'SELECT valor, diferencia, ajuste FROM tesopagoterceros'));
        $this->assertSame([['111006', '01', '0.5', '0'], ['580490', '01', '0', '0.5']], array_slice($this->voucher($con), -2));

        $con = $this->paymentDatabase();
        $con->query('UPDATE tesosinrecaudos_det SET valor = 1700.25');
        $this->pay($con, ['ajuste' => '1', 'conceptos' => [['I', '90']]]);
        $this->assertSame([['580490', '01', '299.75', '0'], ['111006', '01', '0', '299.75']], array_slice($this->voucher($con), -2));
        $this->assertSame([['2000', '2000']], $this->rows($con, "SELECT ROUND(SUM(valdebito), 2), ROUND(SUM(valcredito), 2) FROM comprobante_det WHERE tipo_comp <> 102"));
    }

    public function test_it_pays_by_cheque_or_in_cash(): void
    {
        $con = $this->paymentDatabase();

        $this->pay($con, ['forma' => 'cheque', 'cuenta' => '111005014', 'documento' => '77']);
        $this->pay($con, ['forma' => 'caja', 'conceptos' => [['I', '90']]]);

        $this->assertSame([['111005014', '77', ''], ['110505', '', '']], $this->rows($con, 'SELECT banco, cheque, transferencia FROM tesopagoterceros'));
    }

    public function test_it_refuses_what_should_not_be_saved(): void
    {
        $con = $this->paymentDatabase();
        $this->pay($con);

        $this->assertRefused(PagoTercerosRecorder::NOTHING_OWED, fn () => $this->pay($con));
        $this->assertRefused(PagoTercerosRecorder::CHANGED, fn () => $this->pay($con, ['conceptos' => [['I', '90']], 'total' => '299']));
        $this->assertRefused(PagoTercerosRecorder::NOTHING_OWED, fn () => $this->pay($con, ['conceptos' => [['I', '90']], 'ajuste' => '1']));
        $this->assertRefused('periodo cerrado', fn () => $this->pay($con, ['fecha' => '2019-04-10', 'conceptos' => [['I', '90']]]));
        $con->query("UPDATE tesosinrecaudos_det SET valor = 900");
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_MILES'");
        $this->assertRefused(PagoTercerosAsiento::NO_THOUSANDS_ACCOUNT, fn () => $this->pay($con, ['conceptos' => [['I', '90']], 'ajuste' => '1']));

        $this->assertSame([['1', '1']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesopagoterceros), (SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp <> 102)'));
    }

    public function test_editing_rewrites_everything_and_keeps_the_number(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con);

        $this->payments($con)->update($number, $this->payment($con, ['fecha' => '2026-04-11', 'concepto' => 'Otro', 'ajuste' => '1', 'conceptos' => [['R', '13'], ['I', '90']]]), $this->guard($con), $this->context());
        // Guardar otra vez lo mismo no le suma de nuevo el ajuste.
        $this->payments($con)->update($number, $this->payment($con, ['fecha' => '2026-04-11', 'concepto' => 'Otro', 'ajuste' => '1', 'conceptos' => [['R', '13'], ['I', '90']]]), $this->guard($con), $this->context());

        $this->assertSame([['3000', '-300.5', 'Otro', '2026-04-11']], $this->rows($con, 'SELECT valor, diferencia, concepto, fecha FROM tesopagoterceros'));
        $this->assertSame([['4', '3300.5']], $this->rows($con, 'SELECT COUNT(*), ROUND(SUM(valor), 2) FROM tesopagoterceros_det'));
        $this->assertSame([['1', '2026-04-11']], $this->rows($con, 'SELECT COUNT(*), MAX(fecha) FROM comprobante_cab WHERE tipo_comp <> 102'));
        $audit = $this->rows($con, "SELECT nombre_funcion, detalle FROM auditoria WHERE accion = 'editar' ORDER BY id LIMIT 1")[0];
        $this->assertSame(PagoTercerosRecorder::AUDIT_FUNCTION, $audit[0]);
        $this->assertStringContainsString('Otro', $audit[1]);
        $this->assertStringContainsString('TURISMO', $audit[1]);
    }

    public function test_annulling_reaches_the_detail_and_the_voucher_and_cannot_be_undone(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con);
        $this->payments($con)->annul($number, $this->guard($con), $this->context());

        $this->assertSame([['N', 'N', '0']], $this->rows($con, 'SELECT p.estado, MAX(d.estado), (SELECT estado FROM comprobante_cab WHERE tipo_comp <> 102) FROM tesopagoterceros p JOIN tesopagoterceros_det d ON d.id_pago = p.id_pago GROUP BY p.estado'));
        $this->assertStringContainsString('Activo → Anulado', $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0]);

        $this->assertRefused(PagoTercerosRecorder::NOT_ACTIVE, fn () => $this->payments($con)->annul($number, $this->guard($con), $this->context()));
        $this->assertRefused(PagoTercerosRecorder::NOT_ACTIVE, fn () => $this->payments($con)->update($number, $this->payment($con), $this->guard($con), $this->context()));
        $this->assertRefused('no existe', fn () => $this->payments($con)->annul(99, $this->guard($con), $this->context()));
    }

    public function test_reflecting_rewrites_the_voucher_and_never_the_payment(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con, ['ajuste' => '1']);
        $before = [$this->rows($con, self::HEADERS), $this->voucher($con)];
        $con->query('DELETE FROM comprobante_det');

        foreach ([1, 2] as $_) {
            $saved = $this->savedPayments($con)->find($number);
            $this->assertNotNull($saved);
            $this->payments($con)->reflect($saved, $this->guard($con), $this->context());
        }

        $this->assertSame($before, [$this->rows($con, self::HEADERS), $this->voucher($con)]);
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM auditoria WHERE accion = 'reflejar' AND detalle <> ''"));
    }

    public function test_an_incomplete_or_annulled_payment_is_not_reflected(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con);
        $con->query('UPDATE tesopagoterceros SET valor = 9000');
        $reflect = fn () => $this->payments($con)->reflect($this->savedPayments($con)->find($number) ?? $this->fail(), $this->guard($con), $this->context());

        $this->assertRefused(PagoTercerosRecorder::INCOMPLETE, $reflect);
        $con->query("UPDATE tesopagoterceros SET estado = 'N'");
        $this->assertRefused(PagoTercerosRecorder::NOT_ACTIVE, $reflect);
    }

    public function test_it_requires_every_field(): void
    {
        $con = $this->paymentDatabase();
        foreach ([
            PagoTerceros::INVALID_DATE => ['fecha' => '2026-02-30'],
            PagoTerceros::INVALID_PERIOD => ['desde' => '2026-04-01'],
            PagoTerceros::NO_THIRD_PARTY => ['tercero' => ''],
            PagoTerceros::NO_CONCEPT => ['concepto' => " \n"],
            PagoTerceros::NO_PAYMENT => ['forma' => ''],
            PagoTerceros::NO_CONCEPTS => ['conceptos' => 'no es json'],
            'no existe' => ['tercero' => "900' OR '1'='1"],
            'cuenta bancaria activa' => ['cuenta' => '111007'],
            'cuenta corriente' => ['forma' => 'cheque'],
            'número de la transferencia' => ['documento' => ''],
            'no puede pasar de 150' => ['concepto' => str_repeat('ñ', 151)],
            'está repetida' => ['conceptos' => [['R', '10', 'D'], ['R', '10']]],
            'no existe: quítelo' => ['conceptos' => [['R', '999']]],
        ] as $message => $changes) {
            $this->assertRefused($message, fn () => $this->payment($con, $changes));
        }
        $this->assertSame('uno dos', $this->payment($con, ['concepto' => "uno\r\n dos"])->concept);
    }

    private function assertRefused(string $message, Closure $action): void
    {
        try {
            $action();
            $this->fail("Se aceptó: {$message}");
        } catch (InvalidPagoTerceros $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_an_account_without_book_balance_does_not_pay(): void
    {
        $con = $this->paymentDatabase();
        $con->query('UPDATE comprobante_det SET valdebito = 10 WHERE tipo_comp = 102');

        try {
            $this->pay($con);
            $this->fail('Se pagó sin saldo.');
        } catch (InvalidPagoTerceros $e) {
            $this->assertStringContainsString('La cuenta bancaria 678-90 (111006) no tiene saldo contable', $e->getMessage());
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesopagoterceros'));
    }

    public function test_one_saved_without_balance_can_be_corrected(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con);
        $con->query('UPDATE comprobante_det SET valdebito = 0 WHERE tipo_comp = 102');

        $this->payments($con)->update($number, $this->payment($con, ['concepto' => 'Corregido']), $this->guard($con), $this->context());

        $this->assertSame([['Corregido']], $this->rows($con, 'SELECT concepto FROM tesopagoterceros'));
    }
}
