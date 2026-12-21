<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\LiquidacionTransferencia\InvalidLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaRecorder;
use Modules\Tesoreria\LiquidacionTransferencia\NuevaLiquidacionTransferencia;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaRecorderTest extends TestCase
{
    use LiquidacionTransferenciaTables;

    private const string VOUCHER = 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 28 AND numerotipo = %d ORDER BY id_det';

    public function test_it_saves_the_header_lines_voucher_and_audit(): void
    {
        $con = $this->liquidationDatabase();

        $number = $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());

        // The seed has settlements up to 16.
        $this->assertSame(17, $number);
        $this->assertSame(
            [['17', '2026-03-10', '2026', '', '', 'APORTES DE ABRIL', '892', '', '1000.5', 'S', '1', '101']],
            $this->rows($con, "SELECT id_recaudo, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"),
        );
        $this->assertSame([['13', '600.25', 'S', '1.2.3', '16'], ['14', '400.25', 'S', '1.2.3', '21']], $this->rows($con, "SELECT ingreso, valor, estado, fuente, cc FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number} ORDER BY id_det"));
        // Only income 13 is gravado; the concept 102 of the cost center 02 has the newest accounts (1306 and 4110).
        $this->assertSame(
            [['1306', '892', '02', 'Causacion 13 Alumbrado publico', '600.25', '0'], ['4110', '892', '02', 'Causacion 13 Alumbrado publico', '0', '600.25']],
            $this->rows($con, sprintf(self::VOUCHER, $number)),
        );
        $this->assertSame([[(string) $number, '2026-03-10', 'APORTES DE ABRIL', '600.25', '600.25', '1']], $this->rows($con, "SELECT numerotipo, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp = 28"));
        $headerId = $this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 28')[0][0];
        $this->assertSame([[$headerId]], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));

        $this->assertSame([['4', '108', '3', 'crear', LiquidacionTransferenciaRecorder::AUDIT_FUNCTION, (string) $number]], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Valor|1,000.50', $detail['cabecera']);
        $this->assertContains('Forma de pago|CSF', $detail['cabecera']);
        $this->assertContains('Tercero|892-DEPARTAMENTO DEL META', $detail['cabecera']);
        $this->assertContains('Concepto|APORTES DE ABRIL', $detail['cabecera']);
        $this->assertSame(['13-Alumbrado publico|16-ADMINISTRACION CENTRAL|1.2.3-SOBRETASA|600.25', '14-Aseo|21-FONDO LOCAL|1.2.3-SOBRETASA|400.25'], $detail['detalle']['contenido']);
    }

    public function test_fix_the_number_is_the_one_the_table_gives_not_a_max_plus_one_apart_from_the_insert(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);

        $first = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        $second = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());

        $this->assertSame([17, 18], [$first, $second]);
        // The number is also the voucher's.
        $this->assertSame([['17'], ['18']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab WHERE tipo_comp = 28 ORDER BY numerotipo'));
    }

    public function test_fix_the_header_is_written_with_its_movement_and_the_columns_the_table_requires(): void
    {
        $con = $this->liquidationDatabase();
        // Strict mode, as production: banco, ncuentaban and cc have no default, so the legacy insert failed without them.
        $con->query("SET SESSION sql_mode='STRICT_ALL_TABLES'");

        $number = $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());

        $this->assertSame([['101', '', '', '']], $this->rows($con, "SELECT tipo_mov, banco, ncuentaban, cc FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_fix_the_total_is_the_sum_of_the_lines_computed_on_the_server(): void
    {
        $con = $this->liquidationDatabase();

        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [
            ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '0.1'],
            ['ingreso' => '14', 'seccion' => '21', 'fuente' => '1.2.3', 'valor' => '0.2'],
        ]]), $this->guard($con), $this->audit());

        // 0.1 + 0.2 is 0.30000000000000004 in floating point: the total is rounded to cents.
        $this->assertSame([['0.3']], $this->rows($con, "SELECT valortotal FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_a_settlement_that_does_not_require_accounting_gets_the_prefix_and_no_voucher(): void
    {
        $con = $this->liquidationDatabase();

        $number = $this->recorder($con)->create($this->newSettlement(['causacion' => '2', 'mediopago' => 'SSF', 'concepto' => 'recaudo ssf']), $this->guard($con), $this->audit());

        $this->assertSame([['ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF', '0', '2']], $this->rows($con, "SELECT concepto, idcomp, medio_pago FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = 28'));
        $this->assertSame(
            [['Forma de pago|SSF', 'Causación contable|No']],
            [array_values(array_filter(json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera'], static fn (string $line): bool => str_starts_with($line, 'Causación') || str_starts_with($line, 'Forma')))],
        );
    }

    public function test_legacy_quirk_the_contributor_is_saved_as_typed_without_looking_it_up(): void
    {
        $con = $this->liquidationDatabase();

        $number = $this->recorder($con)->create($this->newSettlement(['tercero' => '555-X']), $this->guard($con), $this->audit());

        $this->assertSame([['555-X']], $this->rows($con, "SELECT tercero FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_legacy_quirk_the_code_of_the_income_is_uppercased_in_the_voucher_detail_and_the_name_is_not(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("INSERT INTO tesoingresos VALUES ('ab', 'Cuota de Ñandú', 'S', 'S', '', '', 'S', 2, 1)");
        $con->query("INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES ('ab', '104', '4', 'C', '100', '', '', 'S', '2026', '', '')");

        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => 'ab', 'seccion' => '21', 'fuente' => '', 'valor' => '10']]]), $this->guard($con), $this->audit());

        $this->assertSame(['Causacion AB Cuota de Ñandú', 'Causacion AB Cuota de Ñandú'], array_column($this->rows($con, sprintf(self::VOUCHER, $number)), 3));
    }

    public function test_legacy_quirk_the_amounts_are_value_times_percentage_not_rounded_to_cents(): void
    {
        $con = $this->liquidationDatabase();
        // 33 % of concept 102 and 67 % of 104, which the cost center 02 of the section 16 has no accounts for (the percentages must add up to 100).
        $con->query("UPDATE tesoingresos_det SET porcentaje = '33' WHERE codigo = '13'");
        $con->query("INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES ('13', '104', '4', 'C', '67', '1.1.02.02', '', 'S', '2026', '1.2.3', '16')");

        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '100.123']]]), $this->guard($con), $this->audit());

        $this->assertSame([['1306', '33.04059', '0'], ['4110', '0', '33.04059']], array_map(static fn (array $row): array => [$row[0], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, $number))));
    }

    public function test_legacy_quirk_the_concept_accounts_are_the_newest_version_whatever_the_date_of_the_settlement(): void
    {
        $con = $this->liquidationDatabase();

        // 2020 is before the 2025 versions of 1306 and 4110: the newest ones are used all the same.
        $number = $this->recorder($con)->create($this->newSettlement(['fecha' => '2026-01-02']), $this->guard($con), $this->audit());
        $this->assertSame(['1306', '4110'], array_column($this->rows($con, sprintf(self::VOUCHER, $number)), 0));
    }

    public function test_fix_an_income_whose_concept_has_no_debit_account_is_refused_with_and_without_accounting(): void
    {
        $con = $this->liquidationDatabase();

        // Income 19's concept 105 has no accounts: the transfer collection would refuse it, so the settlement is not saved (the legacy saved it without those voucher lines).
        foreach (['1', '2'] as $accounted) {
            $this->assertRefused(
                $con,
                $this->newSettlement(['causacion' => $accounted, 'detalle' => [
                    ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '100'],
                    ['ingreso' => '19', 'seccion' => '16', 'fuente' => '', 'valor' => '50'],
                ]]),
                self::REFUSAL_19.'El concepto 105 no existe o no tiene cuenta contable activa con Débito = S, por lo que no genera asiento. Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
            );
        }
        $this->assertNothingWritten($con);
    }

    public function test_fix_an_income_without_accounting_lines_is_refused(): void
    {
        $con = $this->liquidationDatabase();

        $this->assertRefusedWith($con, $this->newSettlement(['detalle' => [['ingreso' => '17', 'seccion' => '16', 'fuente' => '', 'valor' => '1']]]), 'No tiene líneas de contabilización');
        $this->assertNothingWritten($con);
    }

    public function test_fix_with_accounting_a_gravado_income_whose_concept_has_no_credit_account_is_refused_and_without_it_is_saved(): void
    {
        $con = $this->liquidationDatabase();
        // The voucher posts both sides of the concept of a gravado income: without the credit one it would not balance.
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '102' AND debito = 'N'");

        $this->assertRefused(
            $con,
            $this->newSettlement(),
            'El ingreso 13 - Alumbrado publico está mal parametrizado y no se puede contabilizar completo: El concepto 102 no existe o no tiene cuenta contable activa con Débito = N, por lo que no genera asiento. Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
        );
        $this->assertNothingWritten($con);

        // Not accounted: no voucher, so the credit account is not needed.
        $number = $this->recorder($con)->create($this->newSettlement(['causacion' => '2']), $this->guard($con), $this->audit());
        $this->assertSame([['0']], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_an_income_that_is_not_gravado_needs_no_credit_account_with_accounting(): void
    {
        $con = $this->liquidationDatabase();

        // Income 14 is not gravado and its concept 103 only has the debit account: nothing of it is posted.
        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '14', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '50']]]), $this->guard($con), $this->audit());

        $this->assertSame([['0']], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
        $this->assertSame([['0']], $this->rows($con, "SELECT COUNT(*) FROM comprobante_cab WHERE numerotipo = {$number} AND tipo_comp = 28"));
    }

    public function test_the_percentages_of_an_income_must_add_up_to_100_with_and_without_accounting(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60' WHERE codigo = '13'");

        foreach (['1', '2'] as $accounted) {
            $this->assertRefused(
                $con,
                $this->newSettlement(['causacion' => $accounted]),
                'El ingreso 13 - Alumbrado publico está mal parametrizado y no se puede contabilizar completo: Los porcentajes suman 60 y deben sumar 100. Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
            );
        }
        $this->assertNothingWritten($con);
    }

    public function test_an_income_of_third_parties_or_that_does_not_affect_the_budget_needs_no_budget_account(): void
    {
        $con = $this->liquidationDatabase();

        // Income 15 does not affect the budget (is_cuenta 1) and has no budget account.
        $first = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '15', 'seccion' => '16', 'fuente' => '', 'valor' => '50']]]), $this->guard($con), $this->audit());
        // Income 13 for third parties (is_tercero 1) without its budget account.
        $con->query("UPDATE tesoingresos SET is_tercero = 1 WHERE codigo = '13'");
        $con->query("UPDATE tesoingresos_det SET cuentapres = '' WHERE codigo = '13'");
        $second = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '', 'valor' => '50']]]), $this->guard($con), $this->audit());

        $this->assertSame([['1', '1']], $this->rows($con, "SELECT SUM(id_recaudo = {$first}), SUM(id_recaudo = {$second}) FROM tesorecaudotransferencialiquidar_det"));
    }

    public function test_an_own_budgetary_income_without_a_budget_account_is_refused(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesoingresos_det SET cuentapres = '' WHERE codigo = '13'");

        foreach (['1', '2'] as $accounted) {
            $this->assertRefused(
                $con,
                $this->newSettlement(['causacion' => $accounted]),
                'El ingreso 13 - Alumbrado publico está mal parametrizado y no se puede contabilizar completo: Falta la cuenta presupuestal de una línea. Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
            );
        }
        $this->assertNothingWritten($con);
    }

    public function test_the_source_of_the_income_is_not_checked_because_the_settlement_carries_it(): void
    {
        $con = $this->liquidationDatabase();
        // Income 16's lines have sources, income 13 loses its line source and its sources: the collection takes the source from the settlement.
        $con->query("UPDATE tesoingresos_det SET fuente = '' WHERE codigo = '13'");
        $con->query("DELETE FROM tesoingresos_fuentes WHERE codigo = '13'");

        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '50']]]), $this->guard($con), $this->audit());

        $this->assertGreaterThan(0, $number);
    }

    public function test_the_check_reads_the_concept_accounts_in_force_on_the_date_of_the_settlement(): void
    {
        $con = $this->liquidationDatabase();
        // Concept 104 only has accounts from 2020; its debit one is moved to 2027.
        $con->query("UPDATE conceptoscontables_det SET fechainicial = '2027-01-01' WHERE codigo = '104' AND debito = 'S'");

        $this->assertRefusedWith($con, $this->newSettlement(['fecha' => '2026-03-10', 'causacion' => '2', 'detalle' => [['ingreso' => '15', 'seccion' => '16', 'fuente' => '', 'valor' => '50']]]), 'El concepto 104 no existe o no tiene cuenta contable activa con Débito = S');
        $number = $this->recorder($con)->create($this->newSettlement(['fecha' => '2027-02-01', 'causacion' => '2', 'detalle' => [['ingreso' => '15', 'seccion' => '16', 'fuente' => '', 'valor' => '50']]]), $this->guard($con), $this->audit());
        $this->assertGreaterThan(0, $number);
    }

    public function test_editing_refuses_a_badly_parametrized_income_and_changes_nothing(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        $state = fn (): array => $this->rows($con, 'SELECT (SELECT GROUP_CONCAT(valortotal) FROM tesorecaudotransferencialiquidar WHERE id_recaudo = '.$number.'), (SELECT GROUP_CONCAT(ingreso, valor) FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = '.$number.'), (SELECT GROUP_CONCAT(cuenta, valdebito, valcredito) FROM comprobante_det WHERE numerotipo = '.$number.' AND tipo_comp = 28), (SELECT COUNT(*) FROM auditoria)');
        $before = $state();

        // No debit account, with and without accounting.
        $this->assertUpdateRefused($con, $number, ['causacion' => '1', 'detalle' => [['ingreso' => '19', 'seccion' => '16', 'fuente' => '', 'valor' => '5']]], 'El concepto 105 no existe o no tiene cuenta contable activa con Débito = S');
        $this->assertUpdateRefused($con, $number, ['causacion' => '2', 'detalle' => [['ingreso' => '19', 'seccion' => '16', 'fuente' => '', 'valor' => '5']]], 'El concepto 105 no existe o no tiene cuenta contable activa con Débito = S');
        // Percentages and budget account of an income of the stored lines.
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60' WHERE codigo = '13'");
        $this->assertUpdateRefused($con, $number, ['causacion' => '2'], 'Los porcentajes suman 60 y deben sumar 100.');
        $con->query("UPDATE tesoingresos_det SET porcentaje = '100', cuentapres = '' WHERE codigo = '13'");
        $this->assertUpdateRefused($con, $number, ['causacion' => '2'], 'Falta la cuenta presupuestal de una línea.');
        $con->query("UPDATE tesoingresos_det SET cuentapres = '1.1.02.01' WHERE codigo = '13'");
        // No credit account: refused with accounting only.
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '102' AND debito = 'N'");
        $this->assertUpdateRefused($con, $number, ['causacion' => '1'], 'El concepto 102 no existe o no tiene cuenta contable activa con Débito = N');

        $this->assertSame($before, $state());

        // Not accounted, the credit account is not needed: the change is saved and its voucher deleted.
        $recorder->update($this->change($number, ['causacion' => '2']), $this->guard($con), $this->audit());
        $this->assertSame([['0']], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_reflecting_and_annulling_still_work_when_the_income_became_badly_parametrized(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        // The percentages no longer add up and the budget account is gone after the settlement was saved: the existing document is not touched.
        $con->query("UPDATE tesoingresos_det SET porcentaje = '60', cuentapres = '' WHERE codigo = '13'");

        $recorder->reflect($number, $this->guard($con), $this->audit());
        $this->assertSame([['1306', '360.15', '0'], ['4110', '0', '360.15']], array_map(static fn (array $row): array => [$row[0], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, $number))));

        $recorder->annul($number, $this->guard($con), $this->audit());
        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_fix_an_income_with_several_vigencias_posts_only_the_latest_one(): void
    {
        $con = $this->liquidationDatabase();

        // Income 16: 2026 has 60 % of concept 102 and 40 % of 104; 2025 has 100 % of 102 and is not posted.
        $number = $this->recorder($con)->create($this->newSettlement(['detalle' => [['ingreso' => '16', 'seccion' => '21', 'fuente' => '', 'valor' => '100']]]), $this->guard($con), $this->audit());

        $this->assertSame(
            [['1305', '60', '0'], ['4110', '0', '60'], ['1305', '40', '0'], ['4111', '0', '40']],
            array_map(static fn (array $row): array => [$row[0], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, $number))),
        );
    }

    public function test_a_closed_date_is_refused_with_the_legacy_message_and_nothing_is_saved(): void
    {
        $con = $this->liquidationDatabase();

        try {
            $this->recorder($con)->create($this->newSettlement(['fecha' => '2025-12-31']), $this->guard($con), $this->audit());
            $this->fail('Saved in a closed period.');
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertSame('No es posible guardar, la fecha está bloqueada.', $e->getMessage());
        }

        $this->assertNothingWritten($con);
    }

    public function test_an_income_that_does_not_exist_or_a_concept_that_is_too_long_is_refused(): void
    {
        $con = $this->liquidationDatabase();

        foreach ([
            [['detalle' => [['ingreso' => '99', 'seccion' => '16', 'fuente' => '', 'valor' => '1']]], 'El ingreso 99 no existe.'],
            [['concepto' => str_repeat('A', 201)], 'El concepto es demasiado largo (máximo 200 caracteres).'],
            // The prefix counts too.
            [['causacion' => '2', 'concepto' => str_repeat('A', 160)], 'El concepto es demasiado largo (máximo 200 caracteres).'],
        ] as [$input, $message]) {
            try {
                $this->recorder($con)->create($this->newSettlement($input), $this->guard($con), $this->audit());
                $this->fail('Saved an invalid settlement: '.$message);
            } catch (InvalidLiquidacionTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertNothingWritten($con);
    }

    public function test_a_save_the_voucher_store_refuses_rolls_everything_back(): void
    {
        $con = $this->liquidationDatabase();
        // The next number already has an active voucher, so the store refuses it after the header and the lines were written.
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (17, 28, '2026-01-05', 'OTRO', 1, 1, 1, 0, '1')");

        try {
            $this->recorder($con)->create($this->newSettlement(), $this->guard($con), $this->audit());
            $this->fail('Saved over an active voucher.');
        } catch (InvalidComprobanteWrite) {
            $this->assertSame([['8', '8', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesorecaudotransferencialiquidar), (SELECT COUNT(*) FROM tesorecaudotransferencialiquidar_det), (SELECT COUNT(*) FROM auditoria)'));
        }
    }

    public function test_editing_writes_header_lines_voucher_and_audit_again(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        $oldHeader = $this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 28')[0][0];

        $recorder->update($this->change($number, ['fecha' => '2026-03-12', 'tercero' => '8925', 'mediopago' => 'SSF', 'concepto' => 'ignored', 'detalle' => [
            ['ingreso' => '13', 'seccion' => '21', 'fuente' => '1.2.3', 'valor' => '250'],
        ]]), $this->guard($con), $this->audit());

        // The concept is kept (the field is disabled in Ver); date, contributor, medium and total change.
        $this->assertSame(
            [['2026-03-12', '2026', 'APORTES DE ABRIL', '8925', '250', 'S', '2', '101']],
            $this->rows($con, "SELECT fecha, vigencia, concepto, tercero, valortotal, estado, medio_pago, tipo_mov FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"),
        );
        $this->assertSame([['13', '250', '1.2.3', '21']], $this->rows($con, "SELECT ingreso, valor, fuente, cc FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number}"));
        // Section 21 has no cost center (01): the concept 102 of 01 has 1305 and 4110.
        $this->assertSame([['1305', '8925', '01', '250', '0'], ['4110', '8925', '01', '0', '250']], array_map(static fn (array $row): array => [$row[0], $row[1], $row[2], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, $number))));
        $this->assertSame([['2026-03-12', 'APORTES DE ABRIL', '1']], $this->rows($con, "SELECT fecha, concepto, estado FROM comprobante_cab WHERE tipo_comp = 28 AND numerotipo = {$number}"));
        $newHeader = $this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 28')[0][0];
        $this->assertNotSame($oldHeader, $newHeader);
        $this->assertSame([[$newHeader]], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));

        $audit = $this->rows($con, "SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria WHERE accion = 'editar'");
        $this->assertSame(['editar', LiquidacionTransferenciaRecorder::AUDIT_FUNCTION, (string) $number], array_slice($audit[0], 0, 3));
        $detail = json_decode($audit[0][3], true);
        $this->assertContains('Fecha|2026-03-10 → 2026-03-12', $detail['cabecera']);
        $this->assertContains('Tercero|892 → 8925', $detail['cabecera']);
        $this->assertContains('Medio de pago|CSF → SSF', $detail['cabecera']);
        $this->assertContains('Valor|1,000.50 → 250.00', $detail['cabecera']);
        $this->assertSame(['Eliminada|Ingreso|13|600.25', 'Eliminada|Ingreso|14|400.25', 'Eliminada|Débito|1306|600.25', 'Eliminada|Crédito|4110|600.25', 'Agregada|Ingreso|13|250.00', 'Agregada|Débito|1305|250.00', 'Agregada|Crédito|4110|250.00'], $detail['detalle']['contenido']);
    }

    public function test_editing_without_changes_says_so_in_the_audit(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());

        $recorder->update($this->change($number), $this->guard($con), $this->audit());

        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0], true);
        $this->assertContains('Cambios|Ninguno', $detail['cabecera']);
    }

    public function test_fix_the_prefix_follows_the_accounting_and_is_never_repeated(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        $prefix = LiquidacionTransferencia::NO_ACCOUNTING_PREFIX;
        $concepts = fn (): array => $this->rows($con, "SELECT concepto, idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}");

        // Without accounting: the prefix is added and the voucher deleted.
        $recorder->update($this->change($number, ['causacion' => '2']), $this->guard($con), $this->audit());
        $this->assertSame([[$prefix.'APORTES DE ABRIL', '0']], $concepts());
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM comprobante_det)'));

        // Saved again without accounting: the prefix is not added twice (the legacy page did).
        $recorder->update($this->change($number, ['causacion' => '2']), $this->guard($con), $this->audit());
        $this->assertSame([[$prefix.'APORTES DE ABRIL', '0']], $concepts());

        // With accounting again: the prefix goes and the voucher is written, with the concept without it.
        $recorder->update($this->change($number, ['causacion' => '1']), $this->guard($con), $this->audit());
        $this->assertSame('APORTES DE ABRIL', $concepts()[0][0]);
        $this->assertNotSame('0', $concepts()[0][1]);
        $this->assertSame([['APORTES DE ABRIL']], $this->rows($con, "SELECT concepto FROM comprobante_cab WHERE tipo_comp = 28 AND numerotipo = {$number}"));
    }

    public function test_fix_the_accounting_of_a_stored_settlement_is_read_from_its_concept(): void
    {
        $con = $this->liquidationDatabase();

        // Settlement 11 has the prefix, so it is not accounted: saved without accounting it keeps its concept.
        $this->recorder($con)->update($this->change(11, ['causacion' => '2', 'tercero' => '1007', 'mediopago' => 'SSF']), $this->guard($con), $this->audit());

        $this->assertSame([['ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF']], $this->rows($con, 'SELECT concepto FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 11'));
        $this->assertTrue($this->repository()->find(11)->isAccounted() === false);
    }

    public function test_editing_a_settlement_without_a_voucher_creates_it(): void
    {
        $con = $this->liquidationDatabase();

        // Seeded settlement 10 has no voucher yet.
        $this->recorder($con)->update($this->change(10), $this->guard($con), $this->audit());

        $this->assertSame(['1306', '4110'], array_column($this->rows($con, sprintf(self::VOUCHER, 10)), 0));
    }

    public function test_fix_editing_checks_the_stored_date_and_the_new_one(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET fecha = '2025-12-30' WHERE id_recaudo = 10");

        foreach ([[10, '2026-03-10'], [11, '2025-12-31']] as [$number, $date]) {
            try {
                $this->recorder($con)->update($this->change($number, ['fecha' => $date]), $this->guard($con), $this->audit());
                $this->fail('Changed a settlement in a closed period.');
            } catch (InvalidLiquidacionTransferencia $e) {
                $this->assertSame('No es posible guardar, la fecha está bloqueada.', $e->getMessage());
            }
        }

        $this->assertSame([['2025-12-30'], ['2026-03-02']], $this->rows($con, 'SELECT fecha FROM tesorecaudotransferencialiquidar WHERE id_recaudo IN (10, 11) ORDER BY id_recaudo'));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function unchangeable(): array
    {
        return [
            'paid' => [12, LiquidacionTransferenciaRecorder::NOT_ACTIVE],
            'annulled' => [14, LiquidacionTransferenciaRecorder::NOT_ACTIVE],
            'reversed' => [15, LiquidacionTransferenciaRecorder::NOT_ACTIVE],
            // Deliberate fix: still S, but an active collection collects it.
            'collected while active' => [13, LiquidacionTransferenciaRecorder::COLLECTED],
            'missing' => [99, 'La liquidación 99 no existe.'],
        ];
    }

    #[DataProvider('unchangeable')]
    public function test_only_an_active_settlement_without_an_active_collection_can_be_edited(int $number, string $message): void
    {
        $con = $this->liquidationDatabase();
        $before = $this->rows($con, 'SELECT * FROM tesorecaudotransferencialiquidar ORDER BY id_recaudo, tipo_mov');

        try {
            $this->recorder($con)->update($this->change($number, ['concepto' => 'otro']), $this->guard($con), $this->audit());
            $this->fail('Changed an unchangeable settlement.');
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertSame($message, $e->getMessage());
        }

        $this->assertSame($before, $this->rows($con, 'SELECT * FROM tesorecaudotransferencialiquidar ORDER BY id_recaudo, tipo_mov'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_a_settlement_whose_only_collection_was_annulled_can_be_edited_and_annulled(): void
    {
        $con = $this->liquidationDatabase();

        // 16 is S and its collection 3 is annulled.
        $this->recorder($con)->update($this->change(16), $this->guard($con), $this->audit());
        $this->recorder($con)->annul(16, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 16 AND tipo_mov = '101'"));
    }

    public function test_annulling_sets_n_annuls_the_voucher_and_keeps_the_lines(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());

        $recorder->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE tipo_comp = 28'));
        $this->assertSame([['0'], ['0']], $this->rows($con, "SELECT estado FROM comprobante_det WHERE tipo_comp = 28 AND numerotipo = {$number}"));
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number}"));
        $this->assertSame(['crear', 'anular'], array_column($this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'), 0));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0], true);
        $this->assertContains('Estado|Activo → Anulado', $detail['cabecera']);
        $this->assertContains('Tercero|892-DEPARTAMENTO DEL META', $detail['cabecera']);
        $this->assertContains('Valor|1,000.50', $detail['cabecera']);
    }

    public function test_annulling_a_settlement_without_a_voucher_only_sets_n(): void
    {
        $con = $this->liquidationDatabase();

        $this->recorder($con)->annul(10, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 10 AND tipo_mov = '101'"));
    }

    #[DataProvider('unchangeable')]
    public function test_only_an_active_settlement_without_an_active_collection_can_be_annulled(int $number, string $message): void
    {
        $con = $this->liquidationDatabase();
        $before = $this->rows($con, 'SELECT * FROM tesorecaudotransferencialiquidar ORDER BY id_recaudo, tipo_mov');

        try {
            $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
            $this->fail('Annulled an unannullable settlement.');
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertSame(str_replace('actualizar', 'anular', $message), $e->getMessage());
        }

        $this->assertSame($before, $this->rows($con, 'SELECT * FROM tesorecaudotransferencialiquidar ORDER BY id_recaudo, tipo_mov'));
    }

    public function test_annulling_checks_the_stored_date(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET fecha = '2025-12-30' WHERE id_recaudo = 10");

        try {
            $this->recorder($con)->annul(10, $this->guard($con), $this->audit());
            $this->fail('Annulled in a closed period.');
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertSame('No es posible anular, la fecha está bloqueada.', $e->getMessage());
        }
    }

    public function test_reflecting_writes_the_voucher_again_and_keeps_the_lines(): void
    {
        $con = $this->liquidationDatabase();
        $detIds = $this->rows($con, 'SELECT id_det FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = 10 ORDER BY id_det');

        $this->recorder($con)->reflect(10, $this->guard($con), $this->audit());

        $this->assertSame(['1306', '4110'], array_column($this->rows($con, sprintf(self::VOUCHER, 10)), 0));
        $this->assertSame([['2026-03-01', 'APORTES DE MARZO']], $this->rows($con, 'SELECT fecha, concepto FROM comprobante_cab WHERE tipo_comp = 28 AND numerotipo = 10'));
        $headerId = $this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 28 AND numerotipo = 10')[0][0];
        $this->assertSame([[$headerId]], $this->rows($con, 'SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 10 AND tipo_mov = \'101\''));
        // Fix: the lines are not written again (the legacy reflect lost the ones whose income no longer exists).
        $this->assertSame($detIds, $this->rows($con, 'SELECT id_det FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = 10 ORDER BY id_det'));
        $this->assertSame([['reflejar', LiquidacionTransferenciaRecorder::REFLECT_AUDIT_FUNCTION, '10']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Agregada|Débito|1306|600.25', $detail['detalle']['contenido']);
    }

    public function test_legacy_quirk_reflecting_forces_accounting_on_for_a_settlement_that_does_not_require_it(): void
    {
        $con = $this->liquidationDatabase();

        // Settlement 11 carries the prefix: reflect writes its voucher anyway, with the concept as stored.
        $this->recorder($con)->reflect(11, $this->guard($con), $this->audit());

        $this->assertSame(['1306', '4110'], array_column($this->rows($con, sprintf(self::VOUCHER, 11)), 0));
        $this->assertSame([['ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF']], $this->rows($con, 'SELECT concepto FROM comprobante_cab WHERE tipo_comp = 28 AND numerotipo = 11'));
        $this->assertSame([['ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF']], $this->rows($con, "SELECT concepto FROM tesorecaudotransferencialiquidar WHERE id_recaudo = 11"));
    }

    public function test_legacy_quirk_every_state_but_annulled_can_be_reflected(): void
    {
        $con = $this->liquidationDatabase();

        foreach ([12, 13, 15, 16] as $number) {
            $this->recorder($con)->reflect($number, $this->guard($con), $this->audit());
            $this->assertSame([['1306', '4110']], [array_column($this->rows($con, sprintf(self::VOUCHER, $number)), 0)]);
        }
        // Their state is not touched.
        $this->assertSame([['P'], ['S'], ['R'], ['S']], $this->rows($con, "SELECT estado FROM tesorecaudotransferencialiquidar WHERE id_recaudo IN (12, 13, 15, 16) AND tipo_mov = '101' ORDER BY id_recaudo"));
    }

    public function test_an_annulled_settlement_cannot_be_reflected_and_neither_can_a_missing_one_or_a_closed_date(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET fecha = '2025-12-30' WHERE id_recaudo = 10");

        foreach ([[14, 'Este documento fue anulado, no se puede reflejar.'], [99, 'Datos no encontrados.'], [10, 'No es posible reflejar, la fecha está bloqueada.']] as [$number, $message]) {
            try {
                $this->recorder($con)->reflect($number, $this->guard($con), $this->audit());
                $this->fail('Reflected what cannot be.');
            } catch (InvalidLiquidacionTransferencia $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_fix_reflecting_does_not_lose_a_line_whose_income_no_longer_exists(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("DELETE FROM tesoingresos WHERE codigo = '14'");

        $this->recorder($con)->reflect(10, $this->guard($con), $this->audit());

        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = 10'));
        $this->assertSame(['1306', '4110'], array_column($this->rows($con, sprintf(self::VOUCHER, 10)), 0));
    }

    public function test_reflecting_a_settlement_with_nothing_to_post_deletes_its_stored_voucher(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        $con->query("UPDATE tesoingresos SET gravado = 'N' WHERE codigo = '13'");

        $recorder->reflect($number, $this->guard($con), $this->audit());

        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM comprobante_det)'));
        $this->assertSame([['0']], $this->rows($con, "SELECT idcomp FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
    }

    public function test_a_voucher_the_store_refuses_rolls_the_edit_back(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newSettlement(), $this->guard($con), $this->audit());
        // The stored voucher is in a closed period (its date differs from the settlement's): the store refuses
        // to replace it after the header and its lines were changed.
        $con->query("UPDATE comprobante_cab SET fecha = '2025-12-30' WHERE tipo_comp = 28 AND numerotipo = {$number}");
        $before = $this->rows($con, "SELECT * FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number}");

        try {
            $recorder->update($this->change($number, ['tercero' => '8925', 'detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '', 'valor' => '1']]]), $this->guard($con), $this->audit());
            $this->fail('Saved over a voucher of a closed period.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['892', '1000.5']], $this->rows($con, "SELECT tercero, valortotal FROM tesorecaudotransferencialiquidar WHERE id_recaudo = {$number}"));
        $this->assertSame($before, $this->rows($con, "SELECT * FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_it_offers_guardar_and_anular_only_for_an_active_settlement_without_collection_in_an_open_period(): void
    {
        $con = $this->liquidationDatabase();
        $recorder = $this->recorder($con);

        $this->assertTrue($recorder->canChange($this->repository()->find(10), 'jdoe'));
        $this->assertTrue($recorder->canChange($this->repository()->find(16), 'jdoe'));
        foreach ([12, 13, 14, 15] as $number) {
            $this->assertFalse($recorder->canChange($this->repository()->find($number), 'jdoe'));
        }
        $con->query("UPDATE tesorecaudotransferencialiquidar SET fecha = '2025-12-30' WHERE id_recaudo = 10");
        $this->assertFalse($recorder->canChange($this->repository()->find(10), 'jdoe'));
    }

    private const string REFUSAL_19 = 'El ingreso 19 - Sin cuenta está mal parametrizado y no se puede contabilizar completo: ';

    /**
     * Saving it is refused with exactly this message.
     */
    private function assertRefused(mysqli $con, NuevaLiquidacionTransferencia $settlement, string $message): void
    {
        try {
            $this->recorder($con)->create($settlement, $this->guard($con), $this->audit());
            $this->fail('Saved a badly parametrized income: '.$message);
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function assertRefusedWith(mysqli $con, NuevaLiquidacionTransferencia $settlement, string $fragment): void
    {
        try {
            $this->recorder($con)->create($settlement, $this->guard($con), $this->audit());
            $this->fail('Saved a badly parametrized income: '.$fragment);
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertStringContainsString($fragment, $e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertUpdateRefused(mysqli $con, int $number, array $input, string $fragment): void
    {
        try {
            $this->recorder($con)->update($this->change($number, $input), $this->guard($con), $this->audit());
            $this->fail('Changed a settlement to a badly parametrized income: '.$fragment);
        } catch (InvalidLiquidacionTransferencia $e) {
            $this->assertStringContainsString($fragment, $e->getMessage());
        }
    }

    private function assertNothingWritten(mysqli $con): void
    {
        $this->assertSame([['8', '8', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesorecaudotransferencialiquidar), (SELECT COUNT(*) FROM tesorecaudotransferencialiquidar_det), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }
}
