<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Novedad;

use Modules\GestionHumana\Novedad\NovedadNomina;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class NovedadNominaTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_la_auditoria_dice_que_se_guardo_y_que_cambio(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE humretenempleados (id INT PRIMARY KEY, empleado VARCHAR(20), id_retencion VARCHAR(4), modo_pago VARCHAR(3), descripcion VARCHAR(100), deuda DOUBLE, ncuotas INT, fecha DATE, estado VARCHAR(1))');
        $con->query("INSERT INTO humretenempleados VALUES (5, '10', '02', 'CSF', 'LIBRANZA', 1000, 2, '2026-01-05', 'S')");
        $con->query('CREATE TABLE humretenempleados_det (id INT AUTO_INCREMENT PRIMARY KEY, cab_id INT, cuota INT, mes VARCHAR(7), tipo_pago VARCHAR(4), valor DOUBLE, estado VARCHAR(1))');
        $con->query("INSERT INTO humretenempleados_det (cab_id, cuota, mes, tipo_pago, valor, estado) VALUES (5, 1, '2026-01', '01', 500, 'S'), (5, 2, '2026-02', '01', 500, 'S'), (6, 1, '2026-02', '01', 9, 'S')");
        $db = $this->throwawayConnection();

        $nuevo = json_decode(NovedadNomina::Descuento->auditar($db, 5)->toJson(), true);
        $this->assertSame(['Empleado|10', 'Variable|02', 'Modo de pago|CSF', 'Descripción|LIBRANZA', 'Valor|1,000.00', 'Cuotas|2', 'Fecha|2026-01-05', 'Estado|S'], $nuevo['cabecera']);
        $this->assertSame(['1|2026-01|01|500.00|S', '2|2026-02|01|500.00|S'], $nuevo['detalle']['contenido']);

        $antes = NovedadNomina::Descuento->foto($db, 5);
        $con->query("UPDATE humretenempleados SET estado = 'N' WHERE id = 5");
        $con->query('UPDATE humretenempleados_det SET valor = 400 WHERE cab_id = 5 AND cuota = 2');
        $cambio = json_decode(NovedadNomina::Descuento->auditar($db, 5, $antes)->toJson(), true);
        $this->assertSame(['Empleado|10', 'Estado|S → N'], $cambio['cabecera']);
        $this->assertSame(['Eliminada|2|2026-02|01|500.00|S', 'Agregada|2|2026-02|01|400.00|S'], $cambio['detalle']['contenido']);
    }
}
