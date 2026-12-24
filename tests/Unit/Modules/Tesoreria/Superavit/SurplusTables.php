<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\Superavit\FechaSuperavit;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con las tablas del superávit y lo que leen sus
 * pantallas, con las columnas de producción. Los datos: las vigencias abiertas
 * 2025 y 2026 (2024 bloqueada); el Acuerdo 3 de 2026 (id 5) con las adiciones 1
 * (ingreso 1.1.01, 600), 2 (gasto, 999), 3 (ingreso 1.2.10.02, 400, anulada) en
 * 2026 y 4 (ingreso 1.9, 70) en 2025; el acto 6, sin adiciones; y el usuario
 * jdoe, con el periodo abierto desde el 1 de enero de 2026.
 */
trait SurplusTables
{
    use ThrowawayDatabase;

    private function surplusDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            "CREATE TABLE tesosuperavit (id INT(11) NOT NULL AUTO_INCREMENT, id_acuerdo INT(11) NOT NULL, concepto VARCHAR(200) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL, estado ENUM('S','N') NOT NULL, PRIMARY KEY (id))",
            'CREATE TABLE tesosuperavit_det (id INT(11) NOT NULL AUTO_INCREMENT, id_tesosuperavit INT(11) NOT NULL, rubro VARCHAR(100) NOT NULL, fuente VARCHAR(20) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(5) NOT NULL, clasificacion INT(11) NOT NULL, clasificador VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, clasificador_superavit VARCHAR(20) NOT NULL, PRIMARY KEY (id))',
            "CREATE TABLE ccpetacuerdos (id_acuerdo SMALLINT(6) NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo SMALLINT(6) NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valoradicion DOUBLE NOT NULL, valorreduccion DOUBLE NOT NULL DEFAULT 0, valortraslado DOUBLE NOT NULL DEFAULT 0, valorinicial DOUBLE NOT NULL DEFAULT 0, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL DEFAULT '', tipo_acto_adm INT(1) NOT NULL DEFAULT 0, archivo VARCHAR(255) NOT NULL DEFAULT '', plan_acuerdo_id SMALLINT(6) NOT NULL DEFAULT 0)",
            "CREATE TABLE ccpet_adiciones (id_adicion INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT(11) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo_cuenta VARCHAR(15) NOT NULL DEFAULT '', tipo_gasto VARCHAR(15) NOT NULL DEFAULT '', seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL, codigo_vigenciag VARCHAR(10) NOT NULL, bpim VARCHAR(20) NOT NULL DEFAULT '', programatico VARCHAR(30) NOT NULL DEFAULT '', cuenta VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, origen VARCHAR(2) NOT NULL DEFAULT '', clasificador VARCHAR(20) NOT NULL, area VARCHAR(10) DEFAULT NULL, meta VARCHAR(200) NOT NULL DEFAULT '')",
            'CREATE TABLE admbloqueoanio (anio VARCHAR(10) NOT NULL PRIMARY KEY, bloqueado VARCHAR(2) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE usuarios (id_usu INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL)',
            'CREATE TABLE configbasica (restriccion_fechas CHAR(1))',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(200) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }

        foreach ([
            "INSERT INTO admbloqueoanio VALUES ('2024', 'S'), ('2026', 'N'), ('2025', 'N')",
            "INSERT INTO ccpetacuerdos (id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, estado, tipo_acto_adm) VALUES (5, 3, 'ADICION DEL SUPERAVIT', '2026-02-01', '2026', 1000, 'F', 1), (6, 4, 'TRASLADO', '2026-02-01', '2026', 0, 'S', 2)",
            "INSERT INTO ccpet_adiciones (id_adicion, id_acuerdo, fecha, vigencia, seccion_presupuestal, medio_pago, codigo_vigenciag, cuenta, fuente, valor, estado, clasificador) VALUES
                (1, 5, '2026-02-01', '2026', '16', 'CSF', '1', '1.1.01', '1.2.1', 600, 'S', 'C1'),
                (2, 5, '2026-02-01', '2026', '16', 'CSF', '1', '2.3.01', '1.2.1', 999, 'S', ''),
                (3, 5, '2026-02-01', '2026', '16', 'SSF', '1', '1.2.10.02', '1.2.3', 400, 'N', ''),
                (4, 5, '2025-02-01', '2025', '16', 'CSF', '1', '1.9', '1.2.1', 70, 'S', '')",
            "INSERT INTO configbasica VALUES ('S')",
            "INSERT INTO dominios VALUES ('jdoe', '2026-01-01', 'PERMISO_MODIFICA_DOC')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'RECURSOS PROPIOS')",
            "INSERT INTO usuarios VALUES (3, 'Jane Doe', 'jdoe', 'jdoe')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): SuperavitCatalog
    {
        return new SuperavitCatalog($this->throwawayConnection());
    }

    private function dates(mysqli $con): FechaSuperavit
    {
        return new FechaSuperavit($con, 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * Un superávit guardado, con una línea por valor.
     *
     * @param  list<array{0: string, 1: string, 2: float}>  $lines  cuenta, fuente, valor
     */
    private function savedSurplus(mysqli $con, string $date = '2026-03-10', string $status = 'S', string $concept = 'RECAUDO', int $agreement = 5, array $lines = [['1.1.01', '1.2.1', 600.0]]): int
    {
        Query::execute(
            $con,
            "INSERT INTO tesosuperavit (id_acuerdo, concepto, fecha, vigencia, valor, estado) VALUES (?, ?, ?, '2026', ?, ?)",
            [(string) $agreement, $concept, $date, (string) array_sum(array_column($lines, 2)), $status],
        );
        $number = (int) $con->insert_id;
        foreach ($lines as [$account, $source, $value]) {
            Query::execute(
                $con,
                "INSERT INTO tesosuperavit_det (id_tesosuperavit, rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor, seccion_presupuestal, medio_pago, clasificador_superavit) VALUES (?, ?, ?, '1', 0, '', ?, '16', 'CSF', '')",
                [(string) $number, $account, $source, (string) $value],
            );
        }

        return $number;
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
