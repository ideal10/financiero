<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialForm;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialLinea;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialRecorder;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\InvalidIngresoPredial;
use PHPUnit\Framework\TestCase;

final class IngresoPredialRecorderTest extends TestCase
{
    use IngresoPredialTables;

    public function test_deactivating_a_code_writes_its_state_and_audits_the_change(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'SOBRETASA BOMBERIL');

        (new IngresoPredialRecorder($con))->setStatus('10', 'N', $this->audit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesoingresos_predial WHERE codigo = '10'"));
        $this->assertSame(
            [['4', '86', '7', 'editar', '10.0.0.1', 'Ingresos predial', '2026-12-21 10:00:00', '10', '{"cabecera":["Ingreso|10 - SOBRETASA BOMBERIL","Estado|Activo → Inactivo"],"detalle":{"columnas":[],"contenido":[]}}']],
            $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle FROM auditoria'),
        );
    }

    public function test_activating_an_inactive_code_writes_s(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR', 'N');

        (new IngresoPredialRecorder($con))->setStatus('04', 'S', $this->audit());

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoingresos_predial'));
        $this->assertStringContainsString('Estado|Inactivo → Activo', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_switching_a_code_ams_posts_under_leaves_its_accounting_lines_and_what_ams_reads_unchanged(): void
    {
        // 04 (rural, prior years) is the code AMS posts with that the legacy screen let you switch.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'IMPUESTO PREDIAL RURAL VIGENCIA ANTERIOR');
        $this->storeLine($con, '04', '31', '', '2022');
        $this->storeLine($con, '04', '20', '1.1.01.02', '2023');
        $this->storeLine($con, '04', '28', '1.1.02.06', '2023', source: '1.2.2');
        $lines = $this->rows($con, 'SELECT * FROM tesoingresos_predial_det ORDER BY id_det');
        $concepts = ContabilizacionReciboCaja::incomeConcepts($con, '04');

        $recorder = new IngresoPredialRecorder($con);
        $recorder->setStatus('04', 'N', $this->audit());

        $this->assertSame($lines, $this->rows($con, 'SELECT * FROM tesoingresos_predial_det ORDER BY id_det'));
        $this->assertSame($concepts, ContabilizacionReciboCaja::incomeConcepts($con, '04'));
        $this->assertSame([
            ['concept' => '20', 'budget_account' => '1.1.01.02', 'source' => '1.2.1'],
            ['concept' => '28', 'budget_account' => '1.1.02.06', 'source' => '1.2.2'],
        ], $concepts);
        $this->assertSame([['04', 'IMPUESTO PREDIAL RURAL VIGENCIA ANTERIOR', 'C', 'N', '', 'normal', '']], $this->rows($con, 'SELECT * FROM tesoingresos_predial'));
    }

    public function test_the_locked_codes_are_refused_and_nothing_is_written(): void
    {
        $con = $this->incomeDatabase();
        foreach (['01', '02', '03', 'P07', 'P64', '1'] as $code) {
            $this->storeIncome($con, $code, 'BLOQUEADO '.$code);
        }
        $recorder = new IngresoPredialRecorder($con);

        foreach (['01', '02', '03', 'P07', 'P64', '1'] as $code) {
            try {
                $recorder->setStatus($code, 'N', $this->audit());
                $this->fail("The locked code {$code} was switched.");
            } catch (InvalidIngresoPredial $e) {
                $this->assertSame("El ingreso {$code} no se puede activar ni desactivar: lo usan los recaudos de predial.", $e->getMessage());
            }
        }

        $this->assertSame([['0']], $this->rows($con, "SELECT COUNT(*) FROM tesoingresos_predial WHERE estado <> 'S'"));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_an_unknown_code_or_one_without_state_is_refused(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '05', 'SIN ESTADO', '');
        $recorder = new IngresoPredialRecorder($con);

        foreach (['99', '05', "10' OR '1'='1"] as $code) {
            try {
                $recorder->setStatus($code, 'S', $this->audit());
                $this->fail("The code {$code} was switched.");
            } catch (InvalidIngresoPredial $e) {
                $this->assertSame(IngresoPredialRecorder::NOT_FOUND, $e->getMessage());
            }
        }
        $this->assertSame([['']], $this->rows($con, 'SELECT estado FROM tesoingresos_predial'));
    }

    public function test_a_state_other_than_s_or_n_is_refused(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'SOBRETASA');

        $this->expectExceptionObject(new InvalidIngresoPredial(IngresoPredialRecorder::INVALID_STATUS));

        (new IngresoPredialRecorder($con))->setStatus('10', '', $this->audit());
    }

    public function test_switching_to_the_state_the_code_has_writes_nothing(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'SOBRETASA', 'N');

        (new IngresoPredialRecorder($con))->setStatus('10', 'N', $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoingresos_predial'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_without_a_menu_option_the_state_changes_without_an_audit_entry(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'SOBRETASA');

        (new IngresoPredialRecorder($con))->setStatus('10', 'N', $this->audit(moduleId: 0));

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoingresos_predial'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_a_new_code_takes_the_next_numeric_code_with_a_leading_zero_and_ignores_codes_starting_with_a_letter(): void
    {
        $con = $this->incomeDatabase();
        foreach (['01', '02', '03', '04', 'P07', 'P64'] as $code) {
            $this->storeIncome($con, $code, 'INGRESO '.$code);
        }

        $code = (new IngresoPredialRecorder($con))->create($this->form('ALUMBRADO PUBLICO'), '2026', $this->audit());

        $this->assertSame('05', $code);
        $this->assertSame([['05', 'ALUMBRADO PUBLICO', 'C', 'S', '', '', '']], $this->rows($con, "SELECT * FROM tesoingresos_predial WHERE codigo = '05'"));
    }

    public function test_numbering_past_nine_has_no_leading_zero_and_the_first_code_is_01(): void
    {
        $this->assertSame('01', IngresoPredialRecorder::nextCode(null));
        $this->assertSame('09', IngresoPredialRecorder::nextCode('8'));
        $this->assertSame('10', IngresoPredialRecorder::nextCode('9'));
        $this->expectExceptionObject(new InvalidIngresoPredial('No quedan códigos de ingreso disponibles.'));
        IngresoPredialRecorder::nextCode('9999');
    }

    public function test_a_new_code_stores_its_lines_under_the_users_fiscal_year_and_ams_posts_with_them(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR');

        $code = (new IngresoPredialRecorder($con))->create($this->form('ALUMBRADO PUBLICO'), '2026', $this->audit());

        $this->assertSame(
            [['05', '34', '4', 'C', '100', '1.1.01.34', 'C-1', 'S', '2026', '1.2.1'], ['05', '35', '4', 'C', '50.5', '', '', 'S', '2026', '']],
            $this->rows($con, 'SELECT codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente FROM tesoingresos_predial_det ORDER BY id_det'),
        );
        $this->assertSame([
            ['concept' => '34', 'budget_account' => '1.1.01.34', 'source' => '1.2.1'],
            ['concept' => '35', 'budget_account' => '', 'source' => ''],
        ], ContabilizacionReciboCaja::incomeConcepts($con, $code));
    }

    public function test_creating_audits_what_was_saved_with_its_lines(): void
    {
        $con = $this->incomeDatabase();

        (new IngresoPredialRecorder($con))->create($this->form('ALUMBRADO PUBLICO'), '2026', $this->audit());

        $this->assertSame(
            [['crear', 'Ingresos predial', '01', '{"cabecera":["Código|01","Nombre|ALUMBRADO PUBLICO","Tipo|Compuesto","Vigencia|2026"],"detalle":{"columnas":["Concepto","Cuenta presupuestal","Cuenta clasificadora","Fuente","Porcentaje"],"contenido":["34|1.1.01.34|C-1|1.2.1|100","35||||50.5"]}}']],
            $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria'),
        );
    }

    public function test_saving_without_a_fiscal_year_is_refused_and_writes_nothing(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR');
        $recorder = new IngresoPredialRecorder($con);

        foreach (['create', 'update'] as $action) {
            try {
                $action === 'create'
                    ? $recorder->create($this->form('NUEVO'), '', $this->audit())
                    : $recorder->update('04', $this->form('NUEVO'), '', $this->audit());
                $this->fail("{$action} saved without a fiscal year.");
            } catch (InvalidIngresoPredial $e) {
                $this->assertSame(IngresoPredialRecorder::NO_FISCAL_YEAR, $e->getMessage());
            }
        }
        $this->assertSame([['04', 'RURAL ANTERIOR']], $this->rows($con, 'SELECT codigo, nombre FROM tesoingresos_predial'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoingresos_predial_det'));
    }

    public function test_editing_in_the_latest_year_replaces_its_lines_and_changes_what_ams_posts_with(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR');
        $this->storeLine($con, '04', '23', '1.1.01.02', '2025');
        $this->storeLine($con, '04', '31', '', '2025');

        (new IngresoPredialRecorder($con))->update('04', $this->form('IMPUESTO PREDIAL RURAL VIGENCIA ANTERIOR'), '2025', $this->audit());

        $this->assertSame([['IMPUESTO PREDIAL RURAL VIGENCIA ANTERIOR', 'C', 'S']], $this->rows($con, 'SELECT nombre, tipo, estado FROM tesoingresos_predial'));
        $this->assertSame([
            ['concept' => '34', 'budget_account' => '1.1.01.34', 'source' => '1.2.1'],
            ['concept' => '35', 'budget_account' => '', 'source' => ''],
        ], ContabilizacionReciboCaja::incomeConcepts($con, '04'));
    }

    public function test_editing_in_a_new_year_keeps_the_older_years_and_ams_moves_to_the_new_one(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeLine($con, '01', '20', '1.1.01.01', '2025');

        (new IngresoPredialRecorder($con))->update('01', $this->form('URBANO ACTUAL'), '2026', $this->audit());

        $this->assertSame([['2025', '20'], ['2026', '34'], ['2026', '35']], $this->rows($con, 'SELECT vigencia, concepto FROM tesoingresos_predial_det ORDER BY id_det'));
        $this->assertSame(['34', '35'], array_column(ContabilizacionReciboCaja::incomeConcepts($con, '01'), 'concept'));
    }

    public function test_quirk_editing_in_a_year_older_than_the_latest_changes_nothing_ams_posts_with(): void
    {
        // Legacy: DELETE … AND vigencia = '$vigusu', then INSERT with $vigusu, whatever the latest year.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeLine($con, '01', '20', '1.1.01.01', '2024');
        $this->storeLine($con, '01', '22', '1.1.01.03', '2025');
        $latest = ContabilizacionReciboCaja::incomeConcepts($con, '01');

        (new IngresoPredialRecorder($con))->update('01', $this->form('URBANO ACTUAL'), '2024', $this->audit());

        $this->assertSame($latest, ContabilizacionReciboCaja::incomeConcepts($con, '01'));
        $this->assertSame([['2025', '22'], ['2024', '34'], ['2024', '35']], $this->rows($con, 'SELECT vigencia, concepto FROM tesoingresos_predial_det ORDER BY id_det'));
    }

    public function test_editing_only_replaces_type_c_lines_of_that_year_and_code(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeIncome($con, '02', 'URBANO ANTERIOR');
        $this->storeLine($con, '01', '20', '1.1.01.01', '2026');
        $this->storeLine($con, '02', '22', '1.1.01.03', '2026');
        $con->query("INSERT INTO tesoingresos_predial_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente) VALUES ('01', '28', '4', 'X', '100', '', '', 'S', '2026', '')");

        (new IngresoPredialRecorder($con))->update('01', $this->form('URBANO ACTUAL'), '2026', $this->audit());

        $this->assertSame(
            [['02', '22', 'C'], ['01', '28', 'X'], ['01', '34', 'C'], ['01', '35', 'C']],
            $this->rows($con, 'SELECT codigo, concepto, tipoconce FROM tesoingresos_predial_det ORDER BY id_det'),
        );
    }

    public function test_editing_audits_the_name_change_and_the_lines_added_and_removed(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL');
        $this->storeLine($con, '04', '34', '1.1.01.34', '2026', source: '1.2.1');
        $con->query("UPDATE tesoingresos_predial_det SET cuenta_clasificadora = 'C-1'");
        $this->storeLine($con, '04', '23', '1.1.01.02', '2026');

        (new IngresoPredialRecorder($con))->update('04', $this->form('RURAL ANTERIOR'), '2026', $this->audit());

        $this->assertSame(
            [['editar', '04', '{"cabecera":["Código|04","Vigencia|2026","Nombre|RURAL → RURAL ANTERIOR"],"detalle":{"columnas":["Cambio","Concepto","Cuenta presupuestal","Cuenta clasificadora","Fuente","Porcentaje"],"contenido":["Eliminada|23|1.1.01.02||1.2.1|100","Agregada|35||||50.5"]}}']],
            $this->rows($con, 'SELECT accion, consecutivo, detalle FROM auditoria'),
        );
    }

    public function test_editing_an_unknown_code_is_refused(): void
    {
        $con = $this->incomeDatabase();

        $this->expectExceptionObject(new InvalidIngresoPredial(IngresoPredialRecorder::NOT_FOUND));

        (new IngresoPredialRecorder($con))->update('99', $this->form('NUEVO'), '2026', $this->audit());
    }

    private function form(string $name): IngresoPredialForm
    {
        return new IngresoPredialForm($name, [
            new IngresoPredialLinea('34', '1.1.01.34', 'C-1', '1.2.1', '100'),
            new IngresoPredialLinea('35', '', '', '', '50.5'),
        ]);
    }
}
