<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsEditor;
use Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository;
use Modules\Contabilidad\CatalogoCuentas\InvalidAccount;
use App\Audit\AuditContext;
use mysqli;
use mysqli_sql_exception;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ChartOfAccountsEditorTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_check_gives_what_the_new_account_will_be(): void
    {
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($this->chart()));

        $this->assertSame(['nature' => 'DEBITO', 'type' => 'Auxiliar'], $editor->check(' 111005003 '));
        $this->assertSame(['nature' => 'CREDITO', 'type' => 'Mayor'], $editor->check('2401'));
    }

    public function test_it_creates_a_mayor_account_without_cost_center_or_third_party(): void
    {
        $con = $this->chart();

        $account = (new ChartOfAccountsEditor(new ChartOfAccountsRepository($con)))->create('2401', "  CUENTAS   por pagar, \u{00E1}reas  ", 'credito');

        $this->assertSame(['code' => '2401', 'name' => 'CUENTAS por pagar, áreas', 'nature' => 'CREDITO', 'type' => 'Mayor'], $account);
        $this->assertSame(['2401', 'CUENTAS por pagar, áreas', 'CREDITO', 'N', 'N', 'Mayor', 'S'], $this->stored($con, '2401'));
    }

    public function test_it_creates_an_auxiliary_account_with_cost_center_and_third_party(): void
    {
        $con = $this->chart();

        (new ChartOfAccountsEditor(new ChartOfAccountsRepository($con)))->create('111005003', 'BANCO TRES', 'DEBITO');

        $this->assertSame(['111005003', 'BANCO TRES', 'DEBITO', 'S', 'S', 'Auxiliar', 'S'], $this->stored($con, '111005003'));
    }

    public function test_saving_checks_the_code_again(): void
    {
        $con = $this->chart();
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($con));

        foreach (['' => 'Digite el número de la cuenta contable', '111005001' => 'Esta cuenta contable ya ha sido creada', '111006001' => 'No tiene una cuenta mayor creada'] as $code => $message) {
            try {
                $editor->create((string) $code, 'NOMBRE', 'DEBITO');
                $this->fail("{$code} should be refused");
            } catch (InvalidAccount $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame('7', $con->query('SELECT COUNT(*) FROM cuentasnicsp')->fetch_row()[0]);
    }

    public function test_the_name_and_the_nature_are_required(): void
    {
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($this->chart()));

        $this->expectExceptionObject(new InvalidAccount('Todos los campos con (*) son obligatorios'));
        $editor->create('2401', 'NOMBRE', 'OTRA');
    }

    public function test_an_empty_name_is_refused(): void
    {
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($this->chart()));

        $this->expectExceptionObject(new InvalidAccount('Todos los campos con (*) son obligatorios'));
        $editor->update('1110', '   ', 'DEBITO');
    }

    public function test_it_updates_only_the_name_and_the_nature(): void
    {
        $con = $this->chart();

        (new ChartOfAccountsEditor(new ChartOfAccountsRepository($con)))->update('111005002', 'BANCO NUEVO', 'CREDITO');

        $this->assertSame(['111005002', 'BANCO NUEVO', 'CREDITO', 'S', 'S', 'AUXILIAR', 'N'], $this->stored($con, '111005002'));
        $this->assertSame(['111005001', 'BANCO UNO', 'DEBITO', 'S', 'S', 'Auxiliar', 'S'], $this->stored($con, '111005001'));
    }

    public function test_updating_a_missing_account_is_refused(): void
    {
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($this->chart()));

        $this->expectExceptionObject(new InvalidAccount('Información de cuenta contable no encontrada'));
        $editor->update('999', 'NOMBRE', 'DEBITO');
    }

    public function test_find_spells_the_type_as_the_screen_options(): void
    {
        $repository = new ChartOfAccountsRepository($this->chart());

        $this->assertSame(
            ['code' => '111005002', 'name' => 'BANCO VIEJO', 'nature' => 'DEBITO', 'type' => 'Auxiliar', 'status' => 'N', 'cost_center' => 'S', 'third_party' => 'S'],
            $repository->find('111005002'),
        );
        $this->assertSame('Mayor', $repository->find('111005')['type']);
        $this->assertNull($repository->find('0111005002'));
    }

    public function test_each_change_is_logged_in_the_audit_log(): void
    {
        $con = $this->chart();
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('5 1', '111005001', '', '01', '', '', 1, 0, '1', '2024', 5, 1, 0, 0, '')");
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($con));
        $context = new AuditContext(3, 34, 42, '10.0.0.1', '2026-12-12 10:30:00');

        $editor->create('2401', 'PROVEEDORES', 'CREDITO', $context);
        $editor->update('2401', 'PROVEEDORES NACIONALES', 'CREDITO', $context);
        $editor->update('2401', 'PROVEEDORES NACIONALES', 'CREDITO', $context);
        $editor->deactivate('111005001', $context);
        $this->assertFalse($editor->delete('111005001', $context));
        $this->assertTrue($editor->delete('111005002', $context));

        $logged = $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria ORDER BY id')->fetch_all();
        $this->assertSame([
            ['3', '34', '42', 'crear', '10.0.0.1', 'Catálogo de cuentas NICSP', '2026-12-12 10:30:00', '2401'],
            ['3', '34', '42', 'editar', '10.0.0.1', 'Catálogo de cuentas NICSP', '2026-12-12 10:30:00', '2401'],
            ['3', '34', '42', 'anular', '10.0.0.1', 'Catálogo de cuentas NICSP', '2026-12-12 10:30:00', '111005001'],
            ['3', '34', '42', 'eliminar', '10.0.0.1', 'Catálogo de cuentas NICSP', '2026-12-12 10:30:00', '111005002'],
        ], $logged);
        $details = array_map(fn (array $row): array => json_decode($row[0], true), $con->query('SELECT detalle FROM auditoria ORDER BY id')->fetch_all());
        $this->assertContains('Centro de costo|No', $details[0]['cabecera']);
        $this->assertContains('Descripción|PROVEEDORES → PROVEEDORES NACIONALES', $details[1]['cabecera']);
        $this->assertContains('Estado|Activo → Inactivo', $details[2]['cabecera']);
        $this->assertContains('Descripción|BANCO VIEJO', $details[3]['cabecera']);
    }

    public function test_the_change_is_undone_when_the_audit_log_cannot_be_written(): void
    {
        $con = $this->chart();
        $con->query('DROP TABLE auditoria');
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($con));

        try {
            $editor->create('2401', 'PROVEEDORES', 'CREDITO', new AuditContext(3, 34, 42, '10.0.0.1', '2026-12-12 10:30:00'));
            $this->fail('the audit log should fail');
        } catch (mysqli_sql_exception) {
        }

        $this->assertNull($this->stored($con, '2401'));
    }

    public function test_changing_a_missing_account_is_refused(): void
    {
        $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($this->chart()));

        foreach ([fn () => $editor->deactivate('999'), fn () => $editor->delete('999')] as $change) {
            try {
                $change();
                $this->fail('a missing account should be refused');
            } catch (InvalidAccount $e) {
                $this->assertSame('Información de cuenta contable no encontrada', $e->getMessage());
            }
        }
    }

    private function chart(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, naturaleza VARCHAR(10) NOT NULL, centrocosto VARCHAR(1) NOT NULL, tercero VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci');
        $con->query("INSERT INTO cuentasnicsp VALUES
            ('1', 'ACTIVO', 'DEBITO', 'N', 'N', 'Mayor', 'S'),
            ('11', 'EFECTIVO', 'DEBITO', 'N', 'N', 'Mayor', 'S'),
            ('1110', 'DEPOSITOS', 'DEBITO', 'N', 'N', 'Mayor', 'S'),
            ('111005', 'CUENTA CORRIENTE', 'DEBITO', 'N', 'N', 'MAYOR', 'S'),
            ('111005001', 'BANCO UNO', 'DEBITO', 'S', 'S', 'Auxiliar', 'S'),
            ('111005002', 'BANCO VIEJO', 'DEBITO', 'S', 'S', 'AUXILIAR', 'N'),
            ('24', 'CUENTAS POR PAGAR', 'CREDITO', 'N', 'N', 'Mayor', 'S')");
        $con->query('CREATE TABLE nivelesctasing (id_nivel INT NOT NULL, digitos INT NOT NULL, estado VARCHAR(1) NOT NULL, posiciones INT NOT NULL)');
        $con->query("INSERT INTO nivelesctasing VALUES (1, 1, 'S', 1), (2, 1, 'S', 2), (3, 2, 'S', 4), (4, 2, 'S', 6), (5, 3, 'S', 9)");
        $con->query("CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL,
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);

        return $con;
    }

    /**
     * @return list<string>|null
     */
    private function stored(mysqli $con, string $code): ?array
    {
        return $con->query("SELECT cuenta, nombre, naturaleza, centrocosto, tercero, tipo, estado FROM cuentasnicsp WHERE cuenta = '{$code}'")->fetch_row();
    }
}
