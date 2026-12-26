<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRepository;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables the liquidation reversals read and
 * write, with the columns of the production ones, and the data every test
 * starts from: the user jdoe (free to change documents from 2026-01-01), the
 * third party 900 ANA PEREZ, the income codes 01 and 02, the deficit account
 * 311002 and the NICSP name of 111005.
 */
trait ReversionTables
{
    use ThrowawayDatabase;

    private function reversionDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        foreach ([
            'CREATE TABLE tesorecaudos (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo))',
            'CREATE TABLE tesorecaudos_det (id_det FLOAT NOT NULL AUTO_INCREMENT, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL, PRIMARY KEY (id_det))',
            "CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', medio_pago VARCHAR(3) NOT NULL DEFAULT '', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))",
            'CREATE TABLE tesosinrecaudos_det (id_det FLOAT NOT NULL AUTO_INCREMENT, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(40) NOT NULL, PRIMARY KEY (id_det))',
            "CREATE TABLE tesorecaudotransferencialiquidar (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, medio_pago INT(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))",
            'CREATE TABLE tesorecaudotransferencialiquidar_det (id_det FLOAT NOT NULL AUTO_INCREMENT, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL, cc VARCHAR(3) NOT NULL, PRIMARY KEY (id_det))',
            'CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(5) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01'), ('CUENTA_DEFICIT', '311002', NULL)",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO tesoingresos VALUES ('01', 'MATRICULAS'), ('02', 'CERTIFICADOS')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'CUENTA CORRIENTE', 'Auxiliar')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * A liquidation with its lines (01 for 600, 02 for 400) and its voucher:
     * debit 111005 for the total, credits 4101 and 4102, in cost center 01.
     */
    private function liquidation(mysqli $con, TipoLiquidacion $type, int $number, string $date = '2026-03-01', string $status = 'S', string $thirdParty = '900', string $concept = 'MATRICULAS MARZO'): void
    {
        $columns = match ($type) {
            TipoLiquidacion::OtrosTributos => 'id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado',
            default => 'id_recaudo, '.($type === TipoLiquidacion::RecaudoTransferencia ? 'idcomp' : 'id_comp').', fecha, vigencia, tercero, valortotal, concepto, estado',
        };
        Query::execute($con, "INSERT INTO {$type->table()} ({$columns}) VALUES (?, ?, ?, ?, ?, 1000, ?, ?)", [$number, $number + 500, $date, substr($date, 0, 4), $thirdParty, $concept, $status]);
        foreach ([['01', '600'], ['02', '400']] as [$code, $value]) {
            Query::execute($con, "INSERT INTO {$type->linesTable()} (id_recaudo, ingreso, valor, estado) VALUES (?, ?, ?, 'S')", [$number, $code, $value]);
        }
        $voucher = $type->voucherType();
        Query::execute($con, "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 1000, 1000, 0, '1')", [$number, $voucher, $date, $concept]);
        foreach ([['111005', 'Ingreso', '1000', '0'], ['4101', 'Matriculas', '0', '600'], ['4102', 'Certificados', '0', '400']] as [$account, $detail, $debit, $credit]) {
            Query::execute(
                $con,
                "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo) VALUES (?, ?, ?, '01', ?, ?, ?, '1', ?, ?, ?)",
                ["{$voucher} {$number}", $account, $thirdParty, $detail, $debit, $credit, substr($date, 0, 4), $voucher, $number],
            );
        }
    }

    /**
     * Un cobro de la liquidación, vigente salvo que se diga otro estado.
     */
    private function collection(mysqli $con, TipoLiquidacion $type, int $number, string $status = 'S', string $receiptType = '3'): void
    {
        $sql = $type === TipoLiquidacion::RecaudoTransferencia
            ? "INSERT INTO tesorecaudotransferencia (idcomp, fecha, estado) VALUES ({$number}, '2026-03-02', '{$status}')"
            : "INSERT INTO {$type->collections()['table']} (id_recaudo, tipo, estado) VALUES ({$number}, '{$receiptType}', '{$status}')";
        $con->query($sql);
    }

    private function auditContext(): AuditContext
    {
        return new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    private function repository(): ReversionRepository
    {
        return new ReversionRepository($this->throwawayConnection());
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
