<?php
/**
 * El índice de `tesosinrecaudos.id_comp` era único, y una liquidación sin
 * causación contable guarda 0 ahí: después de la primera, no se podía guardar
 * ninguna otra liquidación de ingresos internos. Queda como índice normal.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesosinrecaudos
            DROP INDEX IF EXISTS id_comp,
            ADD INDEX id_comp (id_comp)", []);
    }

    // No se vuelve único: fallaría en cuanto haya dos liquidaciones sin causación.
    public function down(){}
};
