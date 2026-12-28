<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\MedioPago;

use App\Audit\AuditContext;
use Modules\Tesoreria\MedioPago\MedioPagoRecorder;
use Modules\Tesoreria\MedioPago\MedioPagoRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de los medios de pago, con las columnas de producción que se leen:
 * - Tesorería: 1 FONPET (tercero 899, en un recaudo), 2 ADRES (901, en un egreso)
 *   y 5 VIEJO (899, inactivo);
 * - Nómina: 1 FECEDA, en un descuento; la variable de descuento 2 ya existe;
 * - cuentas 1904 y 2424 (auxiliares), 1110 (auxiliar, de una cuenta bancaria),
 *   19 (mayor); terceros 899, 901 y 902 (activos) y 903 (inactivo).
 */
trait MediosTables
{
    use ThrowawayDatabase;

    private function mediosDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $columns = 'nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL';
        foreach ([
            "CREATE TABLE tesomediodepago (id INT NOT NULL PRIMARY KEY, {$columns}) ENGINE=InnoDB",
            "CREATE TABLE tesomediodepagossf (id INT NOT NULL, {$columns}) ENGINE=InnoDB",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY)',
            'CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, persona VARCHAR(1) NOT NULL, nombre1 VARCHAR(100) NOT NULL, nombre2 VARCHAR(100) NOT NULL, apellido1 VARCHAR(100) NOT NULL, apellido2 VARCHAR(100) NOT NULL, razonsocial VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) NOT NULL)',
            'CREATE TABLE humretenempleados (id_retencion VARCHAR(4) NOT NULL, modo_pago VARCHAR(3) NOT NULL, fecha DATE NOT NULL, deuda DOUBLE NOT NULL)',
            'CREATE TABLE tesoegresos (pago VARCHAR(30) NOT NULL, tipo_propa VARCHAR(4) NOT NULL, tipo_mov VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, valorpago DOUBLE NOT NULL)',
            'CREATE TABLE tesopagotercerosvigant (mediopago VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia (ncuentaban VARCHAR(50) NOT NULL, tipo_mov VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, valortotal DOUBLE NOT NULL)',
            'CREATE TABLE tesorecaudotransferenciasgr (id_recaudo INT NOT NULL PRIMARY KEY, tipo_mov VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)',
            'CREATE TABLE tesorecaudotransferenciasgr_det (id_recaudo INT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)',
            "INSERT INTO tesomediodepago VALUES (1, 'FONPET', '1904', '899', 'S', 'O'), (2, 'ADRES', '1904', '901', 'S', 'O'), (5, 'VIEJO', '1904', '899', 'N', 'O')",
            "INSERT INTO tesomediodepagossf VALUES (1, 'FECEDA', '2424', '', 'S', 'N')",
            "INSERT INTO cuentasnicsp VALUES ('1904', 'ENCARGOS', 'Auxiliar', 'S'), ('2424', 'LIBRANZAS', 'Auxiliar', 'S'), ('1110', 'BANCO', 'Auxiliar', 'S'), ('19', 'OTROS', 'Mayor', 'S')",
            "INSERT INTO tesobancosctas VALUES ('1110')",
            "INSERT INTO terceros VALUES ('899', '1', '', '', '', '', 'MINHACIENDA', 'S'), ('901', '1', '', '', '', '', 'SALUD', 'S'), ('902', '1', '', '', '', '', 'EMSA', 'S'), ('903', '1', '', '', '', '', 'CERRADA', 'N')",
            "INSERT INTO humvariablesretenciones VALUES ('01'), ('2')",
            "INSERT INTO humretenempleados VALUES ('1', 'SSF', '2026-05-26', 100), ('1', 'CSF', '2026-05-27', 900)",
            "INSERT INTO tesoegresos VALUES ('', '2', '201', 'S', '2026-03-01', 50), ('', '2', '201', 'N', '2026-04-01', 70), ('', '2', '401', 'R', '2026-04-01', 70), ('CSF', '2', '201', 'S', '2026-04-01', 70)",
            "INSERT INTO tesorecaudotransferencia VALUES ('899', '101', 'S', '2026-02-01', 30), ('899', '101', 'N', '2026-02-02', 40)",
            "INSERT INTO tesorecaudotransferenciasgr VALUES (1, '101', 'S', '2026-06-01'), (2, '101', 'N', '2026-07-01')",
            "INSERT INTO tesorecaudotransferenciasgr_det VALUES (1, '2', 4), (1, '2', 6), (2, '2', 9)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function medioRepository(): MedioPagoRepository
    {
        return new MedioPagoRepository($this->throwawayConnection());
    }

    private function medioRecorder(): MedioPagoRecorder
    {
        return new MedioPagoRecorder($this->throwawayConnection(), $this->medioRepository());
    }

    private function medioAudit(): AuditContext
    {
        return new AuditContext(4, 493, 7, '10.0.0.1', '2026-12-27 10:00:00');
    }
}
