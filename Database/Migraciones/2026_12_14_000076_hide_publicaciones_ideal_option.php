<?php
/**
 * Hides "Publicaciones Ideal", an option some databases still have under
 * Herramientas MIPG with no llave, so the menu sync (Variables.php) never
 * matched it. It opened plan-informacionbuscar.php, the retired publications
 * screen, now replaced by Procesos › Publicaciones. Only key-less options
 * are touched: the ones Variables.php owns keep its estado.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "UPDATE opciones SET estado = 0
            WHERE tipo = 1 AND (llave = '' OR llave IS NULL)
            AND ruta_opcion IN ('plan-informacionbuscar', 'plan-informacionbuscar.php')",
            []
        );
    }

    public function down(){}
};
