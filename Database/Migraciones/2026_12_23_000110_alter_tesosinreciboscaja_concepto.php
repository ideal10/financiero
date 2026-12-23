<?php
/**
 * El concepto propio de un recaudo de ingresos internos. Vacío: es el de su
 * liquidación (`tesosinrecaudos.concepto`), como en todos los anteriores.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesosinreciboscaja
            ADD COLUMN IF NOT EXISTS concepto VARCHAR(250) NOT NULL DEFAULT ''", []);
    }

    // No se quita: se perderían los conceptos que se cambiaron.
    public function down(){}
};
