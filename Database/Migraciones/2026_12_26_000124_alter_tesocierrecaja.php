<?php
/**
 * Los cierres de caja ganan su propio número, quién los hizo y una observación.
 *
 * - `id_cierre`: antes la llave era (día, estado) y el número que mostraba la
 *   pantalla era cuántos cierres había más uno, sin guardarse. Los que ya están
 *   se numeran por día. Con la llave vieja, un mismo día no se podía anular dos veces;
 * - `dia_cerrado`: el día, solo si el cierre está activo. Es única, y así la base
 *   impide dos cierres activos del mismo día;
 * - el detalle se une por `id_cierre` y no por la fecha. El que no tiene cierre
 *   queda en 0, como estaba: sin cierre que lo muestre.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const HEADER = 'tesocierrecaja';

    private const DETAIL = 'tesocierrecajadetalle';

    public function up(){
        if (!$this->schema->columnExists(self::HEADER, 'id_cierre')) {
            $primary = $this->schema->indexExists(self::HEADER, 'PRIMARY') ? 'DROP PRIMARY KEY, ' : '';
            $this->con->update('ALTER TABLE '.self::HEADER." {$primary}ADD COLUMN id_cierre INT NOT NULL AUTO_INCREMENT PRIMARY KEY", []);
        }
        $this->schema->addColumnIfNotExists(self::HEADER, 'usuario', "VARCHAR(20) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists(self::HEADER, 'observacion', "VARCHAR(500) NOT NULL DEFAULT ''");
        if (!$this->schema->columnExists(self::HEADER, 'dia_cerrado')) {
            $this->con->update('ALTER TABLE '.self::HEADER." ADD COLUMN dia_cerrado DATE AS (IF(estado = 'S', fechacierre, NULL)) STORED, ADD UNIQUE KEY uk_dia_cerrado (dia_cerrado), ADD INDEX idx_fechacierre (fechacierre)", []);
        }

        if (!$this->schema->columnExists(self::DETAIL, 'id_cierre')) {
            $primary = $this->schema->indexExists(self::DETAIL, 'PRIMARY') ? 'DROP PRIMARY KEY, ' : '';
            $this->con->update('ALTER TABLE '.self::DETAIL." {$primary}ADD COLUMN id_cierre INT NOT NULL DEFAULT 0, ADD PRIMARY KEY (id_cierre, fecha, ingreso)", []);
        }
        // Solo los de antes: los nuevos se guardan ya con su número.
        $this->con->update('UPDATE '.self::DETAIL.' d INNER JOIN '.self::HEADER." c ON c.dia_cerrado = d.fecha SET d.id_cierre = c.id_cierre WHERE d.id_cierre = 0 AND NOT EXISTS (SELECT 1 FROM (SELECT DISTINCT id_cierre FROM ".self::DETAIL.') x WHERE x.id_cierre = c.id_cierre)', []);
    }

    /** No se devuelve: la llave anterior no admite dos cierres anulados del mismo día. */
    public function down(){}
};
