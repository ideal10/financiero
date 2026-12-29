<?php
/**
 * El detalle del formato 1001 de parafiscales tenía como llave la exógena, el
 * egreso y el tipo: de cada egreso de nómina solo se guardaba una línea y las
 * demás (salud, pensión, caja, ICBF…) se perdían. Pasa a tener un `id`, como ya
 * lo tienen algunas entidades. Las líneas guardadas no cambian; las que se
 * perdieron se recuperan generando el formato otra vez.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'exogena_det_1001_2276';

    public function up(){
        if (! $this->schema->tableExists(self::TABLE) || $this->schema->columnExists(self::TABLE, 'id')) {
            return;
        }
        $this->con->update(
            'ALTER TABLE '.self::TABLE.' DROP PRIMARY KEY, ADD COLUMN id INT NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (id), ADD KEY exogena_det_1001_2276_id_exo_index (id_exo)',
            []
        );
    }

    /** No se deshace: con la llave anterior no caben las líneas guardadas. */
    public function down(){}
};
