<?php
/** @var Mysql $con */
/*
 * Quien radica un documento sin dar su número de identificación
 * (Modules\Mipg\AtencionCiudadano). Varias bases ya tienen la tabla; en las
 * que faltaba, la pantalla vieja perdía el nombre sin avisar.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS planradicacionsindoc (
                numeror VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(300) DEFAULT NULL,
                direccion VARCHAR(500) DEFAULT NULL,
                email VARCHAR(200) DEFAULT NULL,
                telefono VARCHAR(50) DEFAULT NULL,
                celular VARCHAR(50) DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1
        ", []);
    }

    /* No se borra: donde la tabla ya existía, tiene datos. */
    public function down(){
    }
};
?>
