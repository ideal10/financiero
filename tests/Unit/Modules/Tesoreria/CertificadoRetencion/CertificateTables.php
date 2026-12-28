<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CertificadoRetencion;

use App\Audit\AuditContext;
use App\Identity\Legacy\LegacyUserDirectory;
use App\Query;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionRecorder;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionRepository;
use Modules\Tesoreria\CertificadoRetencion\ConsultaRetenciones;
use Modules\Tesoreria\CertificadoRetencion\RetencionesReader;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con lo que leen los certificados, latin1, ya con su
 * migración. Al tercero 900 le retuvieron en 2026:
 *
 * - obligación 10 (10/03, egreso 50 del 05/04): servicios 40 sobre 1.000, IVA 28,5
 *   sobre 190, deporte 5 sobre 400 (solo una parte de la obligación);
 * - obligación 11 (15/05, sin pagar): servicios 20, sin base guardada; IVA en cero;
 * - obligaciones 12 anulada y 13 reversada, que no cuentan;
 * - egreso no presupuestal 7 (01/06): servicios 8 sobre 200; el 8, anulado.
 */
trait CertificateTables
{
    use ThrowawayDatabase;

    private function certificateDatabase(string $accountedOn = '1'): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            'CREATE TABLE tesoparametros (conta_pago VARCHAR(1) NOT NULL) CHARSET=latin1',
            "CREATE TABLE tesoretenciones (id DOUBLE NOT NULL PRIMARY KEY, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(150) NOT NULL, iva VARCHAR(1) NOT NULL, destino VARCHAR(1) NOT NULL) CHARSET=latin1",
            'CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorpagar DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, base DOUBLE NOT NULL, iva DOUBLE NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id_orden, tipo_mov)) CHARSET=latin1',
            'CREATE TABLE tesoordenpago_retenciones (id_retencion VARCHAR(4) NOT NULL, id_orden INT NOT NULL, valor DOUBLE NOT NULL, base DOUBLE NULL, PRIMARY KEY (id_retencion, id_orden)) CHARSET=latin1',
            'CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(40) NOT NULL, concepto VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id_egreso, tipo_mov)) CHARSET=latin1',
            'CREATE TABLE tesoegresos_det (id_egreso INT NOT NULL, id_orden_det INT NOT NULL, id_orden INT NOT NULL, valor_bruto DECIMAL(20,2) NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesopagotercerosvigant (id_pago FLOAT NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, fecha DATE NOT NULL, valor DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesopagotercerosvigant_retenciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_retencion VARCHAR(10) NOT NULL, id_egreso INT NOT NULL, valor DOUBLE NOT NULL) CHARSET=latin1',
            "CREATE TABLE terceros (id_tercero INT NOT NULL PRIMARY KEY, cedulanit VARCHAR(30) NOT NULL, tipodoc VARCHAR(5) NOT NULL DEFAULT '31', codver VARCHAR(2) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 1, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', direccion VARCHAR(100) NOT NULL DEFAULT '', telefono VARCHAR(20) NOT NULL DEFAULT '', celular VARCHAR(20) NOT NULL DEFAULT '', email VARCHAR(100) NOT NULL DEFAULT '', web VARCHAR(100) NOT NULL DEFAULT '', depto VARCHAR(5) NOT NULL DEFAULT '', mnpio VARCHAR(5) NOT NULL DEFAULT '', regimen VARCHAR(5) NOT NULL DEFAULT '', contribuyente VARCHAR(1) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S') CHARSET=latin1",
            'CREATE TABLE configbasica (nit VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, depto VARCHAR(5) NOT NULL, mnpio VARCHAR(5) NOT NULL) CHARSET=latin1',
            'CREATE TABLE danemnpio (danedpto VARCHAR(7) NOT NULL, danemnpio VARCHAR(7) NOT NULL, nom_mnpio VARCHAR(100) NOT NULL) CHARSET=latin1',
            "CREATE TABLE usuarios (id_usu INT NOT NULL PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL, id_rol INT NOT NULL, est_usu VARCHAR(1) NOT NULL, foto_usu VARCHAR(100) NOT NULL DEFAULT '', correo VARCHAR(100) NOT NULL DEFAULT '') CHARSET=latin1",
            'CREATE TABLE roles (id_rol INT NOT NULL PRIMARY KEY, nom_rol VARCHAR(50) NOT NULL) CHARSET=latin1',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(100) DEFAULT NULL, detalle LONGTEXT NOT NULL) CHARSET=utf8mb4",
            "INSERT INTO tesoparametros VALUES ('{$accountedOn}')",
            "INSERT INTO tesoretenciones VALUES (22, '08', 'SERVICIOS 4%', '0', 'N'), (28, '14', 'RETENCION IVA', '1', 'N'), (17, '05', 'ESTAMPILLA PRO-DEPORTE', '0', 'M'), (36, '22', 'ANTICIPO', '', '')",
            "INSERT INTO tesoordenpago VALUES
                (10, '2026-03-10', '900', 'SERVICIO DE ASEO', 1190, 'P', 1000, 190, '201'), (11, '2026-05-15', '900', 'PAPELERÍA', 595, 'S', 500, 95, '201'),
                (12, '2026-05-16', '900', 'ANULADA', 100, 'N', 100, 0, '201'), (13, '2026-05-17', '900', 'REVERSADA', 100, 'R', 100, 0, '201'), (13, '2026-05-18', '900', 'REVERSION', 100, 'R', 100, 0, '401'),
                (14, '2026-05-19', '901', 'DE OTRO', 100, 'P', 100, 0, '201')",
            "INSERT INTO tesoordenpago_retenciones VALUES ('22', 10, 40, 1000), ('28', 10, 28.5, 190), ('17', 10, 5, 400), ('22', 11, 20, NULL), ('28', 11, 0, NULL), ('22', 12, 4, 100), ('22', 13, 4, 100), ('22', 14, 4, 100)",
            "INSERT INTO tesoegresos VALUES (50, 10, '2026-04-05', '900', 'PAGO ASEO', 'S', '201'), (49, 10, '2026-04-01', '900', 'ANULADO', 'N', '201')",
            "INSERT INTO tesopagotercerosvigant VALUES (7, '900', '2026-06-01', 200, 'DEVOLUCION', 'S'), (8, '900', '2026-06-01', 200, 'ANULADO', 'N')",
            "INSERT INTO tesopagotercerosvigant_retenciones (id_retencion, id_egreso, valor) VALUES ('22', 7, 8), ('22', 8, 8)",
            "INSERT INTO terceros (id_tercero, cedulanit, codver, razonsocial) VALUES (1, '900', '3', 'ASEO PEÑA S.A.S.'), (2, '901', '', 'OTRO')",
            "INSERT INTO configbasica VALUES ('800', 'S', '50', '223')",
            "INSERT INTO danemnpio VALUES ('50', '001', 'VILLAVICENCIO'), ('50', '223', 'CUBARRAL')",
            "INSERT INTO usuarios (id_usu, nom_usu, cc_usu, usu_usu, id_rol, est_usu) VALUES (5, 'PEÑA, ANA', '123', 'ana', 1, '1')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->migrate($con);

        return $con;
    }

    private function migrate(mysqli $con): void
    {
        $source = substr((string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_27_000132_create_tesocertificados_retencion.php'), 5);
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public function __construct(private $con) {}', $source, $count);
        $this->assertSame(1, $count);
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }
        };

        (static fn ($con) => eval($source))($legacy)->up();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function request(array $input = []): ConsultaRetenciones
    {
        return ConsultaRetenciones::fromInput($input + ['tercero' => '900', 'tipo' => 'N', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-27'], '2026-12-27');
    }

    private function recorder(mysqli $con): CertificadoRetencionRecorder
    {
        return new CertificadoRetencionRecorder($con, new RetencionesReader($con));
    }

    private function repository(mysqli $con): CertificadoRetencionRepository
    {
        return new CertificadoRetencionRepository($this->throwawayConnection(), new LegacyUserDirectory($con));
    }

    private function context(string $date = '2026-12-27'): AuditContext
    {
        return new AuditContext(4, 163, 5, '10.0.0.1', $date.' 10:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
