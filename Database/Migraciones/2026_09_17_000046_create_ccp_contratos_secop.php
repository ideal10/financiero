<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ccp_contratos_secop (
        id INT NOT NULL AUTO_INCREMENT, 
        codigo tinyint NOT NULL, 
        nombre varchar(200) NOT NULL ,
        PRIMARY KEY (id))";
        $this->con->update($sql,[]);

        $datos = [
            [
                "codigo"=>1,
                "nombre"=>"SECOP I"
            ],
            [
                "codigo"=>2,
                "nombre"=>"SECOP II"
            ],
            [
                "codigo"=>3,
                "nombre"=>"TVEC"
            ],
            [
                "codigo"=>4,
                "nombre"=>"NO APLICA"
            ],
        ];

        foreach($datos as $d){
            $sql = "INSERT INTO ccp_contratos_secop(codigo,nombre) VALUES(?,?)";
            $this->con->insert($sql,[$d["codigo"],$d["nombre"]]);
        }
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccp_contratos_secop",[]);
    }
};
?>