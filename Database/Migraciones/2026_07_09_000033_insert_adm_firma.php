<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $registros = [
            [22, "Pago recaudo a terceros", "4", "1", "2026-01-10"]
        ];

        $values = [];
        $params = [];
        
        foreach($registros as $registro){
            $values[] = "(?,?,?,?,?)";
            $params = array_merge($params, $registro);
        }
        
        $sql = "INSERT IGNORE INTO adm_firma (id, nombre, modulo_id, estado, fecha) VALUES " . implode(",", $values);
        $this->con->insert($sql, $params);
    }


    public function down(){
        $this->con->delete("DELETE FROM adm_firma WHERE id IN (22)");
    }
};
?>