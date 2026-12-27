<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestal;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalCatalog;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalRecorder;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingDefinitionTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con las tablas de los egresos no presupuestales, como en
 * producción: las retenciones 01 (id 13, cuenta 243601), 13 (id 20, 243613) y 07
 * (id 7, repartida 60/40 entre 240701 y 240702), la propia 05 (id 5, 60/40 entre
 * los rubros 1.1.01 y 1.1.02), el ingreso 80 (cuenta 290580),
 * un banco corriente y uno de ahorros, la caja en 110505 y el usuario jdoe, que
 * puede cambiar documentos desde 2020.
 */
trait DisbursementTables
{
    use ThrowawayDatabase;
    use WithholdingDefinitionTables;

    private function disbursementDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createWithholdingDefinitionTables($con);
        foreach ([
            "CREATE TABLE tesopagotercerosvigant (id_pago FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, tercero VARCHAR(30) NOT NULL, banco VARCHAR(30) NOT NULL, cheque VARCHAR(30) NOT NULL, transferencia VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, mes VARCHAR(4) NOT NULL, concepto VARCHAR(250) NOT NULL, cc VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, modopago ENUM('CSF','SSF') NOT NULL, mediopago VARCHAR(3) NOT NULL, numero_resolucion VARCHAR(100) NOT NULL, fecha_resolucion DATE NOT NULL, archivo VARCHAR(100) NOT NULL)",
            "CREATE TABLE tesopagotercerosvigant_det (id_pago FLOAT NOT NULL, movimiento VARCHAR(4) NOT NULL, tipo VARCHAR(1) NOT NULL, valor DOUBLE NOT NULL, cuenta VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '', id INT NOT NULL AUTO_INCREMENT PRIMARY KEY)",
            'CREATE TABLE tesopagotercerosvigant_retenciones (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_retencion VARCHAR(10) NOT NULL, id_egreso INT(11) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE pptoretencionotrosegresos (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(100) DEFAULT NULL, idrecibo DOUBLE DEFAULT NULL, valor DOUBLE DEFAULT NULL, vigencia VARCHAR(4) DEFAULT NULL, tipo VARCHAR(20) DEFAULT NULL, fuente VARCHAR(50) DEFAULT NULL, productoservicio VARCHAR(30) DEFAULT NULL, seccion_presupuestal VARCHAR(3) DEFAULT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(3) DEFAULT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE tesomediodepago (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(4) NOT NULL, is_tercero TINYINT(1) DEFAULT 0)',
            'CREATE TABLE tesoingresos_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE conceptoscontables_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(1) NOT NULL, cuenta VARCHAR(20) NOT NULL, cc VARCHAR(4) NOT NULL, debito VARCHAR(1) NOT NULL, credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL, fechainicial DATE NOT NULL, asociado_a VARCHAR(20) NOT NULL, destino_compra VARCHAR(20) NOT NULL)',
            'CREATE TABLE tesoparametros (cuentapuente VARCHAR(20) NOT NULL, cuentacaja VARCHAR(20) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL)',
            'CREATE TABLE centrocosto (id_cc VARCHAR(4) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, razonsocial VARCHAR(200) NOT NULL DEFAULT '', nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, tipo VARCHAR(20) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(40) NOT NULL, tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(20) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            "INSERT INTO tesoparametros VALUES ('', '110505')",
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final, tipo) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2020-01-01', '2025')",
            "INSERT INTO usuarios VALUES ('jdoe')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S'), ('02', 'SALUD', 'S', 'S'), ('03', 'CERRADO', 'N', 'S'), ('04', 'DE OTRA', 'S', 'N')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('801', 'BANCOLOMBIA'), ('900', 'DIAN')",
            "INSERT INTO cuentasnicsp VALUES ('110505', 'CAJA', 'Auxiliar'), ('111005014', 'CORRIENTE AGRARIO', 'Auxiliar'), ('111006', 'AHORROS', 'Auxiliar'), ('243601', 'RETEFUENTE', 'Auxiliar'), ('243613', 'HONORARIOS', 'Auxiliar'), ('290580', 'SOBRETASA', 'Auxiliar'), ('480101', 'SIN SITUACION', 'Auxiliar'), ('240701', 'ESTAMPILLA A', 'Auxiliar'), ('240702', 'ESTAMPILLA B', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005014', '800', '123-45', 'Corriente', 'S', ''), ('111006', '801', '678-90', 'Ahorros', 'S', ''), ('111007', '800', '000-00', 'Corriente', 'N', '')",
            "INSERT INTO tesomediodepago VALUES (1, 'SIN SITUACION DE FONDOS', '480101', '900', 'S'), (2, 'INACTIVO', '480102', '900', 'N')",
            "INSERT INTO tesoingresos VALUES ('80', 'SOBRETASA AMBIENTAL', 'S', '1', 0), ('81', 'PROPIO', 'S', '', 0), ('82', 'DE TERCEROS', 'S', '', 1), ('83', 'INACTIVO', 'N', '1', 1)",
            "INSERT INTO tesoingresos_det (codigo, concepto, vigencia) VALUES ('80', 'VIEJ', '2024'), ('80', 'C1', '2026'), ('80', 'C2', '2026'), ('80', 'SINC', '2026')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->seedBankFunds($con, ['111005014', '111006']);
        $this->defineWithholding($con, 13, '01', 'RETEFUENTE', [['income' => 'R1']]);
        $this->defineWithholding($con, 20, '13', 'HONORARIOS', [['income' => 'R13']]);
        $this->defineWithholding($con, 7, '07', 'ESTAMPILLA', [['income' => 'E1', 'percentage' => 60], ['income' => 'E2', 'percentage' => 40]]);
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo) VALUES ('1.1.01'), ('1.1.02')");
        $this->defineWithholding($con, 5, '05', 'ESTAMPILLA PROPIA', [
            ['income' => 'R1', 'causation' => 'P1', 'percentage' => 60, 'account' => '1.1.01', 'source' => '1.2.1'],
            ['income' => 'R1', 'causation' => 'P1', 'percentage' => 40, 'account' => '1.1.02', 'source' => '1.2.3'],
        ], thirdParties: '0');
        $con->query("UPDATE tesoretenciones_det_presu SET cuenta_clasificadora = '82130' WHERE cuentapres = '1.1.02'");
        $this->defineWithholding($con, 8, '08', 'PROPIA', [['income' => 'R1']], thirdParties: '');
        $this->defineWithholding($con, 9, '09', 'INACTIVA', [['income' => 'R1']], status: 'N');
        foreach (['01', '02'] as $costCenter) {
            $this->withholdingAccount($con, 'RI', 'R1', '243601', false, costCenter: $costCenter);
            $this->withholdingAccount($con, 'RI', 'R13', '243613', false, costCenter: $costCenter);
            $this->withholdingAccount($con, 'RI', 'E1', '240701', false, costCenter: $costCenter);
            $this->withholdingAccount($con, 'RI', 'E2', '240702', false, costCenter: $costCenter);
            $this->withholdingAccount($con, 'C', 'C1', '290579', false, costCenter: $costCenter);
            $this->withholdingAccount($con, 'C', 'C2', '130580', true, costCenter: $costCenter);
            $this->withholdingAccount($con, 'C', 'C2', '290580', false, costCenter: $costCenter);
        }

        return $con;
    }

    /**
     * Lo que envía la pantalla: por defecto, la retención 01 por 1.000 con una transferencia.
     *
     * @param  array<string, mixed>  $changes  lineas y retenciones, como listas
     * @return array<string, string>
     */
    private function input(array $changes = []): array
    {
        $input = [...[
            'fecha' => '2026-03-10', 'concepto' => 'Pago de retenciones', 'tercero' => '900',
            'modo' => 'CSF', 'forma' => 'transferencia', 'cuenta' => '111006', 'documento' => 'TR-9', 'medio' => '',
            'resolucion' => '', 'fecha_resolucion' => '',
            'lineas' => [['tipo' => 'R', 'codigo' => '01', 'cc' => '01', 'valor' => 1000]],
            'retenciones' => [],
        ], ...$changes];

        return array_map(static fn (mixed $value): string => is_array($value) ? (string) json_encode($value) : (string) $value, $input);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function disbursement(mysqli $con, array $changes = []): EgresoNoPresupuestal
    {
        return EgresoNoPresupuestal::fromInput($this->input($changes), new EgresoNoPresupuestalCatalog($con));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function create(mysqli $con, array $changes = [], string $file = ''): int
    {
        return $this->recorder($con)->create($this->disbursement($con, $changes), $this->guard($con), $this->context(), $file);
    }

    private function recorder(mysqli $con): EgresoNoPresupuestalRecorder
    {
        return new EgresoNoPresupuestalRecorder($con, new EgresoNoPresupuestalCatalog($con), new SaldoContable($this->throwawayConnection()));
    }

    private function repository(mysqli $con): EgresoNoPresupuestalRepository
    {
        return new EgresoNoPresupuestalRepository($this->throwawayConnection(), new LegacyNames($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 144, 5, '10.0.0.1', '2026-12-25 10:00:00');
    }

    /**
     * cuenta, centro de costo, débito y crédito de cada línea del comprobante.
     *
     * @return list<list<string>>
     */
    private function voucher(mysqli $con): array
    {
        return $this->rows($con, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
