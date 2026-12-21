<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrCatalog;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRecorder;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables an SGR transfer collection reads and
 * writes, with the columns of the production ones, and the data every test
 * starts from:
 * - the user jdoe, free to change documents from 2026-01-01;
 * - cost centers 01 and 02 (and 03, inactive);
 * - the active account 45050 (111005, BANCO AGRARIO, holder 800) and the
 *   inactive 999;
 * - the contributor 892 (DEPARTAMENTO DEL META);
 * - the payment sources 1 FONPET (190404001), 2 ADRES (190806001) and the
 *   inactive 3;
 * - the withholdings 13 (code 01, TURISMO, departmental and municipal
 *   detail rows; its first row has the cause concept 01 and the SGR
 *   concept 11), 20 (code 03, ADULTO MAYOR, municipal, concepts 03 / 13),
 *   21 (code 07, not paid to third parties) and 22 (code 09, inactive);
 * - the RE concept 01: 2401 from 2020-01-01 and 2402 from 2025-01-01; RE
 *   03: 2403 from 2026-06-01 only; SR 11: 1904; SR 13: 1905.
 */
trait SgrCollectionTables
{
    use ThrowawayDatabase;

    private function sgrDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            'CREATE TABLE tesorecaudotransferenciasgr (id_recaudo INT(11) NOT NULL, fecha DATE NOT NULL, vigencia INT(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, detalleretencion VARCHAR(120) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(2) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, destino VARCHAR(3) NOT NULL, PRIMARY KEY (id_recaudo, tipo_mov))',
            'CREATE TABLE tesorecaudotransferenciasgr_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo INT(11) NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado INT(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesorecaudotransferenciaretencionsgr (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo INT(11) NOT NULL, descuento VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE pptoingtranpptosgr (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL)',
            'CREATE TABLE pptocuentas (cuenta VARCHAR(80) NOT NULL, nombre VARCHAR(300) NOT NULL, vigencia VARCHAR(4) NOT NULL, vigenciaf VARCHAR(4) NOT NULL, PRIMARY KEY (cuenta, vigencia))',
            "CREATE TABLE tesomediodepago (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, tipo ENUM('O','N') NOT NULL)",
            "CREATE TABLE tesoretenciones (id DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL UNIQUE, nombre VARCHAR(150) NOT NULL, tipo VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, retencion FLOAT NOT NULL, terceros VARCHAR(1) NOT NULL, iva VARCHAR(1) NOT NULL, destino VARCHAR(1) NOT NULL, nomina ENUM('0','1') NOT NULL, participacion ENUM('','S','N') NOT NULL)",
            'CREATE TABLE tesoretenciones_det (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(25) NOT NULL, cod_presu VARCHAR(11) NOT NULL, conceptocausa VARCHAR(20) NOT NULL, conceptoingreso VARCHAR(20) NOT NULL, modulo VARCHAR(20) NOT NULL, tipoconce VARCHAR(20) NOT NULL, porcentaje DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, conceptosgr VARCHAR(20) NOT NULL, destino VARCHAR(1) NOT NULL)',
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }
        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S'), ('02', 'CONCEJO', 'S', 'N'), ('03', 'CERRADO', 'N', 'S')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('892', 'DEPARTAMENTO DEL META')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '45050', 'Ahorros', 'S'), ('111007', '800', '999', 'Ahorros', 'N')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'AGRARIO AHORROS'), ('111007', 'AGRARIO INACTIVA')",
            "INSERT INTO tesomediodepago VALUES (1, 'FONPET', '190404001', '899', 'S', 'O'), (2, 'ADRES', '190806001', '901', 'S', 'O'), (3, 'VIEJO', '190000', '', 'N', 'O')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, tipo, estado, retencion, terceros, iva, destino, nomina, participacion) VALUES
                (13, '01', 'TURISMO', 'S', 'S', 2, '1', '', '', '0', ''),
                (20, '03', 'ADULTO MAYOR', 'S', 'S', 4, '1', '', '', '0', ''),
                (21, '07', 'FONDO SEGURIDAD', 'S', 'S', 5, '0', '', '', '0', ''),
                (22, '09', 'CULTURA', 'S', 'N', 1, '1', '', '', '0', '')",
            "INSERT INTO tesoretenciones_det (codigo, cod_presu, conceptocausa, conceptoingreso, modulo, tipoconce, porcentaje, estado, conceptosgr, destino) VALUES
                ('01', '', '01', '', '4', 'RE-RI', 100, 'S', '11', 'D'),
                ('01', '', '99', '', '4', 'RE-RI', 100, 'S', '99', 'M'),
                ('03', '', '03', '', '4', 'RE-RI', 100, 'S', '13', 'M'),
                ('07', '', '07', '', '4', 'RE-RI', 100, 'S', '13', 'M'),
                ('09', '', '03', '', '4', 'RE-RI', 100, 'S', '13', 'M')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('01', 'RE', 'N', '2401', '05', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('01', 'RE', 'N', '2402', '01', 'N', 'S', 'S', '4', '2025-01-01', '', ''),
                ('03', 'RE', 'N', '2403', '01', 'N', 'S', 'S', '4', '2026-06-01', '', ''),
                ('11', 'SR', 'N', '1904', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('13', 'SR', 'N', '1905', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('01', 'RE', 'N', '2499', '01', 'N', 'S', 'S', '2', '2019-01-01', '', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): RecaudoSgrCatalog
    {
        return new RecaudoSgrCatalog($this->throwawayConnection());
    }

    private function recorder(mysqli $con): RecaudoSgrRecorder
    {
        return new RecaudoSgrRecorder($con, $this->catalog());
    }

    private function repository(): RecaudoSgrRepository
    {
        return new RecaudoSgrRepository($this->throwawayConnection());
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * A departmental collection of 1,000 (FONPET) on 2026-03-10 with the
     * TURISMO discount of 300.
     *
     * @param  array<string, mixed>  $input
     */
    private function newCollection(array $input = []): NuevoRecaudoSgr
    {
        return NuevoRecaudoSgr::fromInput([
            'fecha' => '2026-03-10',
            'concepto' => 'Descuentos marzo, egreso 61',
            'destino' => 'D',
            'cuenta_bancaria' => '45050',
            'centro_costo' => '01',
            'tercero' => '892',
            'ingresos' => json_encode([['fuente' => '1', 'valor' => '1000']]),
            'retenciones' => json_encode([['retencion' => '13', 'valor' => '300']]),
            ...$input,
        ]);
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
