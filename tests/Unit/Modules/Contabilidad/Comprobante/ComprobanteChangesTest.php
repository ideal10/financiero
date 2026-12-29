<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteChanges;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use App\Audit\AuditContext;
use mysqli;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Saving and annulling check the stored voucher and the user's lock date.
 */
final class ComprobanteChangesTest extends TestCase
{
    use VoucherDatabase;

    public function test_a_valid_update_is_saved(): void
    {
        $con = $this->database();

        $this->assertNull((new ComprobanteChanges($con, $this->throwawayConnection()))->update('100', '16', '9', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(['2024-05-05', 'NUEVO'], $con->query('SELECT fecha, concepto FROM comprobante_cab WHERE tipo_comp = 16 AND numerotipo = 9')->fetch_row());
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]);
    }

    public function test_a_valid_voucher_is_created_with_the_next_number(): void
    {
        $con = $this->database();

        $header = (new ComprobanteChanges($con, $this->throwawayConnection()))->create('100', '16', '2024-05-05', 'NUEVO', $this->balanced());

        $this->assertInstanceOf(CabeceraComprobante::class, $header);
        $this->assertSame('11', $header->number);
        $this->assertSame(['2024-05-05', 'NUEVO', '1'], $con->query('SELECT fecha, concepto, estado FROM comprobante_cab WHERE tipo_comp = 16 AND numerotipo = 11')->fetch_row());
        $this->assertSame(
            [['16', '11', '1', '10', '0', '1', '2024'], ['16', '11', '2', '0', '10', '1', '2024']],
            $con->query('SELECT tipo_comp, numerotipo, cuenta, valdebito, valcredito, estado, vigencia FROM comprobante_det ORDER BY id_det')->fetch_all(),
        );
    }

    public function test_a_creation_the_rules_or_the_closed_period_refuse_writes_nothing(): void
    {
        $con = $this->database();
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());

        $this->assertSame(ComprobanteChangeRules::TYPE_NOT_CREATABLE, $changes->create('100', '6', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::TYPE_NOT_FOUND, $changes->create('100', '99', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::UNBALANCED, $changes->create('100', '16', '2024-05-05', 'NUEVO', [new ComprobanteLine('1', '1', '01', 'X', '5', '0')]));
        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->create('100', '16', '2022-12-31', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->create('200', '16', '2024-05-05', 'NUEVO', $this->balanced()));

        $this->assertSame('4', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]);
    }

    public function test_a_creation_is_logged_and_undone_when_its_audit_fails(): void
    {
        $con = $this->database();
        $context = new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00');

        (new ComprobanteChanges($con, $this->throwawayConnection()))->create('100', '16', '2024-05-05', 'NUEVO', $this->balanced(), $context);
        $this->assertSame([['crear', '16-11']], $con->query('SELECT accion, consecutivo FROM auditoria')->fetch_all());
        $this->assertStringContainsString('NOTA', (string) $con->query('SELECT detalle FROM auditoria')->fetch_row()[0]);

        $con->query('DROP TABLE auditoria');
        try {
            (new ComprobanteChanges($con, $this->throwawayConnection()))->create('100', '16', '2024-05-06', 'OTRO', $this->balanced(), $context);
            $this->fail('The creation should have failed.');
        } catch (Throwable) {
        }
        $this->assertSame('0', $con->query("SELECT COUNT(*) FROM comprobante_cab WHERE concepto = 'OTRO'")->fetch_row()[0]);
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]);
    }

    public function test_an_update_the_rules_refuse_writes_nothing(): void
    {
        $con = $this->database();
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());

        $this->assertSame(ComprobanteChangeRules::NOT_EDITABLE, $changes->update('100', '6', '5', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::UNBALANCED, $changes->update('100', '16', '9', '2024-05-05', 'NUEVO', [new ComprobanteLine('1', '1', '01', 'X', '5', '0')]));
        $this->assertSame(ComprobanteChangeRules::ANNULLED_OR_REVERSED, $changes->update('100', '16', '10', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::NOT_FOUND, $changes->update('100', '16', '', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->update('100', '16', '9', '2022-12-31', 'NUEVO', $this->balanced()));

        $this->assertSame([['5', 'PAGO'], ['9', 'PAGO'], ['10', 'PAGO']], $con->query('SELECT numerotipo, concepto FROM comprobante_cab WHERE tipo_comp <> 2016 ORDER BY numerotipo')->fetch_all());
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]);
    }

    public function test_annul_checks_the_stored_voucher(): void
    {
        $con = $this->database();
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());

        $this->assertSame(ComprobanteChangeRules::NOT_EDITABLE, $changes->annul('100', '6', '5'));
        $this->assertNull($changes->annul('100', '16', '9'));
        $this->assertSame(ComprobanteChangeRules::ALREADY_ANNULLED, $changes->annul('100', '16', '9'));
        $this->assertSame([['6', '1'], ['16', '0']], $con->query('SELECT tipo_comp, estado FROM comprobante_cab WHERE numerotipo IN (5, 9) ORDER BY tipo_comp')->fetch_all());
    }

    public function test_a_voucher_of_a_closed_period_can_neither_leave_it_nor_be_annulled(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 20, '2022-06-30');
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());

        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->update('100', '16', '20', '2024-05-05', 'NUEVO', $this->balanced()));
        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->annul('100', '16', '20'));
        $this->assertSame(['2022-06-30', '1'], $con->query('SELECT fecha, estado FROM comprobante_cab WHERE numerotipo = 20')->fetch_row());
    }

    public function test_changes_are_logged_with_the_audit_context(): void
    {
        $con = $this->database();
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());
        $context = new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00');

        $this->assertNull($changes->update('100', '16', '9', '2024-05-05', 'NUEVO', $this->balanced(), $context));
        $this->assertNull($changes->annul('100', '16', '9', $context));
        $this->assertSame(ComprobanteChangeRules::NO_LINES, $changes->update('100', '16', '10', '2024-05-05', 'NUEVO', [], $context));

        $this->assertSame(
            [['1', '6', '42', 'editar', '10.0.0.1', 'Comprobante contable', '2026-12-11 10:30:00', '16-9'], ['1', '6', '42', 'anular', '10.0.0.1', 'Comprobante contable', '2026-12-11 10:30:00', '16-9']],
            $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria ORDER BY id')->fetch_all(),
        );
        $this->assertStringContainsString('PAGO → NUEVO', (string) $con->query('SELECT detalle FROM auditoria ORDER BY id LIMIT 1')->fetch_row()[0]);
    }

    public function test_a_voucher_is_deleted_with_its_lines_and_logged(): void
    {
        $con = $this->database();
        $this->seedLine($con, 6, 5, '1', '1', '01', '5', '0');
        $this->seedLine($con, 16, 9, '1', '1', '01', '7', '0');
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());
        $context = new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00');

        $this->assertNull($changes->delete('100', '6', '5', $context));

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = 6')->fetch_row()[0]);
        $this->assertSame([['7']], $con->query('SELECT valdebito FROM comprobante_det')->fetch_all());
        $this->assertSame([['eliminar', '6-5']], $con->query('SELECT accion, consecutivo FROM auditoria')->fetch_all());
        $this->assertStringContainsString('$5.00', (string) $con->query('SELECT detalle FROM auditoria')->fetch_row()[0]);
        $this->assertSame(ComprobanteStore::NOT_FOUND, $changes->delete('100', '6', '5', $context));
        $this->assertSame(ComprobanteStore::NOT_FOUND, $changes->delete('100', '16', '', $context));
    }

    public function test_a_voucher_of_a_closed_period_is_not_deleted_nor_one_whose_audit_fails(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 20, '2022-06-30');
        $changes = new ComprobanteChanges($con, $this->throwawayConnection());

        $this->assertSame(ComprobanteChanges::CLOSED_PERIOD, $changes->delete('100', '16', '20'));

        $con->query('DROP TABLE auditoria');
        try {
            $changes->delete('100', '16', '9', new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00'));
            $this->fail('The deletion should have failed.');
        } catch (Throwable) {
        }
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM comprobante_cab WHERE numerotipo IN (9, 20)')->fetch_row()[0]);
    }

    public function test_a_change_whose_audit_fails_is_undone(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE auditoria');

        try {
            (new ComprobanteChanges($con, $this->throwawayConnection()))->annul('100', '16', '9', new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00'));
            $this->fail('The annulment should have failed.');
        } catch (Throwable) {
        }

        $this->assertSame('1', $con->query('SELECT estado FROM comprobante_cab WHERE tipo_comp = 16 AND numerotipo = 9')->fetch_row()[0]);
    }

    /**
     * Type 16 is edited here, type 6 is generated by another module; 16-10
     * has a reversal; user 100 may change documents dated from 2023.
     */
    private function database(): mysqli
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('NOTA', 'S', '16', 'N', '5', 1), ('EGRESO', 'S', '6', 'S', '1', 1)");
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '100', '2023-01-01')");
        $con->query("CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL,
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)");
        $this->seedVoucher($con, 16, 9);
        $this->seedVoucher($con, 16, 10);
        $this->seedVoucher($con, 2016, 10);
        $this->seedVoucher($con, 6, 5);

        return $con;
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function balanced(): array
    {
        return [new ComprobanteLine('1', '1', '01', 'X', '10', '0'), new ComprobanteLine('2', '1', '01', 'X', '0', '10')];
    }
}
