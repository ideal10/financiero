<?php
/**
 * El recibo de caja puede recibir más o menos de lo liquidado y repartirse en varias cuentas
 * bancarias (Modules\Tesoreria\ReciboCaja\PagoRecibo):
 *
 * - tesoreciboscaja.ajuste_tipo: 'mayor', 'menor' o vacío si se recibió lo liquidado;
 * - ajuste_valor: la diferencia, siempre positiva;
 * - ajuste_ingreso: el ingreso (tesoingresos) del mayor valor, vacío si quedó como saldo a favor;
 * - ajuste_cuenta: la cuenta contable del menor valor o del saldo a favor;
 * - tesoreciboscaja_cuentas: las cuentas del recibo, solo si son más de una. La primera es
 *   también la de tesoreciboscaja.cuentabanco.
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('tesoreciboscaja', 'ajuste_tipo', "VARCHAR(5) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('tesoreciboscaja', 'ajuste_valor', 'DOUBLE NOT NULL DEFAULT 0');
        $this->schema->addColumnIfNotExists('tesoreciboscaja', 'ajuste_ingreso', "VARCHAR(5) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('tesoreciboscaja', 'ajuste_cuenta', "VARCHAR(30) NOT NULL DEFAULT ''");
        $this->con->update('CREATE TABLE IF NOT EXISTS tesoreciboscaja_cuentas (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            id_recibo INT NOT NULL,
            orden TINYINT NOT NULL,
            cuenta VARCHAR(30) NOT NULL,
            numero VARCHAR(50) NOT NULL,
            valor DOUBLE NOT NULL,
            UNIQUE KEY recibo_cuenta (id_recibo, cuenta),
            KEY cuenta (cuenta)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci', []);
    }

    /** Se quedan: dicen cómo se recibió el dinero de los recibos ya guardados. */
    public function down(){}
};
