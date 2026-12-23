<?php
/**
 * Los valores de `teso_devolucion_comision` eran FLOAT, que solo guarda unas
 * siete cifras: una devolución de 1.234.567,89 se leía como 1.234.570. Pasan
 * a DOUBLE, como los de las demás tablas de tesorería, redondeados a
 * centavos, para que coincidan con su comprobante.
 *
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE teso_devolucion_comision MODIFY valor_obligacion DOUBLE NOT NULL, MODIFY valor_devolucion DOUBLE NOT NULL", []);
        $this->con->update("UPDATE teso_devolucion_comision SET valor_obligacion = ROUND(valor_obligacion, 2), valor_devolucion = ROUND(valor_devolucion, 2)", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE teso_devolucion_comision MODIFY valor_obligacion FLOAT NOT NULL, MODIFY valor_devolucion FLOAT NOT NULL", []);
    }
};
