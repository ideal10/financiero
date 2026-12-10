<?php

declare(strict_types=1);

namespace Tests\Unit\Audit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AuditLogTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_writes_an_entry_of_the_audit_report(): void
    {
        $con = $this->throwawayDatabase();
        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)");
        $context = new AuditContext(4, 120, 7, '10.0.0.1', '2026-12-10 09:30:00');

        $log = new AuditLog($con);
        $log->record(new AuditEntry($context, AuditAction::Edit, 'Cambio banco egreso', '858', new AuditDetail(['Egreso' => '858'])));
        $log->record(new AuditEntry($context, AuditAction::Create, "O'Brien", "1' OR '1'='1"));

        $this->assertSame([
            ['4', '120', '7', 'editar', '10.0.0.1', 'Cambio banco egreso', '2026-12-10 09:30:00', '858', '{"cabecera":["Egreso|858"],"detalle":{"columnas":[],"contenido":[]}}'],
            ['4', '120', '7', 'crear', '10.0.0.1', "O'Brien", '2026-12-10 09:30:00', "1' OR '1'='1", ''],
        ], $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle FROM auditoria ORDER BY id')->fetch_all(MYSQLI_NUM));
    }
}
