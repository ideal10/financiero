<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionEntry;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionRecorder;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Saving reproduces ConciliacionModel::insertCab() and insertDet().
 */
final class ConciliacionRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_it_replaces_the_header_of_the_whole_months_of_the_dates(): void
    {
        $con = $this->database();

        $id = $this->record($con, []);

        $this->assertSame(
            [[(string) $id, self::BANK, '1000', '990', '10', '2026-12-11', '2026', '2026-10-01', '2026-11-30']],
            $con->query('SELECT id_conc, cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2 FROM conciliacion_cab')->fetch_all(),
        );
    }

    public function test_it_rewrites_the_vouchers_the_screen_lets_change(): void
    {
        $con = $this->database();

        $this->record($con, [
            $this->entry('5 1', 100.0)->with(true, false, true, '', ''),
            $this->entry('5 2', 200.0)->with(false, true, true, '2026-10-01', '2026-10-31'),
            $this->entry('5 3', 300.0)->with(true, false, false, '', '2027-01-31'),
            $this->entry('5 4', 400.0)->with(true, true, true, '2026-10-01', '2026-10-15'),
        ]);

        $this->assertSame(
            [
                ['5 1', '11', '100', '0', '2026-12-11', '2026', '2026-10-01', '2026-11-30'],
                ['5 3', '0', '0', '0', '2026-01-01', '2027', '2027-01-01', '2027-01-31'],
                ['5 4', '11', '400', '0', '2026-12-11', '2026', '2026-10-01', '2026-10-15'],
            ],
            $con->query('SELECT id_comp, id_det, valordeb, valorcred, fecha, vigencia, periodo1, periodo2 FROM conciliacion ORDER BY id_comp')->fetch_all(),
        );
    }

    public function test_it_logs_the_save_in_both_audit_tables(): void
    {
        $con = $this->database();

        $id = $this->record($con, []);

        $this->assertSame([['3', '44', '7', 'crear', '10.0.0.1', 'Informe conciliacion', '2026-12-11 10:00:00', (string) $id, '']], $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle FROM auditoria')->fetch_all());
        $this->assertSame([['7', '', 'Crear', '1001', 'ana', '10.0.0.1', (string) $id]], $con->query('SELECT cont_funciones_id, nombre, accion, cedula, usuario, ip, consecutivo FROM cont_auditoria')->fetch_all());
    }

    public function test_without_a_menu_module_only_the_accounting_audit_is_written(): void
    {
        $con = $this->database();

        $this->record($con, [], withContext: false);

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM cont_auditoria')->fetch_row()[0]);
    }

    /**
     * @param  list<ConciliacionEntry>  $entries
     */
    private function record(mysqli $con, array $entries, bool $withContext = true): int
    {
        return (new ConciliacionRecorder($this->throwawayConnection(), new AuditLog($con)))->record(
            new ConciliacionCriteria(self::BANK, '2026-10-05', '2026-11-20'),
            1000.0,
            990.0,
            10.0,
            $entries,
            '2026-12-11',
            $withContext ? new AuditContext(3, 44, 7, '10.0.0.1', '2026-12-11 10:00:00') : null,
            'Informe conciliacion',
            '1001',
            'ana',
            '10.0.0.1',
        );
    }

    private function entry(string $key, float $debit): ConciliacionEntry
    {
        return new ConciliacionEntry($key, '1', '5', substr($key, 2), 'INGRESOS', '2026-10-05', '', '11', self::BANK, '900', '', '01', '', $debit, 0.0);
    }

    /**
     * The October-November header already saved, and the reconciliation of
     * vouchers 5 2 (in the period), 5 3 (in January) and 5 4 (in the period).
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE conciliacion (id_comp VARCHAR(20) NOT NULL, cuenta VARCHAR(10) NOT NULL, id_det DOUBLE NOT NULL, valordeb DOUBLE NOT NULL, valorcred DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, PRIMARY KEY (id_comp, cuenta, id_det))');
        $con->query('CREATE TABLE conciliacion_cab (cuenta VARCHAR(10) NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, id_conc DOUBLE NOT NULL AUTO_INCREMENT, PRIMARY KEY (id_conc))');
        $con->query('CREATE TABLE cont_auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cont_funciones_id INT NOT NULL, nombre VARCHAR(255) NOT NULL, accion TEXT NOT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) NOT NULL)');
        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)");

        $con->query("INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES ('".self::BANK."', 1, 1, 0, '2026-11-01', '2026', '2026-10-01', '2026-11-30')");
        $con->query("INSERT INTO conciliacion VALUES
            ('5 2', '".self::BANK."', 11, 200, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-31'),
            ('5 3', '".self::BANK."', 0, 0, 0, '2026-01-01', '2027', '2027-01-01', '2027-01-31'),
            ('5 4', '".self::BANK."', 11, 400, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-15')");

        return $con;
    }
}
