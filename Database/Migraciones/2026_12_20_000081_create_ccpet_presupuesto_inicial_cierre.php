<?php
/** @var Mysql $con */
/*
 * El presupuesto inicial finalizado de una vigencia, amarrado al acto
 * administrativo que lo liquida (Modules\Presupuesto\PresupuestoInicial\
 * CierrePresupuestoInicial). Mientras exista la fila, las capturas de
 * ingresos, gastos e inversión de la vigencia no guardan. Se escribe en cada
 * base de la red; `base` dice cuál lo finalizó.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS ccpet_presupuesto_inicial_cierre (
                vigencia VARCHAR(4) NOT NULL PRIMARY KEY,
                id_acuerdo INT NOT NULL,
                acto VARCHAR(300) NOT NULL,
                base VARCHAR(100) NOT NULL,
                ingresos DOUBLE NOT NULL DEFAULT 0,
                gastos DOUBLE NOT NULL DEFAULT 0,
                usuario_id INT NOT NULL DEFAULT 0,
                fecha DATETIME NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccpet_presupuesto_inicial_cierre", []);
    }
};
?>
