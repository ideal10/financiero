<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\Egreso\AuditoriaEgreso;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\EgresoRecorder;
use Modules\Tesoreria\Egreso\NuevoEgreso;
use mysqli;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingDefinitionTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables a disbursement reads and writes,
 * with the columns of the production ones, and the data every test starts
 * from:
 * - the user jdoe, free to change documents from 2026-01-01;
 * - the payment order 50 (2026, RP 7) for ANA PEREZ: 1,000 to pay, 60
 *   withheld; lines 2.1.01 (600, section 16 → cost center 02, source
 *   1.2.1) and 2.1.02 (400, section 17 → cost center 03, source 1.2.2),
 *   credited to 2401 and 2402; an annulled line; withholding 01 (ICA, 50%
 *   and 50%, budget accounts 1.1.01 and 1.1.02) worth 40, and 02 (for third
 *   parties) worth 20;
 * - the order 51 without the financial system (medio_pago 2), the paid
 *   order 52 and the 2017 order 53;
 * - the current account 123-45 (111005, BANCO AGRARIO) with cheques 9 and
 *   10, the savings account 678 (111006), the cash account 110501 and the
 *   payment medium 1 (SGP, 199001).
 */
trait DisbursementTables
{
    use ThrowawayDatabase;
    use WithholdingDefinitionTables;
    use PagoTables;

    private function disbursementDatabase(string $withholdingAccounting = '1'): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createWithholdingDefinitionTables($con);
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createPagoTables($con);
        foreach ([
            "CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, id_comp FLOAT NOT NULL DEFAULT 0, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, id_rp INT(11) NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '', tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorrp DOUBLE NOT NULL DEFAULT 0, saldo DOUBLE NOT NULL DEFAULT 0, valorpagar DOUBLE NOT NULL, cuentapagar VARCHAR(30) NOT NULL DEFAULT '', valorretenciones DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, base DOUBLE NOT NULL DEFAULT 0, iva DOUBLE NOT NULL DEFAULT 0, anticipo VARCHAR(1) NOT NULL DEFAULT '', tipo_mov VARCHAR(3) NOT NULL, user VARCHAR(100) DEFAULT NULL, medio_pago INT(1) DEFAULT NULL)",
            "CREATE TABLE tesoordenpago_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden FLOAT NOT NULL, cuentap VARCHAR(40) NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '', valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL DEFAULT '', fuente VARCHAR(100) NOT NULL, productoservicio VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(50) NOT NULL DEFAULT '', medio_pago ENUM('CSF','SSF') NOT NULL DEFAULT 'CSF', codigo_vigenciag VARCHAR(50) NOT NULL DEFAULT '1', codigo_politicap VARCHAR(50) NOT NULL DEFAULT '', bpim VARCHAR(50) NOT NULL DEFAULT '', meta VARCHAR(50) NOT NULL DEFAULT '', seccion_presupuestal VARCHAR(3) NOT NULL, tipo_gasto VARCHAR(15) NOT NULL DEFAULT '', divipola VARCHAR(30) NOT NULL DEFAULT '', chip VARCHAR(30) NOT NULL DEFAULT '')",
            "CREATE TABLE tesoordenpago_cuenta (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT(11) NOT NULL, cuenta_deb VARCHAR(20) NOT NULL, cuenta_cred VARCHAR(20) NOT NULL, rubro VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(50) NOT NULL DEFAULT '', tipo_mov VARCHAR(3) NOT NULL DEFAULT '201', estado ENUM('S','N') NOT NULL DEFAULT 'S', bpim VARCHAR(20) NOT NULL DEFAULT '', seccion_presupuestal VARCHAR(3) NOT NULL, codigo_vigenciag VARCHAR(15) NOT NULL DEFAULT '1', medio_pago VARCHAR(15) NOT NULL DEFAULT 'CSF')",
            "CREATE TABLE tesoordenpago_retenciones (id_retencion VARCHAR(4) NOT NULL, id_orden INT(11) NOT NULL, porcentaje DECIMAL(4,2) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, causacion VARCHAR(20) NOT NULL DEFAULT 'orden', pasa_ppto VARCHAR(5) NOT NULL DEFAULT '', base DOUBLE DEFAULT NULL, PRIMARY KEY (id_retencion, id_orden))",
            "CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_comp DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, retenciones DOUBLE NOT NULL, valorpago DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL, banco VARCHAR(40) NOT NULL, cheque VARCHAR(40) NOT NULL, tercero VARCHAR(40) NOT NULL, cuentabanco VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, pago VARCHAR(20) NOT NULL, tipo_propa VARCHAR(30) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, user VARCHAR(100) DEFAULT NULL, PRIMARY KEY (id_egreso, tipo_mov))",
            "CREATE TABLE tesoegresos_cheque (id_cheque VARCHAR(30) NOT NULL, id_egreso INT(11) NOT NULL, estado VARCHAR(1) NOT NULL, motivo VARCHAR(100) NOT NULL, PRIMARY KEY (id_cheque, id_egreso))",
            "CREATE TABLE tesoegresos_multicuentas (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT(11) NOT NULL, tercero VARCHAR(30) NOT NULL, cuentabanco VARCHAR(40) NOT NULL, banco VARCHAR(40) NOT NULL, valor DOUBLE NOT NULL)",
            "CREATE TABLE tesocheques (cheque VARCHAR(10) NOT NULL, banco VARCHAR(30) NOT NULL, cuentabancaria VARCHAR(40) NOT NULL, chequera INT(11) NOT NULL, estado VARCHAR(1) NOT NULL, id_cheque VARCHAR(30) NOT NULL, destino VARCHAR(20) NOT NULL, idcomp VARCHAR(10) NOT NULL, PRIMARY KEY (id_cheque))",
            "CREATE TABLE tesochequeras (idchequera INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, banco VARCHAR(30) NOT NULL, cuentabancaria VARCHAR(40) NOT NULL, fecha DATE NOT NULL, inicial VARCHAR(40) NOT NULL, final VARCHAR(40) NOT NULL, consecutivo VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL)",
            'CREATE TABLE pptorecibopagoppto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE pptoretencionpago (id DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE terceros_cuentasban (cedulanit VARCHAR(30) NOT NULL, cuentaban VARCHAR(200) NOT NULL)',
            'CREATE TABLE ccpetrp_banco (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia INT(11) NOT NULL, banco VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE teso_cuentas_terceros (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tercero INT(11) NOT NULL, tipo_cuenta VARCHAR(20) NOT NULL, codigo_banco VARCHAR(10) NOT NULL, numero_cuenta VARCHAR(40) NOT NULL)',
            'CREATE TABLE hum_bancosfun (codigo VARCHAR(10) NOT NULL, nombre VARCHAR(100) NOT NULL, cuentanacional VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE cuentasccpet (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, version INT(11) NOT NULL)',
            'CREATE TABLE cuentasingresosccpet (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, version INT(11) NOT NULL)',
            'CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(30) NOT NULL, fuente_financiacion VARCHAR(300) NOT NULL)',
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT)',
            "INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1, 0, 0), ('funcionamiento', 1, 1, 1, 1, 1, 0, 0), ('inversion', 0, 1, 1, 1, 1, 1, 1)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(30) NOT NULL, nombre VARCHAR(300) NOT NULL)',
            'CREATE TABLE ccpetservicios (grupo VARCHAR(20) NOT NULL, titulo VARCHAR(300) NOT NULL)',
            'CREATE TABLE ccpetbienestransportables (grupo VARCHAR(20) NOT NULL, titulo VARCHAR(300) NOT NULL)',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT(11) NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            'CREATE TABLE teso_banco_fuente (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, banco VARCHAR(20) NOT NULL, fuente VARCHAR(50) NOT NULL)',
            'CREATE TABLE tesoparametros (id INT(20) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, conta_pago VARCHAR(10) NOT NULL)',
            "CREATE TABLE configbasica (redondeo_miles VARCHAR(1) NOT NULL, restriccion_fechas VARCHAR(1) NOT NULL DEFAULT 'N')",
            'CREATE TABLE teso_legalizacion (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo INT(11) NOT NULL, cod_obligacion INT(11) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE teso_devolucion_comision (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cod_obligacion INT(11) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE tesomediodepago (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, tipo ENUM('O','N') NOT NULL)",
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE teso_funciones (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE teso_auditoria (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, teso_funciones_id INT(11) NOT NULL, nombre VARCHAR(255) DEFAULT NULL, accion TEXT DEFAULT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO teso_funciones (id, nombre) VALUES (13, 'Pago Terceros'), (16, 'Egreso')",
            "INSERT INTO tesoparametros VALUES (1, '110501', '{$withholdingAccounting}')",
            "INSERT INTO configbasica (redondeo_miles) VALUES ('N')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO')",
            "INSERT INTO terceros_cuentasban VALUES ('900', 'AHORROS 555')",
            "INSERT INTO tesoordenpago (id_orden, fecha, vigencia, id_rp, tercero, conceptorden, valorpagar, valorretenciones, estado, tipo_mov, medio_pago) VALUES
                (50, '2026-02-01', '2026', 7, '900', 'HONORARIOS FEBRERO', 1000, 60, 'S', '201', 1),
                (51, '2026-02-01', '2026', 8, '900', 'SIN SITUACION DE FONDOS', 300, 0, 'S', '201', 2),
                (52, '2026-02-01', '2026', 9, '900', 'PAGADA', 200, 0, 'P', '201', 1),
                (53, '2017-02-01', '2017', 1, '900', 'VIEJA', 100, 0, 'S', '201', 1)",
            "INSERT INTO tesoordenpago_det (id_orden, cuentap, valor, estado, tipo_mov, fuente, productoservicio, seccion_presupuestal) VALUES
                (50, '2.1.01', 600, 'S', '201', '1.2.1', '83112', '16'),
                (50, '2.1.02', 400, 'S', '201', '1.2.2', '3511', '17'),
                (50, '2.1.03', 999, 'N', '201', '1.2.2', '', '17'),
                (51, '2.1.01', 300, 'S', '201', '1.2.1', '83112', '16')",
            "INSERT INTO tesoordenpago_cuenta (id_orden, cuenta_deb, cuenta_cred, rubro, fuente, productoservicio, seccion_presupuestal) VALUES
                (50, '5101', '2401', '2.1.01', '1.2.1', '83112', '16'),
                (50, '5101', '2499', '2.1.01', '1.2.1', '83112', '16'),
                (50, '5102', '2402', '2.1.02', '1.2.2', '3511', '17'),
                (51, '5101', '2403', '2.1.01', '1.2.1', '83112', '16')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, terceros, iva) VALUES (1, '01', 'ICA', '0', '0'), (2, '02', 'ESTAMPILLA TERCEROS', '1', '0')",
            "INSERT INTO tesoretenciones_det (id, codigo, cod_presu, porcentaje) VALUES (10, '01', '100', 50), (11, '01', '100', 50), (12, '02', '101', 100)",
            "INSERT INTO tesoretenciones_det_presu (id_retencion, codigo, cod_presu, cuentapres, fuente, seccion, cuenta_clasificadora) VALUES (10, '01', '100', '1.1.01', '1.2.1', '16', 'C1'), (11, '01', '100', '1.1.02', '1.2.1', '16', ''), (12, '02', '101', '1.1.03', '1.2.1', '16', '')",
            "INSERT INTO cuentasingresosccpetseleccionadas (codigo) VALUES ('1.1.01'), ('1.1.02')",
            "INSERT INTO tesoordenpago_retenciones (id_retencion, id_orden, porcentaje, valor, estado) VALUES ('1', 50, 4, 40, 'S'), ('2', 50, 2, 20, 'S')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '02'), (17, '03')",
            "INSERT INTO cuentasccpet (codigo, nombre, version) VALUES ('2.1.01', 'VIEJO', 1), ('2.1.01', 'HONORARIOS', 2), ('2.1.02', 'MATERIALES', 2)",
            "INSERT INTO cuentasingresosccpet (codigo, nombre, version) VALUES ('1.1.01', 'ICA', 1), ('1.1.02', 'ICA RURAL', 1)",
            "INSERT INTO ccpet_fuentes VALUES ('1.2.1', 'SGP')",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre) VALUES ('1.2.2', 'RECURSOS PROPIOS'), ('1.2.1', 'INGRESOS CORRIENTES')",
            "INSERT INTO ccpetservicios VALUES ('83112', 'SERVICIOS PROFESIONALES')",
            "INSERT INTO ccpetbienestransportables VALUES ('3511', 'PINTURAS')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'CORRIENTE AGRARIO', 'Auxiliar'), ('111006', 'AHORROS AGRARIO', 'Auxiliar'), ('110501', 'CAJA GENERAL', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', ''), ('111006', '800', '678', 'Ahorros', 'S', ''), ('111007', '800', '999', 'Ahorros', 'N', '')",
            "INSERT INTO tesocheques (cheque, banco, cuentabancaria, chequera, estado, id_cheque, destino, idcomp) VALUES ('9', '800', '123-45', 1, 'S', 'a9', '', ''), ('10', '800', '123-45', 1, 'S', 'a10', '', '')",
            "INSERT INTO tesochequeras (banco, cuentabancaria, fecha, inicial, final, consecutivo, estado) VALUES ('800', '123-45', '2026-01-01', '1', '50', '8', 'S'), ('800', '678', '2026-01-01', '1', '50', '3', 'S')",
            "INSERT INTO tesomediodepago VALUES (1, 'SGP SALUD', '199001', '', 'S', 'O'), (2, 'INACTIVO', '199002', '', 'N', 'O')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->seedBankFunds($con, ['111005', '111006']);

        return $con;
    }

    private function catalog(): EgresoCatalog
    {
        return new EgresoCatalog($this->throwawayConnection());
    }

    private function recorder(mysqli $con): EgresoRecorder
    {
        return new EgresoRecorder($con, $this->catalog(), new SaldoContable($this->throwawayConnection()));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(int $moduleId = 4): AuditoriaEgreso
    {
        return new AuditoriaEgreso(new AuditContext($moduleId, 77, 3, '10.0.0.1', '2026-03-10 08:00:00'), 'jdoe', 'Jane Doe', 'jdoe', 'EGRESOS CCPET');
    }

    /**
     * @param  array<string, string>  $input
     */
    private function newDisbursement(array $input = []): NuevoEgreso
    {
        return NuevoEgreso::fromInput([
            'fecha' => '2026-03-10',
            'orden' => '50',
            'tipo_pago' => 'transferencia',
            'cuenta_bancaria' => '678',
            'documento' => '77',
            'medio' => '',
            'concepto' => 'PAGO HONORARIOS FEBRERO',
            'saldo' => ($input['orden'] ?? '50') === '51' ? '300' : '1000',
            ...$input,
        ]);
    }

    private function create(mysqli $con, array $input = []): int
    {
        return $this->recorder($con)->create($this->newDisbursement($input), $this->guard($con), $this->audit());
    }

    /**
     * Paga esa parte de los dos rubros de la obligación 50 (líneas 1 y 2).
     *
     * @param  array<string, string>  $input
     */
    private function pay(mysqli $con, float $first, float $second, float $balance, array $input = []): int
    {
        return $this->create($con, ['rubros' => (string) json_encode([['linea' => 1, 'valor' => $first], ['linea' => 2, 'valor' => $second]]), 'saldo' => (string) $balance, ...$input]);
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
