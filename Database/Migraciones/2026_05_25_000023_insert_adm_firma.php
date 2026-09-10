<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $registros = [
            [19, "Estado de situacion financiera", "1", "1", "2026-01-10"],
            [20, "Estado de resultados", "1", "1", "2026-01-10"]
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
        $this->con->delete("DELETE FROM adm_firma WHERE id IN (19,20)");
    }
};
?>