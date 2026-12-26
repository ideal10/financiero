<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCerrada;
use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacion;
use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacionRecord;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCriteria;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use App\Audit\AuditContext;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Closing a saved bank reconciliation, opening it again, and the periods a
 * closure locks.
 */
final class CierreConciliacionTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_it_closes_a_saved_reconciliation_without_difference(): void
    {
        $con = $this->database();

        $closure = $this->close($con, '2026-10-01', '2026-10-31');

        $this->assertSame(
            ['date_from' => '2026-10-01', 'date_to' => '2026-10-31', 'closed_by' => 'ana', 'closed_at' => '2026-12-12 10:00:00'],
            $closure->toArray(),
        );
        $this->assertSame(
            [[self::BANK, '2026-10-01', '2026-10-31', '300', '300', '1001', 'ana', '2026-12-12 10:00:00']],
            $con->query('SELECT cuenta, periodo1, periodo2, extractobanc, extractocalc, cedula, usuario, fecha FROM conciliacion_cierres')->fetch_all(),
        );
    }

    public function test_it_logs_the_closing_in_both_audit_tables(): void
    {
        $con = $this->database();

        $this->close($con, '2026-10-01', '2026-10-31');

        $this->assertSame(
            [['3', '44', '7', 'cerrar', '10.0.0.1', 'Conciliacion bancaria', '2026-12-12 10:00:00', '1']],
            $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria')->fetch_all(),
        );
        $this->assertSame(
            ['cabecera' => ['Cuenta|'.self::BANK, 'Periodo|01/10/2026 - 31/10/2026', 'Saldo extracto|300,00', 'Saldo extracto calculado|300,00', 'Saldo final en libros|300,00'], 'detalle' => ['columnas' => [], 'contenido' => []]],
            json_decode((string) $con->query('SELECT detalle FROM auditoria')->fetch_row()[0], true),
        );
        $this->assertSame(
            [['7', 'Cerrar', '1001', 'ana', '10.0.0.1', '1']],
            $con->query('SELECT cont_funciones_id, accion, cedula, usuario, ip, consecutivo FROM cont_auditoria')->fetch_all(),
        );
    }

    public function test_without_a_menu_module_only_the_accounting_audit_is_written(): void
    {
        $con = $this->database();

        $this->close($con, '2026-10-01', '2026-10-31', withContext: false);

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM cont_auditoria')->fetch_row()[0]);
    }

    public function test_a_reconciliation_with_a_difference_is_not_closed(): void
    {
        $con = $this->database();
        $con->query('UPDATE conciliacion_cab SET extractobanc = 250');

        try {
            $this->close($con, '2026-10-01', '2026-10-31');
            $this->fail('A reconciliation with a difference was closed.');
        } catch (ConciliacionCerrada $e) {
            $this->assertSame('La conciliación guardada tiene una diferencia de -50,00. Guarde la conciliación sin diferencia antes de cerrarla.', $e->getMessage());
        }
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM conciliacion_cierres')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM cont_auditoria')->fetch_row()[0]);
    }

    public function test_a_period_is_closed_only_once(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');

        $this->expectException(ConciliacionCerrada::class);
        $this->expectExceptionMessage('La conciliación de la cuenta '.self::BANK.' del 01/10/2026 al 31/10/2026 está cerrada; no se puede modificar.');

        $this->close($con, '2026-10-01', '2026-10-31');
    }

    public function test_a_closure_locks_every_period_that_shares_a_day_with_it(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');
        $closing = new CierreConciliacion($con);

        $this->assertSame('2026-10-01', $closing->closureCovering(self::BANK, '2026-10-31', '2026-11-30')?->dateFrom);
        $this->assertSame('2026-10-31', $closing->closureCovering(self::BANK, '2026-09-01', '2026-10-01')?->dateTo);
        $this->assertNull($closing->closureCovering(self::BANK, '2026-11-01', '2026-11-30'));
        $this->assertNull($closing->closureCovering('111005002', '2026-10-01', '2026-10-31'));

        $closing->assertOpen(self::BANK, '2026-11-01', '2026-11-30');
        $this->expectException(ConciliacionCerrada::class);
        $closing->assertOpen(self::BANK, '2026-10-15', '2026-10-20');
    }

    public function test_reopening_removes_the_closure_and_logs_who_had_closed_it_and_why(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');

        $this->reopen($con, '2026-10-01', '2026-10-31', '  Faltó una nota débito  ');

        $this->assertNull((new CierreConciliacion($con))->closureCovering(self::BANK, '2026-10-01', '2026-10-31'));
        $this->assertSame(
            [['3', '44', '7', 'reabrir', '10.0.0.1', 'Conciliacion bancaria', '2026-12-13 08:00:00', '1']],
            $con->query("SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria WHERE accion = 'reabrir'")->fetch_all(),
        );
        $this->assertSame(
            ['Cuenta|'.self::BANK, 'Periodo|01/10/2026 - 31/10/2026', 'Cerrada por|ana', 'Cerrada el|2026-12-12 10:00:00', 'Motivo|Faltó una nota débito'],
            json_decode((string) $con->query("SELECT detalle FROM auditoria WHERE accion = 'reabrir'")->fetch_row()[0], true)['cabecera'],
        );
        $this->assertSame(
            [['7', 'Faltó una nota débito', 'Reabrir', '1002', 'luis', '1']],
            $con->query("SELECT cont_funciones_id, nombre, accion, cedula, usuario, consecutivo FROM cont_auditoria WHERE accion = 'Reabrir'")->fetch_all(),
        );
    }

    public function test_closing_marks_the_bank_lines_of_the_reconciled_vouchers_and_reopening_clears_them(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('5 1', '410101', '900', '01', '', '', 0, 300, 'S', '2026', 5, 1, 0, 0, ''), ('5 2', '".self::BANK."', '900', '01', '', '', 0, 0, 'S', '2026', 5, 2, 0, 0, '')");

        $this->close($con, '2026-10-01', '2026-10-31');

        $this->assertSame(
            [['5 1', self::BANK, '1'], ['5 1', '410101', null], ['5 2', self::BANK, null]],
            $con->query('SELECT id_comp, cuenta, conciliacion_cierre FROM comprobante_det ORDER BY id_det')->fetch_all(),
        );

        $this->assertSame(
            ['date_from' => '2026-10-01', 'date_to' => '2026-10-31', 'closed_by' => 'ana', 'closed_at' => '2026-12-12 10:00:00'],
            (new CierreConciliacion($con))->closureOfVoucher(new ComprobanteKey(5, 1))?->toArray(),
        );
        $this->assertNull((new CierreConciliacion($con))->closureOfVoucher(new ComprobanteKey(5, 2)));

        $this->reopen($con, '2026-10-01', '2026-10-31', 'Ajuste');

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_det WHERE conciliacion_cierre IS NOT NULL')->fetch_row()[0]);
        $this->assertNull((new CierreConciliacion($con))->closureOfVoucher(new ComprobanteKey(5, 1)));
    }

    public function test_a_reconciliation_that_is_not_closed_marks_nothing(): void
    {
        $con = $this->database();
        $con->query('UPDATE conciliacion_cab SET extractobanc = 250');

        try {
            $this->close($con, '2026-10-01', '2026-10-31');
        } catch (ConciliacionCerrada) {
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_det WHERE conciliacion_cierre IS NOT NULL')->fetch_row()[0]);
    }

    public function test_a_reopened_period_can_be_closed_again(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');
        $this->reopen($con, '2026-10-01', '2026-10-31', 'Ajuste');

        $this->close($con, '2026-10-01', '2026-10-31');

        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM conciliacion_cierres')->fetch_row()[0]);
    }

    public function test_reopening_needs_a_reason(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');

        try {
            $this->reopen($con, '2026-10-01', '2026-10-31', '   ');
            $this->fail('A closure was reopened without a reason.');
        } catch (ConciliacionCerrada $e) {
            $this->assertSame('Escriba el motivo para reabrir la conciliación.', $e->getMessage());
        }
        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM conciliacion_cierres')->fetch_row()[0]);
    }

    public function test_only_a_closure_of_exactly_those_dates_is_reopened(): void
    {
        $con = $this->database();
        $this->close($con, '2026-10-01', '2026-10-31');

        try {
            $this->reopen($con, '2026-10-01', '2026-10-30', 'Ajuste');
            $this->fail('A closure of other dates was reopened.');
        } catch (ConciliacionCerrada $e) {
            $this->assertSame('La conciliación no está cerrada.', $e->getMessage());
        }
        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM conciliacion_cierres')->fetch_row()[0]);
        $this->assertSame('0', $con->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'reabrir'")->fetch_row()[0]);
    }

    private function reopen(mysqli $con, string $from, string $to, string $reason): void
    {
        (new CierreConciliacion($con))->reopen(
            self::BANK,
            $from,
            $to,
            $reason,
            '2026-12-13 08:00:00',
            new AuditContext(3, 44, 7, '10.0.0.1', '2026-12-13 08:00:00'),
            'Conciliacion bancaria',
            '1002',
            'luis',
            '10.0.0.1',
        );
    }

    private function close(mysqli $con, string $from, string $to, bool $withContext = true): CierreConciliacionRecord
    {
        return (new CierreConciliacion($con))->close(
            new ConciliacionCriteria(self::BANK, $from, $to),
            '2026-12-12 10:00:00',
            $withContext ? new AuditContext(3, 44, 7, '10.0.0.1', '2026-12-12 10:00:00') : null,
            'Conciliacion bancaria',
            '1001',
            'ana',
            '10.0.0.1',
        );
    }

    /**
     * The bank account with one 300 receipt in October, reconciled, and the
     * October reconciliation saved with a 300 statement: no difference.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE conciliacion (id_comp VARCHAR(20) NOT NULL, cuenta VARCHAR(10) NOT NULL, id_det DOUBLE NOT NULL, valordeb DOUBLE NOT NULL, valorcred DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, PRIMARY KEY (id_comp, cuenta, id_det))');
        $con->query('CREATE TABLE conciliacion_cab (cuenta VARCHAR(10) NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, id_conc DOUBLE NOT NULL AUTO_INCREMENT, PRIMARY KEY (id_conc))');
        $con->query('CREATE TABLE conciliacion_cierres (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(20) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, cedula VARCHAR(20) NOT NULL, usuario VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, UNIQUE KEY (cuenta, periodo1, periodo2))');
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, codigo VARCHAR(4) NOT NULL, id_cat INT NULL)');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query('CREATE TABLE cont_auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cont_funciones_id INT NOT NULL, nombre VARCHAR(255) NOT NULL, accion TEXT NOT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) NOT NULL)');
        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)");
        $con->query("INSERT INTO tipo_comprobante (nombre, codigo, id_cat) VALUES ('INGRESOS', '5', 3)");

        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 5, '2026-10-05', 'CONCEPTO', 0, 0, 0, 0, '1')");
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('5 1', '".self::BANK."', '900', '01', '', '', 300, 0, 'S', '2026', 5, 1, 0, 0, '')");
        $con->query("INSERT INTO conciliacion VALUES ('5 1', '".self::BANK."', 1, 300, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-31')");
        $con->query("INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES ('".self::BANK."', 300, 300, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-31')");

        return $con;
    }
}
