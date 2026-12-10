<?php
/**
 * tesoegresos_banco.tipo_nu holds the payment method a disbursement was
 * changed to ('cheque' or 'transferencia'), like tipo_ant, but was created
 * as int(11): MariaDB stored every change as 0 (or refused the row under a
 * strict sql_mode). It becomes varchar(40) like tipo_ant, and the rows saved
 * as 0 take the method the disbursement has now, which is the one it was
 * changed to, since a disbursement only gets one bank change.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesoegresos_banco MODIFY tipo_nu VARCHAR(40) NOT NULL DEFAULT ''", []);
        $this->con->update(
            "UPDATE tesoegresos_banco AS b
               INNER JOIN tesoegresos AS e ON e.id_egreso = b.id_egreso AND e.tipo_mov = '201'
                 SET b.tipo_nu = e.pago
               WHERE b.tipo_nu IN ('0', '')",
            []
        );
    }

    public function down(){
        $this->con->update("UPDATE tesoegresos_banco SET tipo_nu = '0'", []);
        $this->con->update("ALTER TABLE tesoegresos_banco MODIFY tipo_nu INT(11) NOT NULL", []);
    }
};
?>
