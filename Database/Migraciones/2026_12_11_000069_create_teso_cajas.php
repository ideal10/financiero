<?php
/**
 * teso_cajas: the treasury's cash boxes, each with the accounting account a
 * payment collected in it is debited to. Parametrización > Parámetros
 * Tesorería lists them and the Recibo de caja picks one when the money is collected in cash.
 * Boxes are deactivated, never deleted, so old receipts keep their name.
 *
 * The primary box's account is also written to tesoparametros.cuentacaja,
 * which the legacy screens keep reading. The table starts with the account
 * tesoparametros has now, as "Caja principal".
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS teso_cajas (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                cuenta VARCHAR(30) NOT NULL,
                principal TINYINT(1) NOT NULL DEFAULT 0,
                estado ENUM('S','N') NOT NULL DEFAULT 'S'
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
        $this->con->update(
            "INSERT INTO teso_cajas (nombre, cuenta, principal, estado)
             SELECT 'Caja principal', cuentacaja, 1, 'S' FROM tesoparametros
              WHERE cuentacaja <> '' AND NOT EXISTS (SELECT 1 FROM teso_cajas)
              ORDER BY estado = 'S' DESC, id
              LIMIT 1",
            []
        );
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS teso_cajas", []);
    }
};
