<?php
/**
 * Cada fuente se relaciona una sola vez con cada cuenta bancaria (Tesorería >
 * Herramientas > Relación Fuente - Banco). Quita las repetidas, que decían lo
 * mismo, y la base impide que vuelvan. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'teso_banco_fuente';

    private const KEY = 'uk_fuente_banco';

    public function up(){
        if ($this->schema->indexExists(self::TABLE, self::KEY)) {
            return;
        }
        $this->con->update('DELETE r FROM '.self::TABLE.' r INNER JOIN '.self::TABLE.' p ON p.fuente = r.fuente AND p.banco = r.banco AND p.id < r.id', []);
        // La pantalla anterior calculaba el id; ahora lo pone la base.
        $this->con->update('ALTER TABLE '.self::TABLE.' MODIFY id INT(11) NOT NULL AUTO_INCREMENT, ADD UNIQUE KEY '.self::KEY.' (fuente, banco)', []);
    }

    /** No se borra: las repetidas no aportaban nada. */
    public function down(){}
};
