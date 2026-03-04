<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $request = $this->con->select("SELECT * FROM example_table WHERE name = ?",["prueba"]);
        if(empty($request)){
            $this->con->insert(
                "INSERT INTO example_table(name,status,created_at,updated_at) VALUES(?,?,now(),now())",
                ["prueba",1]
            );
        }
    }

    public function down(){
        $this->con->delete("DELETE FROM example_table WHERE name = ?",['prueba']);
    }
};
?>