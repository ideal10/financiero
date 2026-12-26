<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use App\Audit\AuditContext;
use App\Identity\Legacy\LegacyUserDirectory;
use App\Query;
use Modules\Tesoreria\CierreCaja\CierreCaja;
use Modules\Tesoreria\CierreCaja\CierreCajaRecorder;
use Modules\Tesoreria\CierreCaja\CierreCajaRepository;
use Modules\Tesoreria\CierreCaja\RecaudoDiaReader;
use mysqli;
use SchemaHelper;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con las tablas del cierre de caja, latin1 y con las columnas
 * de producción, ya con su migración. El 2026-03-10 tiene:
 *
 * - recibo 10, predial, en caja: 1.000; 11, ICA, en banco: 500; 12, otros, en
 *   caja: 300; 13, otros, anulado: 90; 14, predial que legaliza abonos: 700;
 * - ingreso interno 5, en banco: 200;
 * - abono 1, en banco: 400; y otro reversado, de 50.
 *
 * Suman 2.400: 1.300 en caja y 1.100 en banco.
 */
trait ClosingTables
{
    use ThrowawayDatabase;

    private const string DAY = '2026-03-10';

    private function closingDatabase(bool $migrate = true): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        $totals = implode(', ', array_map(static fn (string $column): string => "{$column} DOUBLE NOT NULL", [
            'billetes', 'monedas', 'cheques', 'consignaciones', 'totalconteo', 'totrecaudo', 'totefectivo', 'totbancos', 'totpredial', 'totpredialefe', 'totpredialban',
            'totindustria', 'totindustriaefe', 'totindustriaban', 'tototros', 'tototrosefe', 'tototrosban',
        ]));
        foreach ([
            "CREATE TABLE tesocierrecaja (fecha DATE NOT NULL, fechacierre DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, {$totals}, estado VARCHAR(1) NOT NULL, PRIMARY KEY (fechacierre, estado)) CHARSET=latin1",
            'CREATE TABLE tesocierrecajadetalle (fecha DATE NOT NULL, ingreso VARCHAR(10) NOT NULL, nombreingreso VARCHAR(100) NOT NULL, valor DOUBLE NOT NULL, PRIMARY KEY (fecha, ingreso)) CHARSET=latin1',
            "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(2) NOT NULL, descripcion VARCHAR(200) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '') CHARSET=latin1",
            'CREATE TABLE tesoreciboscaja_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL) CHARSET=latin1',
            "CREATE TABLE tesosinreciboscaja (id_recibos INT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, id_recaudo INT NOT NULL, recaudado VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101') CHARSET=latin1",
            'CREATE TABLE tesosinreciboscaja_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesosinrecaudos (id_recaudo INT NOT NULL, concepto VARCHAR(200) NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesoabono (id_abono INT NOT NULL, idacuerdo INT NOT NULL, fecha DATE NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, tipomovimiento VARCHAR(3) NOT NULL, recaudado VARCHAR(10) NOT NULL, recibo INT NOT NULL DEFAULT 0, PRIMARY KEY (id_abono, tipomovimiento)) CHARSET=latin1',
            'CREATE TABLE tesoliquidapredial_det (idpredial INT NOT NULL, vigliquidada VARCHAR(4) NOT NULL, predial DOUBLE NOT NULL, intpredial DOUBLE NOT NULL, bomberil DOUBLE NOT NULL, intbomb DOUBLE NOT NULL, medioambiente DOUBLE NOT NULL, intmedioambiente DOUBLE NOT NULL, descuentos DOUBLE NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesoindustria_det (id_industria INT NOT NULL, industria DOUBLE NOT NULL, avisos DOUBLE NOT NULL, bomberil DOUBLE NOT NULL, retenciones DOUBLE NOT NULL, sanciones DOUBLE NOT NULL, intereses DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            "CREATE TABLE usuarios (id_usu INT NOT NULL PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL, id_rol INT NOT NULL, est_usu VARCHAR(1) NOT NULL, foto_usu VARCHAR(100) NOT NULL DEFAULT '', correo VARCHAR(100) NOT NULL DEFAULT '') CHARSET=latin1",
            'CREATE TABLE roles (id_rol INT NOT NULL PRIMARY KEY, nom_rol VARCHAR(50) NOT NULL) CHARSET=latin1',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) CHARSET=utf8",
            "INSERT INTO usuarios (id_usu, nom_usu, cc_usu, usu_usu, id_rol, est_usu) VALUES (5, 'PEÑA, ANA', '123', 'ana', 1, '1')",
            "INSERT INTO tesoingresos VALUES ('15', 'CERTIFICACIONES', 'S'), ('30', 'IMPRESIÓN', 'N')",
            "INSERT INTO tesoreciboscaja (id_recibos, fecha, id_recaudo, recaudado, valor, estado, tipo, descripcion) VALUES
                (10, '2026-03-10', 100, 'caja', 1000, 'S', '1', 'PREDIAL'), (11, '2026-03-10', 200, 'banco', 500, 'S', '2', 'ICA'), (12, '2026-03-10', 300, 'caja', 300, 'S', '3', 'CERTIFICADO'),
                (13, '2026-03-10', 301, 'caja', 90, 'N', '3', 'ANULADO'), (14, '2026-03-10', 101, 'caja', 700, 'S', '1', 'ACUERDO'), (15, '2026-03-11', 302, 'caja', 60, 'S', '3', 'OTRO DIA')",
            "INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor) VALUES (12, '15', 250), (12, '30', 50), (13, '15', 90), (15, '15', 60)",
            "INSERT INTO tesosinreciboscaja (id_recibos, fecha, id_recaudo, recaudado, valor, estado, concepto) VALUES (5, '2026-03-10', 50, 'banco', 200, 'S', '')",
            "INSERT INTO tesosinreciboscaja_det (id_recibos, ingreso, valor) VALUES (5, '15', 200)",
            "INSERT INTO tesosinrecaudos VALUES (50, 'RENDIMIENTOS')",
            "INSERT INTO tesoabono VALUES (1, 9, '2026-03-10', 400, 'ABONO 1', 'S', '201', 'banco', 14), (2, 9, '2026-03-10', 50, 'REVERSADO', 'R', '201', 'caja', 0), (2, 9, '2026-03-10', 50, 'REVERSION', 'S', '401', 'caja', 0)",
            "INSERT INTO tesoliquidapredial_det VALUES (100, '2025', 500, 100, 0, 0, 50, 0, 0), (100, '2026', 300, 0, 100, 0, 50, 0, 100), (101, '2026', 700, 0, 0, 0, 0, 0, 0)",
            "INSERT INTO tesoindustria_det VALUES (200, 400, 60, 20, 30, 0, 10, 'P')",
        ] as $sql) {
            $con->query($sql);
        }
        if ($migrate) {
            $this->migrate($con);
        }

        return $con;
    }

    private function migrate(mysqli $con): void
    {
        $root = dirname(__DIR__, 5);
        require_once $root.'/Librerias/core/SchemaHelper.php';
        $source = substr((string) file_get_contents($root.'/Database/Migraciones/2026_12_26_000124_alter_tesocierrecaja.php'), 5);
        $source = str_replace('new class($con) extends Migration {', 'new class($con, $schema) { public function __construct(private $con, private $schema) {}', $source, $count);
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

        (static fn ($con, $schema) => eval($source))($legacy, new SchemaHelper($this->throwawayConnection()->getPdo()))->up();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function closing(array $input = []): CierreCaja
    {
        return CierreCaja::fromInput($input + ['fecha' => self::DAY, 'billetes' => '1,200', 'monedas' => '50', 'cheques' => '50', 'consignaciones' => '1100', 'recaudo_visto' => '2400'], '2026-12-26');
    }

    private function recorder(mysqli $con): CierreCajaRecorder
    {
        return new CierreCajaRecorder($con, new RecaudoDiaReader($con));
    }

    private function repository(): CierreCajaRepository
    {
        return new CierreCajaRepository($this->throwawayConnection(), new LegacyUserDirectory($this->con ?? $this->fail('Falta la base.')));
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-26 10:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
