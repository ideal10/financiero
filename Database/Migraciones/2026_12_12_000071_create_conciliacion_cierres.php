<?php
/**
 * conciliacion_cierres: the bank reconciliations closed on Contabilidad ›
 * Procesos › Conciliación bancaria, one per account and the dates the screen
 * reconciled. While a closure covers part of a period, the screen does not
 * save its reconciliation or change its bank statements. Who closed it and
 * when is kept here and in the audit log (auditoria, action 'cerrar').
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS conciliacion_cierres (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                cuenta VARCHAR(20) NOT NULL,
                periodo1 DATE NOT NULL,
                periodo2 DATE NOT NULL,
                extractobanc DOUBLE NOT NULL,
                extractocalc DOUBLE NOT NULL,
                cedula VARCHAR(20) NOT NULL,
                usuario VARCHAR(100) NOT NULL,
                fecha DATETIME NOT NULL,
                UNIQUE KEY conciliacion_cierres_periodo (cuenta, periodo1, periodo2)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS conciliacion_cierres", []);
    }
};
