<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $request = $this->con->select("SELECT * FROM tipo_comprobante WHERE codigo = ?",["43"]);
        if(empty($request)){
            $this->con->insert(
                "INSERT INTO tipo_comprobante(nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES
                (?,?,?,?,?,?),
                (?,?,?,?,?,?)",
                [
                    "RETENCIONES INDUSTRIA Y COMERCIO","S","43","S","1","1",
                    "Reversion RETENCIONES INDUSTRIA Y COMERCIO","S","2043","S","1","1"
                ]
            );
        }
    }

    public function down(){
        $this->con->delete("DELETE FROM tipo_comprobante WHERE codigo IN (?,?)",['43','2043']);
    }
};
?>