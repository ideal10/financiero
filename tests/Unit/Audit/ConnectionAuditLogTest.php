<?php

declare(strict_types=1);

namespace Tests\Unit\Audit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ConnectionAuditLogTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_writes_the_entry_with_its_detail_and_nothing_without_a_module(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE auditoria (modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)');
        $log = new ConnectionAuditLog($this->throwawayConnection());
        $entry = static fn (int $module): AuditEntry => new AuditEntry(new AuditContext($module, 494, 7, '10.0.0.1', '2026-12-27 10:00:00'), AuditAction::Create, 'Cuentas bancarias', '111005', new AuditDetail(['Tipo' => 'Ahorros']));

        $log->record($entry(0));
        $log->record($entry(4));

        $this->assertSame(
            [['4', '494', '7', 'crear', '10.0.0.1', 'Cuentas bancarias', '2026-12-27 10:00:00', '111005', '{"cabecera":["Tipo|Ahorros"],"detalle":{"columnas":[],"contenido":[]}}']],
            $con->query('SELECT * FROM auditoria')->fetch_all(),
        );

        ConnectionAuditLog::forModuleZero($this->throwawayConnection())->record($entry(0));
        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM auditoria WHERE modulo_id = 0')->fetch_row()[0], 'Administración is the module 0');
    }
}
