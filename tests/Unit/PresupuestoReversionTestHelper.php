<?php

declare(strict_types=1);

namespace Tests\Unit;

use mysqli;
use PDO;
use RuntimeException;

require_once __DIR__ . '/../../app/Presupuesto/ReversionCdpRpService.php';

/**
 * Crea una base de datos temporal con las tablas reales de CDP/RP y la función
 * fx_ccpet_saldodisponibilidad bajo STRICT_TRANS_TABLES, y la elimina al finalizar.
 */
final class PresupuestoReversionTestHelper
{
    /** @var mysqli|null */
    private $db = null;

    /** @var string|null */
    private $dbName = null;

    /** @var array{0:string,1:string,2:string,3:string} */
    private $creds = ['', '127.0.0.1', 'root', ''];

    public function createThrowawayDatabase(): mysqli
    {
        $_SERVER['HTTP_HOST'] = 'localhost';
        require_once __DIR__ . '/../../comun.inc';
        $datin = datosiniciales();
        $this->creds = [$datin[0], '127.0.0.1', $datin[2], $datin[3]];

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli($this->creds[1], $this->creds[2], $this->creds[3]);
        $db->set_charset('utf8');
        $db->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

        $this->dbName = 'test_ppto_rev_' . bin2hex(random_bytes(6));
        $db->query("CREATE DATABASE `{$this->dbName}` CHARACTER SET latin1 COLLATE latin1_swedish_ci");
        $db->select_db($this->dbName);
        $this->db = $db;

        $this->createSchema($db);

        return $db;
    }

    public function createPdoForThrowaway(): PDO
    {
        if ($this->dbName === null) {
            throw new RuntimeException('Throwaway DB no inicializada.');
        }

        $pdo = new PDO(
            "mysql:host={$this->creds[1]};dbname={$this->dbName};charset=utf8",
            $this->creds[2],
            $this->creds[3],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        return $pdo;
    }

    public function cleanup(): void
    {
        if ($this->db !== null && $this->dbName !== null) {
            $this->db->query("DROP DATABASE IF EXISTS `{$this->dbName}`");
            $this->db->close();
        }
        $this->db = null;
        $this->dbName = null;
    }

    private function createSchema(mysqli $db): void
    {
        $db->query("
            CREATE TABLE `ccpetcdp` (
                `id_cdp` int(11) NOT NULL AUTO_INCREMENT,
                `vigencia` smallint(6) NOT NULL,
                `consvigencia` smallint(6) NOT NULL,
                `fecha` date NOT NULL,
                `valor` double NOT NULL,
                `estado` varchar(1) NOT NULL,
                `solicita` varchar(200) NOT NULL,
                `objeto` varchar(800) NOT NULL,
                `saldo` double NOT NULL,
                `tipo_mov` varchar(3) NOT NULL,
                `user` varchar(50) NOT NULL,
                PRIMARY KEY (`id_cdp`,`vigencia`,`consvigencia`,`tipo_mov`)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ");

        $db->query("
            CREATE TABLE `ccpetcdp_detalle` (
                `id_cdpdetalle` int(11) NOT NULL AUTO_INCREMENT,
                `vigencia` varchar(4) NOT NULL,
                `consvigencia` smallint(6) NOT NULL,
                `cuenta` varchar(30) NOT NULL,
                `productoservicio` varchar(30) NOT NULL,
                `fuente` varchar(30) NOT NULL,
                `valor` double NOT NULL,
                `estado` varchar(1) NOT NULL,
                `saldo` double NOT NULL,
                `saldo_liberado` double NOT NULL,
                `tipo_mov` varchar(3) NOT NULL,
                `indicador_producto` varchar(30) NOT NULL,
                `medio_pago` enum('CSF','SSF') NOT NULL,
                `proyecto` varchar(30) DEFAULT NULL,
                `codigo_vigenciag` varchar(50) NOT NULL,
                `codigo_politicap` varchar(50) NOT NULL,
                `bpim` varchar(50) NOT NULL,
                `seccion_presupuestal` varchar(3) NOT NULL,
                `tipo_gasto` varchar(15) NOT NULL,
                `divipola` varchar(30) NOT NULL,
                `chip` varchar(30) NOT NULL,
                `area` varchar(10) DEFAULT NULL,
                `detalle_sectorial` varchar(30) NOT NULL DEFAULT '',
                `meta` varchar(200) NOT NULL,
                PRIMARY KEY (`id_cdpdetalle`)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ");

        $db->query("
            CREATE TABLE `ccpetrp` (
                `vigencia` varchar(4) NOT NULL,
                `consvigencia` smallint(6) NOT NULL,
                `idcdp` smallint(6) NOT NULL,
                `estado` varchar(1) NOT NULL,
                `fecha` date NOT NULL,
                `tercero` varchar(30) NOT NULL,
                `valor` double NOT NULL,
                `saldo` double NOT NULL,
                `contrato` varchar(100) NOT NULL,
                `vigenciacdp` varchar(4) NOT NULL,
                `tipo_mov` varchar(3) NOT NULL,
                `detalle` varchar(400) NOT NULL,
                `user` varchar(50) NOT NULL,
                `supervisor` varchar(50) NOT NULL,
                PRIMARY KEY (`vigencia`,`consvigencia`,`tipo_mov`)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ");

        $db->query("
            CREATE TABLE `ccpetrp_detalle` (
                `id_cdpdetalle` int(11) NOT NULL AUTO_INCREMENT,
                `vigencia` varchar(4) NOT NULL,
                `consvigencia` smallint(6) NOT NULL,
                `cuenta` varchar(30) NOT NULL,
                `productoservicio` varchar(50) NOT NULL,
                `fuente` varchar(30) NOT NULL,
                `valor` double NOT NULL,
                `estado` varchar(1) NOT NULL,
                `saldo` double NOT NULL,
                `saldo_liberado` double NOT NULL,
                `tipo_mov` varchar(3) NOT NULL,
                `indicador_producto` varchar(30) NOT NULL,
                `medio_pago` varchar(3) NOT NULL,
                `proyecto` varchar(30) DEFAULT NULL,
                `codigo_vigenciag` varchar(50) NOT NULL,
                `codigo_politicap` varchar(50) NOT NULL,
                `bpim` varchar(50) NOT NULL,
                `seccion_presupuestal` varchar(3) NOT NULL,
                `tipo_gasto` varchar(15) NOT NULL,
                `divipola` varchar(30) NOT NULL,
                `chip` varchar(30) NOT NULL,
                `area` varchar(10) DEFAULT NULL,
                `detalle_sectorial` varchar(30) NOT NULL DEFAULT '',
                `meta` varchar(200) NOT NULL,
                PRIMARY KEY (`id_cdpdetalle`)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ");

        $db->query("
            CREATE TABLE `ccpetrp_banco` (
                `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `vigencia` varchar(4) NOT NULL,
                `consvigencia` int(11) NOT NULL,
                `banco` varchar(100) NOT NULL,
                `estado` varchar(1) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ");

        $db->query("
            CREATE FUNCTION `fx_ccpet_saldodisponibilidad`(
                `xidcdp` INT(10), `xvigencia` VARCHAR(4), `xcuenta` VARCHAR(50), `xfecha` DATE,
                `xfuente` VARCHAR(30), `xproducto` VARCHAR(50), `xindicador_producto` VARCHAR(50),
                `xbpim` VARCHAR(50), `xseccion_presupuestal` VARCHAR(50), `xmedio_pago` VARCHAR(50),
                `xvig_gasto` VARCHAR(50), `xdetSectorial` VARCHAR(50)
            ) RETURNS double(18,2)
            BEGIN
                DECLARE vvlrdisponibilidad double(18,2) DEFAULT 0;
                DECLARE vvlrdisporeversado double(18,2) DEFAULT 0;
                DECLARE vvlrregistro double(18,2) DEFAULT 0;
                DECLARE vvlrregistrorevers double(18,2) DEFAULT 0;

                SELECT IFNULL(SUM(ROUND(pd.valor,2)),0) INTO vvlrdisponibilidad
                FROM ccpetcdp p, ccpetcdp_detalle pd
                WHERE p.vigencia = pd.vigencia AND p.consvigencia = pd.consvigencia
                  AND SUBSTRING(p.tipo_mov,1,1) = '2' AND SUBSTRING(pd.tipo_mov,1,1) = '2'
                  AND p.consvigencia = xidcdp AND p.vigencia = xvigencia
                  AND pd.cuenta LIKE xcuenta AND p.fecha <= xfecha
                  AND pd.fuente LIKE xfuente AND pd.productoservicio LIKE xproducto
                  AND pd.indicador_producto LIKE xindicador_producto AND pd.bpim LIKE xbpim
                  AND pd.seccion_presupuestal LIKE xseccion_presupuestal AND pd.medio_pago LIKE xmedio_pago
                  AND pd.codigo_vigenciag LIKE xvig_gasto AND pd.detalle_sectorial LIKE xdetSectorial;

                SELECT IFNULL(SUM(ROUND(pd.valor,2)),0) INTO vvlrdisporeversado
                FROM ccpetcdp p, ccpetcdp_detalle pd
                WHERE p.vigencia = pd.vigencia AND p.consvigencia = pd.consvigencia
                  AND SUBSTRING(p.tipo_mov,1,1) = '4' AND SUBSTRING(pd.tipo_mov,1,1) = '4'
                  AND p.consvigencia = xidcdp AND p.vigencia = xvigencia
                  AND pd.cuenta LIKE xcuenta AND p.fecha <= xfecha
                  AND pd.fuente LIKE xfuente AND pd.productoservicio LIKE xproducto
                  AND pd.indicador_producto LIKE xindicador_producto AND pd.bpim LIKE xbpim
                  AND pd.seccion_presupuestal LIKE xseccion_presupuestal AND pd.medio_pago LIKE xmedio_pago
                  AND pd.codigo_vigenciag LIKE xvig_gasto AND pd.detalle_sectorial LIKE xdetSectorial;

                SELECT IFNULL(SUM(ROUND(pd.valor,2)),0) INTO vvlrregistro
                FROM ccpetrp p, ccpetrp_detalle pd
                WHERE p.vigencia = pd.vigencia AND p.consvigencia = pd.consvigencia
                  AND SUBSTRING(p.tipo_mov,1,1) = '2' AND SUBSTRING(pd.tipo_mov,1,1) = '2'
                  AND p.idcdp = xidcdp AND p.vigenciacdp = xvigencia
                  AND pd.cuenta LIKE xcuenta AND p.fecha <= xfecha
                  AND pd.fuente LIKE xfuente AND pd.productoservicio LIKE xproducto
                  AND pd.indicador_producto LIKE xindicador_producto AND pd.bpim LIKE xbpim
                  AND pd.seccion_presupuestal LIKE xseccion_presupuestal AND pd.medio_pago LIKE xmedio_pago
                  AND pd.codigo_vigenciag LIKE xvig_gasto AND pd.detalle_sectorial LIKE xdetSectorial;

                SELECT IFNULL(SUM(ROUND(pd.valor,2)),0) INTO vvlrregistrorevers
                FROM ccpetrp p, ccpetrp_detalle pd
                WHERE p.vigencia = pd.vigencia AND p.consvigencia = pd.consvigencia
                  AND SUBSTRING(p.tipo_mov,1,1) = '4' AND SUBSTRING(pd.tipo_mov,1,1) = '4'
                  AND p.idcdp = xidcdp AND p.vigenciacdp = xvigencia
                  AND pd.cuenta LIKE xcuenta AND p.fecha <= xfecha
                  AND pd.fuente LIKE xfuente AND pd.productoservicio LIKE xproducto
                  AND pd.indicador_producto LIKE xindicador_producto AND pd.bpim LIKE xbpim
                  AND pd.seccion_presupuestal LIKE xseccion_presupuestal AND pd.medio_pago LIKE xmedio_pago
                  AND pd.codigo_vigenciag LIKE xvig_gasto AND pd.detalle_sectorial LIKE xdetSectorial;

                RETURN vvlrdisponibilidad - vvlrregistro - vvlrdisporeversado + vvlrregistrorevers;
            END
        ");
    }

    public function seedCdp8AndRp12(mysqli $db): void
    {
        $db->query("
            INSERT INTO ccpetcdp (vigencia, consvigencia, fecha, valor, estado, solicita, objeto, saldo, tipo_mov, user)
            VALUES (2026, 8, '2026-03-27', 17758104, 'C', 'PEDRO LUIS LOAIZA', 'ADQUISICION DE MUEBLES', 17758104, '201', 'FMORENO')
        ");

        $items = [
            ['2.1.2.02.02.006', '62520', 1881829],
            ['2.1.2.02.02.006', '62251', 3245025],
            ['2.1.2.01.01.004.01.01.06', '', 1043250],
            ['2.1.2.01.01.004.01.01.02', '', 640000],
            ['2.1.2.01.01.004.01.01.01', '', 7280000],
            ['2.1.2.01.01.003.05.02', '', 2100000],
            ['2.1.2.01.01.003.04.02', '', 1568000],
        ];

        $db->query("
            INSERT INTO ccpetrp (vigencia, consvigencia, idcdp, estado, fecha, tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle, user, supervisor)
            VALUES ('2026', 12, 8, 'S', '2026-04-22', '31006690', 17758104, 17758104, '1', '2026', '201', 'ADQUISICION DE MUEBLES', 'FMORENO', '')
        ");

        foreach ($items as [$cuenta, $cpc, $valor]) {
            $db->query("
                INSERT INTO ccpetcdp_detalle (vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta)
                VALUES ('2026', 8, '{$cuenta}', '{$cpc}', '1.2.4.3.04', {$valor}, 'S', {$valor}, 0, '201', '', 'CSF', '1', '', '', '18', 'Funcionamiento', '50577', '217750577', NULL, '', '')
            ");
            $db->query("
                INSERT INTO ccpetrp_detalle (vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta)
                VALUES ('2026', 12, '{$cuenta}', '{$cpc}', '1.2.4.3.04', {$valor}, 'S', {$valor}, 0, '201', '', 'CSF', '1', '', '', '18', 'Funcionamiento', '50577', '217750577', NULL, '', '')
            ");
        }
    }

    public function seedSimpleCdpAndRp(mysqli $db, int $cdp, int $rp, string $vigencia, float $valor, string $estadoCdp): void
    {
        $db->query("
            INSERT INTO ccpetcdp (vigencia, consvigencia, fecha, valor, estado, solicita, objeto, saldo, tipo_mov, user)
            VALUES ({$vigencia}, {$cdp}, '{$vigencia}-02-01', {$valor}, '{$estadoCdp}', 'SOLICITANTE', 'OBJETO TEST', {$valor}, '201', 'TEST')
        ");
        $db->query("
            INSERT INTO ccpetcdp_detalle (vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta)
            VALUES ('{$vigencia}', {$cdp}, '2.1.2.01.01.003.04.02', '', '1.2.4.3.04', {$valor}, 'S', {$valor}, 0, '201', '', 'CSF', '1', '', '', '18', 'Funcionamiento', '50577', '217750577', NULL, '', '')
        ");
        $db->query("
            INSERT INTO ccpetrp (vigencia, consvigencia, idcdp, estado, fecha, tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle, user, supervisor)
            VALUES ('{$vigencia}', {$rp}, {$cdp}, 'S', '{$vigencia}-03-01', '900123456', {$valor}, {$valor}, '1', '{$vigencia}', '201', 'OBJETO TEST', 'TEST', '')
        ");
        $db->query("
            INSERT INTO ccpetrp_detalle (vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta)
            VALUES ('{$vigencia}', {$rp}, '2.1.2.01.01.003.04.02', '', '1.2.4.3.04', {$valor}, 'S', {$valor}, 0, '201', '', 'CSF', '1', '', '', '18', 'Funcionamiento', '50577', '217750577', NULL, '', '')
        ");
    }

    /**
     * @return mixed
     */
    public function fetchValue(mysqli $db, string $sql)
    {
        $res = $db->query($sql);
        $row = $res->fetch_row();
        return $row ? $row[0] : null;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function fetchAllRows(mysqli $db, string $sql): array
    {
        $res = $db->query($sql);
        $rows = [];
        while ($row = $res->fetch_row()) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * @param mixed $expected
     * @param mixed $actual
     */
    public function assertSame($expected, $actual, string $msg): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException("FALLO [{$msg}]: esperado " . var_export($expected, true) . ", obtenido " . var_export($actual, true));
        }
    }

    public function assertTrue(bool $cond, string $msg): void
    {
        if (!$cond) {
            throw new RuntimeException("FALLO [{$msg}]: se esperaba true");
        }
    }

    public function assertFalse(bool $cond, string $msg): void
    {
        if ($cond) {
            throw new RuntimeException("FALLO [{$msg}]: se esperaba false");
        }
    }

    public function assertEqualsFloat(float $expected, float $actual, string $msg): void
    {
        if (abs($expected - $actual) > 0.009) {
            throw new RuntimeException("FALLO [{$msg}]: esperado {$expected}, obtenido {$actual}");
        }
    }
}
