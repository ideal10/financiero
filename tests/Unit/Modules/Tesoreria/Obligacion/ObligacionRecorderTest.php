<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Obligacion\InvalidObligacion;
use Modules\Tesoreria\Obligacion\NuevaObligacion;
use Modules\Tesoreria\Obligacion\ObligacionRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ObligacionRecorderTest extends TestCase
{
    use ObligationTables;

    private const string VOUCHER = 'SELECT cuenta, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det';

    private const string BALANCES = "SELECT saldo FROM ccpetrp WHERE vigencia = '2026' UNION ALL SELECT saldo FROM ccpetrp_detalle WHERE tipo_mov = '201'";

    public function test_guarda_la_obligacion_su_detalle_el_comprobante_el_saldo_y_la_auditoria(): void
    {
        $con = $this->obligationDatabase();

        $number = $this->create($con);

        $this->assertSame(1, $number);
        $this->assertSame(
            [['1', '2026-03-10', '2026', '70', '900', 'PRIMER PAGO', '1800', '600', '240101', '54', 'S', '540', '60', '', '201', 'jdoe', '1']],
            $this->rows($con, 'SELECT id_orden, fecha, vigencia, id_rp, tercero, conceptorden, valorrp, valorpagar, cuentapagar, valorretenciones, estado, base, iva, anticipo, tipo_mov, user, medio_pago FROM tesoordenpago'),
        );
        // El rubro se copia del RP: antes faltaban el tipo de gasto y el detalle sectorial.
        $this->assertSame([
            ['2.3.01', '02', '400', '1.2.1', '83112', '2024001', '16', '3', '19.02.84', '50001', '9', '7', 'CSF'],
            ['2.1.01', '03', '200', '1.2.1', '', '', '17', '1', '', '', '', '', 'CSF'],
        ], $this->rows($con, 'SELECT cuentap, cc, valor, fuente, productoservicio, bpim, seccion_presupuestal, tipo_gasto, detalle_sectorial, divipola, chip, area, medio_pago FROM tesoordenpago_det ORDER BY id_det'));
        $this->assertSame([['5101', '2401', '2.3.01', '19.02.84', 'jdoe'], ['5103', '2403', '2.1.01', '', 'jdoe']], $this->rows($con, 'SELECT cuenta_deb, cuenta_cred, rubro, detalle_sectorial, usuario FROM tesoordenpago_cuenta ORDER BY id'));
        $this->assertSame([['5', '10.00', '54', '540', 'orden', 'S']], $this->rows($con, 'SELECT id_retencion, porcentaje, valor, base, causacion, pasa_ppto FROM tesoordenpago_retenciones'));
        $this->assertSame([['11', '1', '2026-03-10', '654', '654', '1']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['5101', '02', 'Causacion INVERSION', '400', '0'],
            ['2401', '02', 'Causacion INVERSION', '0', '400'],
            ['5103', '03', 'Causacion HONORARIOS', '200', '0'],
            ['2403', '03', 'Causacion HONORARIOS', '0', '200'],
            ['243601', '02', 'Descuento 05 - RETEFUENTE', '0', '36'],
            ['2401', '02', 'Causacion INVERSION', '36', '0'],
            ['243601', '03', 'Descuento 05 - RETEFUENTE', '0', '18'],
            ['2403', '03', 'Causacion HONORARIOS', '18', '0'],
        ], $this->rows($con, self::VOUCHER));
        // 1.000 − 100 reversados − 400; el saldo guardado (−5) estaba mal y se corrige.
        $this->assertSame([['1100'], ['500'], ['300'], ['300']], $this->rows($con, self::BALANCES));

        [[$action, $function, $consecutive, $detail]] = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria');
        $this->assertSame(['crear', 'Obligacion', '1'], [$action, $function, $consecutive]);
        foreach (['PRIMER PAGO', '2.3.01', 'RETEFUENTE', '243601'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    /** En las entidades estas tablas son latin1: la auditoría no puede mezclar su texto con otro en SQL. */
    public function test_guarda_edita_y_anula_con_las_tablas_en_latin1(): void
    {
        $con = $this->obligationDatabase();
        foreach (['tesoordenpago', 'tesoordenpago_det', 'tesoordenpago_retenciones', 'tesoretenciones'] as $table) {
            $con->query("ALTER TABLE {$table} CONVERT TO CHARACTER SET latin1 COLLATE latin1_swedish_ci");
        }

        $number = $this->create($con);
        $this->update($con, $number, ['concepto' => 'SEGUNDO PAGO']);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $details = $this->rows($con, 'SELECT accion, detalle FROM auditoria ORDER BY id');
        $this->assertSame(['crear', 'editar', 'anular'], array_column($details, 0));
        $this->assertStringContainsString('2024001 · 1.2.1 · 16 · CSF', $details[0][1]);
        $this->assertStringContainsString('RETEFUENTE (10.00 % de 540.00)', $details[0][1]);
    }

    public function test_el_iva_descontable_sale_del_gasto_y_la_cuenta_por_pagar_no_cambia(): void
    {
        $con = $this->obligationDatabase();

        $this->create($con, ['cuenta_iva' => '244502', 'retenciones' => '[{"id":"6","base":"","valor":""}]']);

        $this->assertSame([
            ['5101', '360', '0'], ['2401', '0', '360'], ['244502', '40', '0'], ['2401', '0', '40'],
            ['5103', '180', '0'], ['2403', '0', '180'], ['244502', '20', '0'], ['2403', '0', '20'],
            ['243601', '0', '6'], ['2401', '6', '0'], ['243601', '0', '3'], ['2403', '3', '0'],
        ], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'), 'la RETEIVA es el 15 % de 60');
        $this->assertSame([['60']], $this->rows($con, 'SELECT valor FROM tesoordenpagoivadescontable'));
        $this->assertSame('244502', $this->repository($con)->find(1)->vatAccount);
    }

    public function test_un_rubro_que_no_se_contabiliza_se_guarda_sin_lineas(): void
    {
        $con = $this->obligationDatabase();
        $con->query("UPDATE ccpetdc_detalle SET contabiliza = 'N' WHERE id = 2");

        $this->create($con, ['retenciones' => '[]']);

        $this->assertSame([['5101', '400', '0'], ['2401', '0', '400']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['600']], $this->rows($con, 'SELECT valorpagar FROM tesoordenpago'));
    }

    public function test_si_se_contabilizan_al_pagar_las_retenciones_no_van_en_el_comprobante(): void
    {
        $con = $this->obligationDatabase();
        $con->query("UPDATE tesoparametros SET conta_pago = '2'");

        $this->create($con);

        $this->assertCount(4, $this->rows($con, self::VOUCHER));
        $this->assertSame([['54', 'egreso', 'N']], $this->rows($con, 'SELECT valor, causacion, pasa_ppto FROM tesoordenpago_retenciones'));
    }

    public function test_amortizar_un_anticipo_suma_a_la_base_y_devuelve_su_gasto(): void
    {
        $con = $this->obligationDatabase();
        $advance = $this->create($con, ['anticipo' => '1', 'iva' => '0', 'retenciones' => '[]', 'rubros' => '[{"linea":1,"valor":300,"debito":"5102","credito":"2402"}]']);

        $this->create($con, ['iva' => '0', 'rubros' => '[{"linea":1,"valor":500,"debito":"5101","credito":"2401"}]', 'pagos' => json_encode([['orden' => $advance, 'valor' => 100]])]);

        $this->assertSame([['600', '60']], $this->rows($con, 'SELECT base, valorretenciones FROM tesoordenpago WHERE id_orden = 2'));
        $this->assertSame([['5101', 'Amortizacion INVERSION', '100', '0'], ['5102', 'Amortizacion INVERSION', '0', '100']], $this->rows($con, "SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE detalle LIKE 'Amort%' ORDER BY id_det"));
        // Solo quedan 200 por amortizar, y el anticipo amortizado ya no se puede cambiar.
        $this->assertRefused(fn () => $this->create($con, ['iva' => '0', 'rubros' => '[{"linea":2,"valor":10}]', 'pagos' => '[{"orden":1,"valor":201}]']), 'De la obligación 1 solo quedan $200.00 por amortizar.');
        $this->assertRefused(fn () => $this->create($con, ['anticipo' => '1', 'iva' => '0', 'rubros' => '[{"linea":2,"valor":10}]', 'pagos' => '[{"orden":2,"valor":1}]']), 'Un anticipo solo puede amortizar otros anticipos, y la obligación 2 no lo es.');
        $this->assertRefused(fn () => $this->recorder($con)->annul(1, $this->guard($con), $this->audit()), 'La obligación 1 no se puede cambiar: la obligación 2 la amortiza.');
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('refusals')]
    public function test_no_guarda_lo_que_no_sirve(array $changes, string $message, string $setup = ''): void
    {
        $con = $this->obligationDatabase();
        if ($setup !== '') {
            $con->query($setup);
        }

        $this->assertRefused(fn () => $this->create($con, $changes), $message);

        $this->assertSame([['0'], ['0'], ['0'], ['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoordenpago UNION ALL SELECT COUNT(*) FROM tesoordenpago_det UNION ALL SELECT COUNT(*) FROM comprobante_cab UNION ALL SELECT COUNT(*) FROM auditoria'));
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: string, 2?: string}>
     */
    public static function refusals(): iterable
    {
        yield 'periodo cerrado' => [['fecha' => '2025-12-31'], ObligacionRecorder::NOT_ALLOWED];
        yield 'antes del RP' => [['fecha' => '2026-02-14'], 'La fecha no puede ser anterior a la del RP (15/02/2026).'];
        yield 'el RP es de otra vigencia' => [['fecha' => '2027-01-10'], 'El RP 70 no existe en la vigencia 2027.'];
        yield 'más que el saldo' => [['rubros' => '[{"linea":1,"valor":900.01,"debito":"5101","credito":"2401"}]'], 'El rubro 2.3.01 solo tiene $900.00 por obligar.'];
        yield 'rubro de otro RP' => [['rubros' => '[{"linea":99,"valor":1}]'], 'Un rubro de la obligación no es del RP 70.'];
        yield 'sin escoger entre dos parejas' => [['rubros' => '[{"linea":1,"valor":1}]'], 'Elija la cuenta contable del rubro 2.3.01.'];
        yield 'cuentas que no son del destino' => [['rubros' => '[{"linea":1,"valor":1,"debito":"5101","credito":"2402"}]'], 'Las cuentas 5101 y 2402 no son del rubro 2.3.01 en el destino de compra del RP.'];
        yield 'pareja anulada en el destino' => [['rubros' => '[{"linea":1,"valor":1,"debito":"5199","credito":"2499"}]'], 'Las cuentas 5199 y 2499 no son del rubro 2.3.01 en el destino de compra del RP.'];
        yield 'con y sin situación de fondos' => [['rubros' => '[{"linea":2,"valor":1},{"linea":3,"valor":1}]'], ObligacionRecorder::MIXED_MEDIUMS];
        yield 'tercero inactivo' => [['tercero' => '902'], sprintf(ObligacionRecorder::THIRD_PARTY_NOT_FOUND, '902')];
        yield 'IVA mayor que el total' => [['iva' => '601'], ObligacionRecorder::VAT_ABOVE_TOTAL];
        yield 'cuenta del IVA que no es auxiliar' => [['cuenta_iva' => '2445'], sprintf(ObligacionRecorder::VAT_ACCOUNT_NOT_FOUND, '2445')];
        yield 'retenciones mayores que el total' => [['retenciones' => '[{"id":"5","base":"","valor":"601"}]'], ObligacionRecorder::WITHHOLDINGS_ABOVE_TOTAL];
        yield 'retención inactiva' => [[], 'La retención 5 no existe o está inactiva.', "UPDATE tesoretenciones SET estado = 'N' WHERE id = 5"];
        yield 'RP de nómina' => [[], 'El RP 70 es de nómina: se paga desde el egreso de nómina.', "INSERT INTO hum_nom_cdp_rp (rp, vigencia, estado) VALUES (70, '2026', 'S')"];
        yield 'sin destino de compra' => [[], 'El RP 70 no tiene destino de compra. Radíquelo en Contabilidad › Procesos › Radicar destino de compra.', "UPDATE ccpetdc SET estado = 'N'"];
    }

    public function test_la_fecha_sigue_el_orden_de_los_numeros_si_la_entidad_lo_exige(): void
    {
        $con = $this->obligationDatabase();
        $con->query("UPDATE configbasica SET restriccion_fechas = 'S'");
        $this->create($con);

        $this->assertRefused(fn () => $this->create($con, ['fecha' => '2026-03-09', 'iva' => '0', 'rubros' => '[{"linea":2,"valor":1}]']), 'La fecha no puede ser anterior a la de la obligación 1 (10/03/2026).');
    }

    public function test_editar_reescribe_todo_libera_el_saldo_y_audita_solo_lo_que_cambio(): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);

        // Las 900 disponibles sin esta obligación.
        $this->update($con, $number, ['concepto' => 'CORREGIDA', 'iva' => '0', 'comision' => '1', 'rubros' => '[{"linea":1,"valor":900,"debito":"5102","credito":"2402"}]']);

        $this->assertSame([['1', 'CORREGIDA', '900', '90', '900', 'jdoe']], $this->rows($con, 'SELECT id_orden, conceptorden, valorpagar, valorretenciones, base, user FROM tesoordenpago'));
        $this->assertSame([['1'], ['1'], ['1'], ['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesoordenpago_det UNION ALL SELECT COUNT(*) FROM tesoordenpago_cuenta UNION ALL SELECT COUNT(*) FROM tesoordenpago_retenciones UNION ALL SELECT COUNT(*) FROM comprobante_cab'));
        $this->assertSame([['5102', '900', '0'], ['2402', '0', '900'], ['243601', '0', '90'], ['2402', '90', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['800'], ['0'], ['500'], ['300']], $this->rows($con, self::BALANCES));
        $detail = $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0];
        $this->assertStringContainsString('PRIMER PAGO', $detail);
        $this->assertStringContainsString('CORREGIDA', $detail);
        $this->assertStringNotContainsString('2026-03-10', $detail, 'la fecha no cambió');
    }

    public function test_editar_conserva_las_cuentas_la_retencion_y_el_tercero_que_ya_no_estan_activos(): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);
        $con->query("UPDATE ccpetdc SET estado = 'N'");
        $con->query("UPDATE tesoretenciones SET estado = 'N', retencion = 3 WHERE id = 5");
        $con->query("UPDATE terceros SET estado = 'N'");

        try {
            $this->update($con, $number, ['concepto' => 'CORREGIDA']);
        } catch (InvalidObligacion $e) {
            $this->fail($e->getMessage());
        }
        $this->assertSame([['10.00', '54']], $this->rows($con, 'SELECT porcentaje, valor FROM tesoordenpago_retenciones'));
        $this->assertSame([['5101'], ['5103']], $this->rows($con, 'SELECT cuenta_deb FROM tesoordenpago_cuenta ORDER BY id'));
    }

    public function test_editar_no_cambia_de_rp_ni_de_vigencia(): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);
        $con->query("INSERT INTO ccpetrp SELECT '2026', 71, idcdp, estado, fecha, tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle FROM ccpetrp WHERE vigencia = '2026'");
        $con->query("INSERT INTO ccpetrp SELECT '2027', 70, idcdp, estado, '2027-01-01', tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle FROM ccpetrp WHERE vigencia = '2025'");

        $this->assertRefused(fn () => $this->update($con, $number, ['rp' => '71', 'rubros' => '[{"linea":1,"valor":1}]']), 'Un rubro de la obligación no es del RP 71.');
        $order = NuevaObligacion::draft($this->input(['rp' => '71', 'rubros' => '[]', 'retenciones' => '[]']));
        $this->assertSame(ObligacionRecorder::OTHER_RP, $this->recorder($con)->settle($order, $number)->refusal);
        $order = NuevaObligacion::draft($this->input(['fecha' => '2027-01-10', 'rubros' => '[]', 'retenciones' => '[]']));
        $this->assertSame(ObligacionRecorder::OTHER_YEAR, $this->recorder($con)->settle($order, $number)->refusal);
    }

    public function test_anular_devuelve_el_saldo_y_anula_el_comprobante(): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);

        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N'], ['N'], ['N'], ['N'], ['N'], ['N'], ['0']], $this->rows($con, 'SELECT estado FROM tesoordenpago UNION ALL SELECT estado FROM tesoordenpago_det UNION ALL SELECT estado FROM tesoordenpago_cuenta UNION ALL SELECT estado FROM tesoordenpago_retenciones UNION ALL SELECT estado FROM comprobante_cab'));
        $this->assertSame([['1700'], ['900'], ['500'], ['300']], $this->rows($con, self::BALANCES));
        $this->assertStringContainsString('Pendiente de pago → Anulada', $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0]);
        $this->assertRefused(fn () => $this->recorder($con)->annul($number, $this->guard($con), $this->audit()), 'La obligación no está pendiente de pago: no se puede cambiar.');
    }

    #[DataProvider('dependents')]
    public function test_no_se_cambia_ni_se_anula_si_otro_documento_depende_de_ella(string $sql, string $reason): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);
        $lockReason = fn (): string => $this->recorder($con)->lockReason($this->repository($con)->find($number), $this->guard($con));
        $this->assertSame('', $lockReason());

        $con->query($sql);

        $this->assertSame($reason, $lockReason());
        $this->assertRefused(fn () => $this->update($con, $number), "La obligación 1 no se puede cambiar: {$reason}.");
        $this->assertRefused(fn () => $this->recorder($con)->annul($number, $this->guard($con), $this->audit()), "La obligación 1 no se puede cambiar: {$reason}.");
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function dependents(): iterable
    {
        yield 'egreso' => ["INSERT INTO tesoegresos (id_egreso, id_orden, fecha, estado) VALUES (8, 1, '2026-03-11', 'N'), (9, 1, '2026-03-11', 'S')", 'tiene el egreso 9'];
        yield 'legalización' => ["INSERT INTO teso_legalizacion VALUES (4, 1, '2026-03-11', 'S')", 'tiene la legalización de comisión 4'];
        yield 'devolución' => ["INSERT INTO teso_devolucion_comision VALUES (6, 1, '2026-03-11', 'S')", 'tiene la devolución de comisión 6'];
        yield 'pago a terceros' => ["INSERT INTO tesopagoterceros_det VALUES (7, 1, 'orden-pago', 'S')", 'sus retenciones se pagaron en el pago a terceros 7'];
    }

    public function test_dice_por_que_solo_se_puede_consultar(): void
    {
        $con = $this->obligationDatabase();
        $number = $this->create($con);
        $reason = fn (): string => $this->recorder($con)->lockReason($this->repository($con)->find($number), $this->guard($con));

        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 5 LIMIT 1');
        $this->assertSame('está en una conciliación bancaria cerrada', $reason());
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");
        $this->assertSame('su fecha está en un periodo cerrado', $reason());
        foreach (['P' => 'ya está pagada', 'R' => 'está reversada', 'N' => 'está anulada'] as $status => $expected) {
            $con->query("UPDATE tesoordenpago SET estado = '{$status}'");
            $this->assertSame($expected, $reason());
        }
    }

    public function test_la_vista_previa_no_escribe_y_dice_por_que_no_se_puede(): void
    {
        $con = $this->obligationDatabase();

        $good = $this->recorder($con)->settle(NuevaObligacion::draft($this->input()));
        $empty = $this->recorder($con)->settle(NuevaObligacion::draft($this->input(['rubros' => '[]', 'tercero' => '', 'concepto' => ''])));
        $over = $this->recorder($con)->settle(NuevaObligacion::draft($this->input(['rubros' => '[{"linea":2,"valor":501}]'])));

        $this->assertSame([600.0, 540.0, 54.0, 546.0, 8, ''], [$good->total, $good->base, $good->withheld(), $good->net(), count($good->entries), $good->refusal]);
        $this->assertSame([[], ''], [$empty->entries, $empty->refusal]);
        $this->assertSame([[], 'El rubro 2.1.01 solo tiene $500.00 por obligar.'], [$over->entries, $over->refusal]);
        $this->assertSame([['0'], ['-5']], $this->rows($con, "SELECT COUNT(*) FROM tesoordenpago UNION ALL SELECT saldo FROM ccpetrp WHERE vigencia = '2026'"));
    }

    private function assertRefused(callable $write, string $message): void
    {
        try {
            $write();
            $this->fail('Se esperaba: '.$message);
        } catch (InvalidObligacion $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
