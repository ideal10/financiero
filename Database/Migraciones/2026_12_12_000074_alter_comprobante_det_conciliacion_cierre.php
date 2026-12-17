<?php
/**
 * comprobante_det.conciliacion_cierre: the closed bank reconciliation
 * (conciliacion_cierres.id) a line was reconciled in, null while it is in
 * none. Closing the reconciliation on Contabilidad › Procesos › Conciliación
 * bancaria marks the bank account's lines of the vouchers reconciled in the
 * period and reopening clears them. Modules\Contabilidad\Comprobante\ComprobanteStore does
 * not change a voucher with a marked line.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE comprobante_det ADD COLUMN IF NOT EXISTS conciliacion_cierre INT(11) NULL DEFAULT NULL", []);
        $this->con->update("ALTER TABLE comprobante_det ADD INDEX IF NOT EXISTS comprobante_det_conciliacion_cierre (conciliacion_cierre)", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE comprobante_det DROP INDEX IF EXISTS comprobante_det_conciliacion_cierre", []);
        $this->con->update("ALTER TABLE comprobante_det DROP COLUMN IF EXISTS conciliacion_cierre", []);
    }
};
