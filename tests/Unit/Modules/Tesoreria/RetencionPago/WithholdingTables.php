<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\RetencionPago\AuditoriaRetencion;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use Modules\Tesoreria\RetencionPago\RetencionPagoRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the withholding tables and the catalogs their
 * screens read, with the columns of the production ones, and the data every
 * test starts from: concepts 10 (RE), 20 (RI) and 30 (SR), each with an
 * account; section 16
 * active and 17 inactive; income accounts 1.1.01 (version 2, selected, CUIN
 * classifier), 1.1.02 (version 2, selected, auxiliary 001, goods
 * classifier), 1.9 (version 1 only); sources 1.2.1 (version 1) and 9.9
 * (version 2); CUIN C-1 and goods 1234567 (version 3; services 12345 of
 * version 3 and 54321 of version 2).
 */
trait WithholdingTables
{
    use ThrowawayDatabase;

    private function withholdingDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createConceptAccountsTable($con);
        foreach ([
            "CREATE TABLE tesoretenciones (id DOUBLE NOT NULL AUTO_INCREMENT, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(150) NOT NULL, tipo VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, retencion FLOAT NOT NULL, terceros VARCHAR(1) NOT NULL, iva VARCHAR(1) NOT NULL, destino VARCHAR(1) NOT NULL, nomina ENUM('0','1') NOT NULL, participacion ENUM('','S','N') NOT NULL, PRIMARY KEY (id), UNIQUE KEY codigo (codigo)) DEFAULT CHARSET=latin1",
            'CREATE TABLE tesoretenciones_det (id INT(11) NOT NULL AUTO_INCREMENT, codigo VARCHAR(25) NOT NULL, cod_presu VARCHAR(11) NOT NULL, conceptocausa VARCHAR(20) NOT NULL, conceptoingreso VARCHAR(20) NOT NULL, modulo VARCHAR(20) NOT NULL, tipoconce VARCHAR(20) NOT NULL, porcentaje DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, conceptosgr VARCHAR(20) NOT NULL, destino VARCHAR(1) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoretenciones_det_presu (id INT(11) NOT NULL AUTO_INCREMENT, id_retencion INT(11) NOT NULL, codigo VARCHAR(25) NOT NULL, cod_presu INT(11) NOT NULL, cuentapres VARCHAR(60) NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoretenciones_det_fuentes (id INT(11) NOT NULL AUTO_INCREMENT, retencion_id INT(11) NOT NULL, fuente VARCHAR(50) NOT NULL, PRIMARY KEY (id))',
            "CREATE TABLE conceptoscontables (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL, almacen ENUM('S','N') NOT NULL, porcentaje INT(3) NOT NULL, PRIMARY KEY (codigo, modulo, tipo))",
            "CREATE TABLE pptoseccion_presupuestal (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, aesgpriet VARCHAR(15) NOT NULL, vigencia INT(11) NOT NULL)",
            "CREATE TABLE cuentasingresosccpet (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, padre VARCHAR(100) NOT NULL, nivel INT(11) NOT NULL, version INT(11) NOT NULL, tipo VARCHAR(1) NOT NULL, municipio INT(1) NOT NULL, departamento INT(1) NOT NULL, codigo_auxiliar VARCHAR(100) DEFAULT NULL, nombre_auxiliar VARCHAR(1000) DEFAULT NULL, dependencia VARCHAR(3) DEFAULT NULL, utilizadas VARCHAR(1) DEFAULT 'S', cpc TINYINT(4) NOT NULL DEFAULT 0)",
            "CREATE TABLE cuentasingresosccpetseleccionadas (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL, user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version VARCHAR(5) NOT NULL, concuipocpc VARCHAR(10) NOT NULL)',
            'CREATE TABLE ccpetprogramarclasificadores (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30) NOT NULL, clasificadores VARCHAR(100) NOT NULL)',
            'CREATE TABLE ccpet_cuin (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, codigo_cuin VARCHAR(20) NOT NULL, version VARCHAR(5) NOT NULL)',
            'CREATE TABLE ccpetbienestransportables (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30) NOT NULL, titulo VARCHAR(200) NOT NULL, version INT(2) NOT NULL)',
            'CREATE TABLE ccpetservicios (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30) NOT NULL, titulo VARCHAR(200) NOT NULL, version INT(2) NOT NULL)',
            "CREATE TABLE configbasica (nit VARCHAR(30) NOT NULL, tipo_entidad VARCHAR(2) NOT NULL DEFAULT '')",
            'CREATE TABLE teso_auditoria (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, teso_funciones_id INT(11) NOT NULL, nombre VARCHAR(255) DEFAULT NULL, accion TEXT DEFAULT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            "INSERT INTO configbasica (nit, tipo_entidad) VALUES ('800', 'EG')",
            "INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo) VALUES ('10', 'CAUSA RETEFUENTE', '4', 'RE'), ('20', 'INGRESO RETEFUENTE', '4', 'RI'), ('30', 'SGR', '4', 'SR'), ('2', 'OTRO MODULO', '3', 'RE')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES ('10', 'RE', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01'), ('20', 'RI', '4105', '01', 'N', 'S', 'S', '4', '2020-01-01'), ('30', 'SR', '1904', '01', 'N', 'S', 'S', '4', '2020-01-01')",
            "INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, nombre, estado, vigencia) VALUES ('16', 'ALCALDIA', 'S', 2026), ('17', 'CONCEJO', 'N', 2026)",
            "INSERT INTO cuentasingresosccpet (codigo, nombre, version, tipo, codigo_auxiliar, nombre_auxiliar) VALUES
                ('1.1.01', 'IMPUESTO A', 2, 'C', NULL, NULL), ('1.1.02', 'IMPUESTO B', 2, 'C', '001', 'AUX'), ('1.9', 'VIEJA', 1, 'C', NULL, NULL), ('1.1', 'TITULO', 2, 'A', '', '')",
            "INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo) VALUES ('1.1.01', '', 'C'), ('1.1.02', '', 'C'), ('1.9', '', 'C')",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version) VALUES ('1.2.1', 'RECURSOS PROPIOS', '1'), ('9.9', 'NUEVA', '2')",
            "INSERT INTO ccpetprogramarclasificadores (cuenta, clasificadores) VALUES ('1.1.01', '1'), ('1.1.02-001', '2'), ('1.1.02', '2')",
            "INSERT INTO ccpet_cuin (nombre, codigo_cuin, version) VALUES ('ENTIDAD VIEJA', 'C-0', '1'), ('ENTIDAD', 'C-1', '2')",
            "INSERT INTO ccpetbienestransportables (grupo, titulo, version) VALUES ('1234567', 'BIEN', 3), ('123', 'GRUPO', 3), ('7654321', 'BIEN VIEJO', 2)",
            "INSERT INTO ccpetservicios (grupo, titulo, version) VALUES ('12345', 'SERVICIO', 3), ('54321', 'SERVICIO V2', 2), ('99999', 'SERVICIO V4', 4)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function audit(int $moduleId = 4): AuditoriaRetencion
    {
        return new AuditoriaRetencion(new AuditContext($moduleId, 77, 3, '10.0.0.1', '2026-03-10 08:00:00'), '1010', 'jdoe', 'RETENCIONES PAGOS');
    }

    /**
     * A withholding as stored, with its lines under $key (its code unless given).
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: float, 4: string, 5: string, 6: string}>  $lines  causation, income, sgr, share, account, classifier account, source
     */
    private function storedWithholding(mysqli $con, string $code, string $name = 'RETEFUENTE', string $status = 'S', array $lines = [], ?string $key = null): void
    {
        Query::execute(
            $con,
            "INSERT INTO tesoretenciones (codigo, nombre, tipo, estado, retencion, terceros, iva, destino, nomina, participacion) VALUES (?, ?, 'C', ?, 2.5, '0', '1', 'M', '0', 'N')",
            [$code, $name, $status],
        );
        foreach ($lines as $i => [$causation, $income, $sgr, $share, $account, $classifierAccount, $source]) {
            $budget = $code.'0'.$i;
            Query::execute(
                $con,
                "INSERT INTO tesoretenciones_det (codigo, cod_presu, conceptocausa, conceptoingreso, modulo, tipoconce, porcentaje, estado, conceptosgr, destino) VALUES (?, ?, ?, ?, 4, 'RE-RI', ?, 'S', ?, 'N')",
                [$key ?? $code, $budget, $causation, $income, (string) $share, $sgr],
            );
            Query::execute(
                $con,
                "INSERT INTO tesoretenciones_det_presu (id_retencion, codigo, cod_presu, cuentapres, cuenta_clasificadora, fuente, seccion) VALUES (?, ?, ?, ?, ?, ?, '16')",
                [(string) $con->insert_id, $key ?? $code, $budget, $account, $classifierAccount, $source],
            );
        }
    }

    private function catalog(): RetencionPagoCatalog
    {
        return new RetencionPagoCatalog($this->throwawayConnection());
    }

    private function repository(): RetencionPagoRepository
    {
        return new RetencionPagoRepository($this->throwawayConnection(), $this->catalog());
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
