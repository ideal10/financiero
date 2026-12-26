<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use App\Audit\AuditContext;
use App\Query;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesCatalog;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesRecorder;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesRepository;
use Modules\Presupuesto\DistribucionConpes\NuevaDistribucionConpes;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con las tablas que lee y escribe una distribución
 * CONPES, con las columnas de las de producción, y los datos de los que
 * parte cada test:
 * - el usuario jdoe, que puede cambiar documentos desde 2026-01-01;
 * - los centros de costo 01 y 02 (y el 09, inactivo);
 * - los terceros 899999001 (MINISTERIO DE HACIENDA) y 800 (JUAN PEREZ);
 * - los ingresos SGP 50 EDUCACION CALIDAD y 53 GRATUIDAD, el SGP inactivo 51
 *   y el 60, propio;
 * - el ingreso 50 causa con el concepto 49 (100 %) en su último año, 2025
 *   (el concepto 40 de 2020 ya no cuenta): 133704001 débito y 440818001
 *   crédito desde 2020, y 133704009 / 440818009 desde 2026-06-01;
 * - el ingreso 53 reparte entre los conceptos 55 (60 %: 133704002 /
 *   440818002) y 56 (40 %: 133704003 / 440818003), con el año vacío;
 * - el ingreso 52, SGP activo, no tiene cuentas.
 */
trait ConpesTables
{
    use ThrowawayDatabase;

    private function conpesDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            'CREATE TABLE presuconpes (id_conpes INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre_conpes VARCHAR(100) NOT NULL, fecha DATE NOT NULL, tipo_conpes VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE presuconpes_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_conpes INT(11) NOT NULL, tipomov VARCHAR(2) NOT NULL, cc VARCHAR(2) NOT NULL, tercero VARCHAR(30) NOT NULL, codigo VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)',
            "CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(1) NOT NULL DEFAULT 'C', estado VARCHAR(1) NOT NULL, tipoIngreso VARCHAR(20) NOT NULL)",
            "CREATE TABLE tesoingresos_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL DEFAULT '4', tipoconce VARCHAR(2) NOT NULL DEFAULT 'C', porcentaje DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', vigencia VARCHAR(4) NOT NULL)",
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }
        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S'), ('02', 'CONCEJO', 'S'), ('09', 'CERRADO', 'N')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('899999001', 'MINISTERIO DE HACIENDA')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('800', 'JUAN', 'PEREZ')",
            "INSERT INTO tesoingresos (codigo, nombre, estado, tipoIngreso) VALUES ('50', 'SGP EDUCACION CALIDAD', 'S', 'sgp'), ('53', 'SGP GRATUIDAD', 'S', 'sgp'), ('51', 'SGP VIEJO', 'N', 'sgp'), ('52', 'SGP SIN CUENTAS', 'S', 'sgp'), ('60', 'PREDIAL', 'S', 'propio')",
            "INSERT INTO tesoingresos_det (codigo, concepto, porcentaje, vigencia) VALUES ('50', '40', 100, '2020'), ('50', '49', 100, '2025'), ('53', '55', 60, ''), ('53', '56', 40, '')",
            "INSERT INTO cuentasnicsp VALUES ('133704001', 'SGP EDUCACION POR COBRAR'), ('440818001', 'SGP EDUCACION')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('40', 'C', 'N', '999', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('49', 'C', 'N', '133704001', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('49', 'C', 'N', '440818001', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('49', 'C', 'N', '133704009', '01', 'S', 'N', 'S', '4', '2026-06-01', '', ''),
                ('49', 'C', 'N', '440818009', '01', 'N', 'S', 'S', '4', '2026-06-01', '', ''),
                ('49', 'PR', 'N', '777', '01', 'S', 'N', 'S', '4', '2026-01-01', '', ''),
                ('49', 'C', 'N', '888', '01', 'S', 'N', 'S', '3', '2026-01-01', '', ''),
                ('55', 'C', 'N', '133704002', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('55', 'C', 'N', '440818002', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('56', 'C', 'N', '440818003', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('56', 'C', 'N', '133704003', '01', 'S', 'N', 'S', '4', '2020-01-01', '', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): DistribucionConpesCatalog
    {
        return new DistribucionConpesCatalog($this->connection());
    }

    private function recorder(mysqli $con): DistribucionConpesRecorder
    {
        return new DistribucionConpesRecorder($con, $this->catalog());
    }

    private function repository(): DistribucionConpesRepository
    {
        return new DistribucionConpesRepository($this->connection());
    }

    private function connection(): Connection
    {
        return $this->throwawayConnection();
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(5, 381, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * Aumenta 1.000 del ingreso 50 y 500 del 53, al Ministerio en el centro
     * de costo 01, el 2026-03-10.
     *
     * @param  array<string, mixed>  $input
     */
    private function newDocument(array $input = []): NuevaDistribucionConpes
    {
        return NuevaDistribucionConpes::fromInput([
            'fecha' => '2026-03-10',
            'concepto' => 'DISTRIBUCION CONPES MARZO',
            'lineas' => json_encode([
                ['tipo' => 'A', 'ingreso' => '50', 'tercero' => '899999001', 'centro_costo' => '01', 'valor' => '1000'],
                ['tipo' => 'A', 'ingreso' => '53', 'tercero' => '899999001', 'centro_costo' => '01', 'valor' => '500'],
            ]),
            ...$input,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function create(mysqli $con, array $input = []): int
    {
        return $this->recorder($con)->create($this->newDocument($input), $this->guard($con), $this->audit());
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
