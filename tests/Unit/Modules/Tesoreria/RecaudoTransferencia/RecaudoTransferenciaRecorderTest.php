<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\RecaudoTransferencia\CambioRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\InvalidRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\NuevoRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaRecorderTest extends TestCase
{
    use TransferCollectionTables;

    public function test_it_saves_the_header_lines_budget_voucher_settlement_and_audit(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);

        $number = $this->recorder($con)->create($this->newCollection(['liquidacion' => 14]), $this->guard($con), $this->audit());

        // The seed has collection 1.
        $this->assertSame(2, $number);
        $this->assertSame(
            [['2', '14', '2026-03-10', '2026', '800', '45050', 'Aportes de abril', '892', '', '1000.5', 'S', '3', '1', '101']],
            $this->rows($con, 'SELECT id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, presupuesto, mediopago, tipo_mov FROM tesorecaudotransferencia WHERE id_recaudo = 2'),
        );
        $this->assertSame([['2', '13', '600.25', 'S'], ['2', '15', '400.25', 'S']], $this->rows($con, 'SELECT id_recaudo, ingreso, valor, estado FROM tesorecaudotransferencia_det ORDER BY id_det'));
        // The budget rows carry the line's value (the income has one line of 100%); income 15 has no budget account.
        $this->assertSame([['1.1.02.01', '2', '600.25', '2026', '1.2.3', 'CPC-1', '16', 'CSF', '1']], $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptoingtranppto'));
        $this->assertSame([['2', '14', '2026-03-10', 'Aportes de abril', '1000.5', '1000.5', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame(
            [
                ['4110', '892', '02', 'Ingreso ALUMBRADO PUBLICO', '0', '600.25'],
                ['111005', '892', '02', 'Ingreso ALUMBRADO PUBLICO', '600.25', '0'],
                ['4110', '892', '01', 'Ingreso PLAZA', '0', '400.25'],
                ['111005', '892', '01', 'Ingreso PLAZA', '400.25', '0'],
            ],
            $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'),
        );
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 14'));

        $this->assertSame([['4', '159', '3', 'crear', RecaudoTransferenciaRecorder::AUDIT_FUNCTION, '2']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Valor|1,000.50', $detail['cabecera']);
        $this->assertContains('Cuenta|45050-BANCO AGRARIO', $detail['cabecera']);
        $this->assertContains('Liquidación|14', $detail['cabecera']);
        $this->assertSame(['Ingreso|Sección presupuestal|Fuente|Valor'], [implode('|', $detail['detalle']['columnas'])]);
        $this->assertSame(['13-Alumbrado publico|16-ADMINISTRACION CENTRAL|1.2.3-SOBRETASA|600.25', '15-Plaza|77-|1.2.3-SOBRETASA|400.25'], $detail['detalle']['contenido']);
    }

    public function test_the_percentages_of_the_income_split_the_budget_rows_and_the_voucher(): void
    {
        $con = $this->transferDatabase();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60' WHERE codigo = '13'");
        $con->query("INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES ('13', '104', '4', 'C', '40', '1.1.02.02', 'CPC-2', 'S', '2026', '', '')");
        $con->query("INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES ('104', 'C', 'N', '4109', '02', 'S', 'N', 'S', '4', '2025-01-01', '', '')");

        $this->recorder($con)->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        // Legacy: both rows took the whole 500 and the voucher posted it all to the first line's concept.
        $this->assertSame([['1.1.02.01', '300'], ['1.1.02.02', '200']], $this->rows($con, 'SELECT cuenta, valor FROM pptoingtranppto ORDER BY id'));
        $this->assertSame(
            [['4110', '0', '300'], ['190404001', '300', '0'], ['4109', '0', '200'], ['190404001', '200', '0']],
            $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'),
        );
    }

    public function test_an_income_whose_percentages_do_not_add_up_to_100_is_refused(): void
    {
        $con = $this->transferDatabase();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '80' WHERE codigo = '13'");

        $this->assertRefused($con, ['liquidacion' => 11, 'cuenta' => '1'], 'El ingreso 13 - Alumbrado publico está mal parametrizado', 'Los porcentajes suman 80 y deben sumar 100.');
    }

    public function test_an_income_with_a_budget_account_that_is_not_a_selected_income_account_is_refused(): void
    {
        $con = $this->transferDatabase();
        $con->query("UPDATE tesoingresos_det SET cuentapres = '9.9' WHERE codigo = '13'");

        $this->assertRefused($con, ['liquidacion' => 11, 'cuenta' => '1'], 'El ingreso 13', 'La cuenta presupuestal 9.9 no está entre las cuentas de ingresos seleccionadas.');
    }

    public function test_the_source_of_the_budget_rows_is_the_settlements_so_an_income_without_one_is_not_refused(): void
    {
        $con = $this->transferDatabase();

        // Income 13 has no source of its own (the seed): the settlement line carries 1.2.3.
        $this->recorder($con)->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        $this->assertSame([['1.2.3']], $this->rows($con, 'SELECT fuente FROM pptoingtranppto'));
    }

    public function test_a_collection_without_financing_is_collected_in_a_payment_medium(): void
    {
        $con = $this->transferDatabase();

        $number = $this->recorder($con)->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        // Legacy: `banco` holds the medium's tercero when created; mediopago is the settlement's 2.
        $this->assertSame([['899', '899', '2', '500']], $this->rows($con, "SELECT banco, ncuentaban, mediopago, valortotal FROM tesorecaudotransferencia WHERE id_recaudo = {$number}"));
        $this->assertSame([['1.1.02.01', 'SSF']], $this->rows($con, 'SELECT cuenta, medio_pago FROM pptoingtranppto'));
        $this->assertSame([['4110', '0', '500'], ['190404001', '500', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_the_lines_and_amounts_come_from_the_settlement_not_from_the_browser(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);

        $this->recorder($con)->create($this->newCollection(['liquidacion' => 14, 'valor' => '1', 'ingresos' => '[]']), $this->guard($con), $this->audit());

        $this->assertSame([['1000.5']], $this->rows($con, 'SELECT valortotal FROM tesorecaudotransferencia WHERE id_recaudo = 2'));
        $this->assertSame([['600.25'], ['400.25']], $this->rows($con, 'SELECT valor FROM tesorecaudotransferencia_det ORDER BY id_det'));
    }

    public function test_a_settlement_can_be_collected_again_after_the_collection_is_annulled(): void
    {
        $con = $this->transferDatabase();
        $recorder = $this->recorder($con);

        $first = $recorder->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());
        $recorder->annul($first, $this->guard($con), $this->audit());
        $second = $recorder->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        $this->assertSame([2, 3], [$first, $second]);
        $this->assertSame([['N'], ['S']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencia WHERE id_recaudo > 1 AND tipo_mov = '101' ORDER BY id_recaudo"));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 11'));
    }

    public function test_an_invalid_save_writes_nothing(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);
        $con->query("UPDATE tesoingresos_det SET porcentaje = '100' WHERE codigo = '13'");

        foreach ([
            [['liquidacion' => 99], sprintf(RecaudoTransferenciaRecorder::SETTLEMENT_NOT_FOUND, 99)],
            [['liquidacion' => 12], RecaudoTransferenciaRecorder::ALREADY_SAVED],
            [['liquidacion' => 13], RecaudoTransferenciaRecorder::ALREADY_SAVED],
            [['liquidacion' => 14, 'cuenta' => '999'], sprintf(RecaudoTransferenciaRecorder::ACCOUNT_NOT_FOUND, '999')],
            [['liquidacion' => 14, 'cuenta' => '111007'], sprintf(RecaudoTransferenciaRecorder::ACCOUNT_NOT_FOUND, '111007')],
            [['liquidacion' => 11, 'cuenta' => '111005'], sprintf(RecaudoTransferenciaRecorder::ACCOUNT_NOT_FOUND, '111005')],
            [['liquidacion' => 11, 'cuenta' => '2'], sprintf(RecaudoTransferenciaRecorder::ACCOUNT_NOT_FOUND, '2')],
            // Deliberate fix: income 14's concept has no account in force; the legacy page saved a voucher without its lines.
            [['liquidacion' => 10], 'El ingreso 14 - Aseo está mal parametrizado y no se puede contabilizar completo: El concepto 103 no existe o no tiene cuenta contable activa con Débito = S, por lo que no genera asiento. Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.'],
            // The concept 102's accounts start in 2020.
            [['liquidacion' => 14, 'fecha' => '2019-12-31'], 'No es posible guardar, la fecha está bloqueada.'],
        ] as [$input, $message]) {
            try {
                $this->recorder($con)->create($this->newCollection($input), $this->guard($con), $this->audit());
                $this->fail('Se guardó un recaudo inválido: '.$message);
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertSame([['1', '4', '0', '0', '0']], $this->rows($con, "SELECT (SELECT COUNT(*) FROM tesorecaudotransferencia), (SELECT COUNT(*) FROM tesorecaudotransferencialiquidar WHERE estado = 'S'), (SELECT COUNT(*) FROM tesorecaudotransferencia_det), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)"));
    }

    public function test_a_closed_date_is_refused_with_the_legacy_message(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);

        $this->expectException(InvalidRecaudoTransferencia::class);
        $this->expectExceptionMessage('No es posible guardar, la fecha está bloqueada.');

        $this->recorder($con)->create($this->newCollection(['liquidacion' => 14, 'fecha' => '2025-12-31']), $this->guard($con), $this->audit());
    }

    public function test_a_save_the_voucher_store_refuses_rolls_back_the_header_and_the_settlement(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);
        // The next number already has an active voucher, so the store refuses it after the header was written.
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (2, 14, '2026-01-05', 'OTRO', 1, 1, 1, 0, '1')");

        try {
            $this->recorder($con)->create($this->newCollection(['liquidacion' => 14]), $this->guard($con), $this->audit());
            $this->fail('Se guardó un recaudo con un comprobante activo');
        } catch (InvalidComprobanteWrite) {
            $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 14'));
            $this->assertSame([['1', '0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesorecaudotransferencia), (SELECT COUNT(*) FROM tesorecaudotransferencia_det), (SELECT COUNT(*) FROM pptoingtranppto), (SELECT COUNT(*) FROM auditoria)'));
        }
    }

    public function test_editing_writes_the_date_the_account_the_lines_and_the_voucher_again(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('801', 'BANCO OTRO')");
        $con->query("INSERT INTO tesobancosctas VALUES ('111006', '801', '46000', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111006', 'OTRO AHORROS')");
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newCollection(['liquidacion' => 14]), $this->guard($con), $this->audit());
        // The settlement's total changed since: the edit writes it as the collection's.
        $con->query('UPDATE tesorecaudotransferencialiquidar SET valortotal = 1000.5 WHERE id_recaudo = 14');

        $recorder->update(new CambioRecaudoTransferencia($number, '2026-03-12', '111006'), $this->guard($con), $this->audit());

        $this->assertSame([['2026-03-12', '2026', '801', '46000', '1000.5', 'S']], $this->rows($con, "SELECT fecha, vigencia, banco, ncuentaban, valortotal, estado FROM tesorecaudotransferencia WHERE id_recaudo = {$number}"));
        $this->assertSame([['2026-03-12', '1']], $this->rows($con, "SELECT fecha, estado FROM comprobante_cab WHERE numerotipo = {$number}"));
        $this->assertSame(['4110', '111006', '4110', '111006'], array_column($this->rows($con, "SELECT cuenta FROM comprobante_det WHERE numerotipo = {$number} AND tipo_comp = 14 ORDER BY id_det"), 0));
        $this->assertSame([['1.1.02.01']], $this->rows($con, 'SELECT cuenta FROM pptoingtranppto'));
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM tesorecaudotransferencia_det WHERE id_recaudo = {$number}"));

        $audit = $this->rows($con, "SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria WHERE accion = 'editar'");
        $this->assertSame(['editar', RecaudoTransferenciaRecorder::AUDIT_FUNCTION, (string) $number], array_slice($audit[0], 0, 3));
        $detail = json_decode($audit[0][3], true);
        $this->assertContains('Fecha|2026-03-10 → 2026-03-12', $detail['cabecera']);
        $this->assertContains('Cuenta|45050 → 46000', $detail['cabecera']);
        $this->assertContains('Banco|800 → 801', $detail['cabecera']);
        $this->assertSame(['Eliminada|Débito|111005|600.25', 'Eliminada|Débito|111005|400.25', 'Agregada|Débito|111006|600.25', 'Agregada|Débito|111006|400.25'], $detail['detalle']['contenido']);
    }

    public function test_editing_a_collection_without_financing_writes_an_empty_banco(): void
    {
        $con = $this->transferDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        $recorder->update(new CambioRecaudoTransferencia($number, '2026-03-10', '1'), $this->guard($con), $this->audit());

        // Legacy quirk kept: created with the medium's tercero, edited with an empty banco.
        $this->assertSame([['', '899']], $this->rows($con, "SELECT banco, ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = {$number}"));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0], true);
        $this->assertContains('Banco|899 → (vacío)', $detail['cabecera']);
    }

    public function test_editing_without_changes_says_so_in_the_audit(): void
    {
        $con = $this->transferDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());
        $con->query("UPDATE tesorecaudotransferencia SET banco = '' WHERE id_recaudo = {$number}");

        $recorder->update(new CambioRecaudoTransferencia($number, '2026-03-10', '1'), $this->guard($con), $this->audit());

        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0], true);
        $this->assertContains('Cambios|Ninguno', $detail['cabecera']);
    }

    public function test_an_annulled_or_reversed_collection_cannot_be_edited(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 5, 10, '2026-03-06', 'N');
        $this->insertCollection($con, 6, 10, '2026-03-06', 'R');

        foreach ([5, 6] as $number) {
            try {
                $this->recorder($con)->update(new CambioRecaudoTransferencia($number, '2026-03-07', '111005'), $this->guard($con), $this->audit());
                $this->fail('Se actualizó un recaudo no activo');
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame(RecaudoTransferenciaRecorder::ANNULLED_NOT_UPDATABLE, $e->getMessage());
            }
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_editing_refuses_a_closed_date_an_unknown_collection_and_an_unknown_account(): void
    {
        $con = $this->transferDatabase();
        $recorder = $this->recorder($con);

        foreach ([
            [new CambioRecaudoTransferencia(1, '2025-12-31', '111005'), 'No es posible guardar, la fecha está bloqueada.'],
            [new CambioRecaudoTransferencia(1, '2026-03-07', '999'), sprintf(RecaudoTransferenciaRecorder::ACCOUNT_NOT_FOUND, '999')],
            [new CambioRecaudoTransferencia(9, '2026-03-07', '111005'), sprintf(RecaudoTransferenciaRecorder::NOT_FOUND, 9)],
        ] as [$change, $message]) {
            try {
                $recorder->update($change, $this->guard($con), $this->audit());
                $this->fail('Se actualizó un recaudo inválido: '.$message);
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['2026-03-05']], $this->rows($con, 'SELECT fecha FROM tesorecaudotransferencia WHERE id_recaudo = 1'));
    }

    public function test_reflecting_writes_the_lines_budget_and_voucher_again_keeping_the_date(): void
    {
        $con = $this->transferDatabase();

        // Collection 1 has no voucher, as the old ones that needed reflecting.
        $this->recorder($con)->reflect(1, $this->guard($con), $this->audit());

        $this->assertSame([['2026-03-05', '45050', '200', 'S']], $this->rows($con, 'SELECT fecha, ncuentaban, valortotal, estado FROM tesorecaudotransferencia WHERE id_recaudo = 1'));
        $this->assertSame([['4110', '0', '200'], ['111005', '200', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE numerotipo = 1 AND tipo_comp = 14 ORDER BY id_det'));
        $this->assertSame([['1', '13', '200']], $this->rows($con, 'SELECT id_recaudo, ingreso, valor FROM tesorecaudotransferencia_det'));
        $this->assertSame([['1.1.02.01', '200']], $this->rows($con, 'SELECT cuenta, valor FROM pptoingtranppto WHERE idrecibo = 1'));
        $audit = $this->rows($con, 'SELECT modulo_id, opcion_id, accion, nombre_funcion, consecutivo FROM auditoria');
        $this->assertSame([['4', '159', 'reflejar', RecaudoTransferenciaRecorder::REFLECT_AUDIT_FUNCTION, '1']], $audit);
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertSame(['Agregada|Ingreso|13|200.00', 'Agregada|Crédito|4110|200.00', 'Agregada|Débito|111005|200.00'], array_slice($detail['detalle']['contenido'], 0, 3));
    }

    public function test_reflecting_a_reversed_collection_is_allowed_and_an_annulled_one_is_not(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 5, 13, '2026-03-06', 'R');
        $this->insertCollection($con, 6, 13, '2026-03-06', 'N');

        $this->recorder($con)->reflect(5, $this->guard($con), $this->audit());
        $this->assertSame([['R']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencia WHERE id_recaudo = 5'));

        $this->expectException(InvalidRecaudoTransferencia::class);
        $this->expectExceptionMessage(RecaudoTransferenciaRecorder::ANNULLED_NOT_REFLECTABLE);
        $this->recorder($con)->reflect(6, $this->guard($con), $this->audit());
    }

    public function test_reflecting_an_ssf_collection_writes_an_empty_banco(): void
    {
        $con = $this->transferDatabase();
        $number = $this->recorder($con)->create($this->newCollection(['liquidacion' => 11, 'cuenta' => '1']), $this->guard($con), $this->audit());

        $this->recorder($con)->reflect($number, $this->guard($con), $this->audit());

        $this->assertSame([['', '899', '500']], $this->rows($con, "SELECT banco, ncuentaban, valortotal FROM tesorecaudotransferencia WHERE id_recaudo = {$number}"));
        $this->assertSame([['190404001']], $this->rows($con, "SELECT cuenta FROM comprobante_det WHERE numerotipo = {$number} AND tipo_comp = 14 AND valdebito > 0"));
    }

    public function test_reflecting_refuses_a_closed_date_an_unknown_collection_and_an_account_that_no_longer_exists(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 5, 13, '2025-06-01');
        $this->insertCollection($con, 6, 13, '2026-03-06', 'S', '101', 'zzz');

        foreach ([
            [5, 'No es posible reflejar, la fecha está bloqueada.'],
            [6, sprintf(RecaudoTransferenciaRecorder::COLLECTED_IN_NOT_FOUND, 'zzz')],
            [9, sprintf(RecaudoTransferenciaRecorder::NOT_FOUND, 9)],
        ] as [$number, $message]) {
            try {
                $this->recorder($con)->reflect($number, $this->guard($con), $this->audit());
                $this->fail('Se reflejó un recaudo inválido: '.$message);
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_annulling_annuls_the_voucher_frees_the_settlement_and_keeps_the_lines_and_budget_rows(): void
    {
        $con = $this->transferDatabase();
        $this->insertSettlement($con);
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newCollection(['liquidacion' => 14]), $this->guard($con), $this->audit());

        $recorder->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencia WHERE id_recaudo = {$number}"));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 14'));
        $this->assertSame([['0', '1000.5']], $this->rows($con, 'SELECT estado, total_debito FROM comprobante_cab'));
        $this->assertSame([['0'], ['0'], ['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det'));
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM tesorecaudotransferencia_det WHERE id_recaudo = 2'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM pptoingtranppto'));
        $this->assertSame(['crear', 'anular'], array_column($this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'), 0));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0], true);
        $this->assertContains('Estado|Activo → Anulado', $detail['cabecera']);
        $this->assertContains('Estado de la liquidación|P → S', $detail['cabecera']);
        $this->assertContains('Valor|1,000.50', $detail['cabecera']);
    }

    public function test_annulling_a_collection_without_voucher_still_annuls_it(): void
    {
        $con = $this->transferDatabase();

        $this->recorder($con)->annul(1, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencia WHERE id_recaudo = 1'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 13'));
    }

    /**
     * Deliberate fix: the legacy page annulled whatever number it was given,
     * putting a settlement back to pending (S) under the collection that
     * really collected it.
     */
    public function test_a_collection_that_is_not_active_cannot_be_annulled(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 5, 12, '2026-03-06', 'N');
        $this->insertCollection($con, 6, 12, '2026-03-06', 'R');

        foreach ([5, 6] as $number) {
            try {
                $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
                $this->fail('Se anuló un recaudo no activo');
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame(RecaudoTransferenciaRecorder::NOT_ACTIVE, $e->getMessage());
            }
        }
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 12'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_annulling_refuses_a_closed_date_and_an_unknown_collection(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 5, 12, '2025-06-01');

        foreach ([[5, 'No es posible anular, la fecha está bloqueada.'], [9, sprintf(RecaudoTransferenciaRecorder::NOT_FOUND, 9)]] as [$number, $message]) {
            try {
                $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
                $this->fail('Se anuló un recaudo inválido: '.$message);
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferencia WHERE id_recaudo = 5'));
    }

    public function test_ver_offers_guardar_and_anular_only_for_active_collections_in_an_open_period(): void
    {
        $con = $this->transferDatabase();
        $recorder = $this->recorder($con);

        $this->assertTrue($recorder->canChange('S', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canChange('N', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canChange('R', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canChange('S', '2025-12-31', 'jdoe'));
    }

    public function test_the_inputs_are_read_and_validated(): void
    {
        $new = NuevoRecaudoTransferencia::fromInput(['fecha' => '2026-03-10', 'liquidacion' => ' 14 ', 'cuenta' => '111005']);
        $change = CambioRecaudoTransferencia::fromInput(['recaudo' => '7', 'fecha' => '2026-03-10', 'cuenta' => '1']);

        $this->assertSame(['2026-03-10', 14, '111005'], [$new->date, $new->settlement, $new->account]);
        $this->assertSame([7, '2026-03-10', '1'], [$change->number, $change->date, $change->account]);
        foreach ([
            [['fecha' => '10/03/2026', 'liquidacion' => '14', 'cuenta' => 'x'], NuevoRecaudoTransferencia::MISSING_DATE],
            [['fecha' => '2026-02-30', 'liquidacion' => '14', 'cuenta' => 'x'], NuevoRecaudoTransferencia::MISSING_DATE],
            [['fecha' => '2026-03-10', 'liquidacion' => '0', 'cuenta' => 'x'], NuevoRecaudoTransferencia::MISSING_SETTLEMENT],
            [['fecha' => '2026-03-10', 'liquidacion' => '1a', 'cuenta' => 'x'], NuevoRecaudoTransferencia::MISSING_SETTLEMENT],
            [['fecha' => '2026-03-10', 'liquidacion' => '14', 'cuenta' => ' '], NuevoRecaudoTransferencia::MISSING_ACCOUNT],
        ] as [$input, $message]) {
            try {
                NuevoRecaudoTransferencia::fromInput($input);
                $this->fail($message);
            } catch (InvalidRecaudoTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->expectException(InvalidRecaudoTransferencia::class);
        CambioRecaudoTransferencia::fromInput(['recaudo' => '', 'fecha' => '2026-03-10', 'cuenta' => '1']);
    }

    /**
     * Settlement 14: collected in a bank, 1000.50 in the lines of income 13
     * (budget section 16, cost center 02) and 15 (no budget account, section
     * 77 that has no cost center so books on 01).
     */
    private function insertSettlement(mysqli $con): void
    {
        $con->query("INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov) VALUES (14, 0, '2026-04-01', '2026', '', '', 'Aportes de abril', '892', '', 1000.5, 'S', 1, '101')");
        $con->query("INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES (14, '13', 600.25, 'S', '1.2.3', '16'), (14, '15', 400.25, 'S', '1.2.3', '77')");
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRefused(mysqli $con, array $input, string $header, string $reason): void
    {
        try {
            $this->recorder($con)->create($this->newCollection($input), $this->guard($con), $this->audit());
            $this->fail('It saved an income that is not parametrized.');
        } catch (InvalidRecaudoTransferencia $e) {
            $this->assertStringContainsString($header, $e->getMessage());
            $this->assertStringContainsString($reason, $e->getMessage());
        }

        $this->assertSame([['1', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesorecaudotransferencia), (SELECT COUNT(*) FROM pptoingtranppto)'));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function newCollection(array $input = []): NuevoRecaudoTransferencia
    {
        return NuevoRecaudoTransferencia::fromInput([
            'fecha' => '2026-03-10', 'liquidacion' => 14, 'cuenta' => '111005', ...$input,
        ]);
    }
}
