<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ccp_contratos_gobernacion (
        id INT NOT NULL AUTO_INCREMENT, 
        codigo varchar(10) NOT NULL, 
        nombre varchar(200) NOT NULL ,
        PRIMARY KEY (id))";
        $this->con->update($sql,[]);

        $datos = [
            [
                "codigo"=>"00",
                "nombre"=>"NO APLICA."
            ],
            [
                "codigo"=>48,
                "nombre"=>"PRESTACION SERVICIOS DIRECTOS SALUD CPS LABORATORIO PERSONA NATURAL SIN RETHUS."
            ],
            [
                "codigo"=>49,
                "nombre"=>"PRESTACION SERVICIOS PERSONAS NATURALES CPS."
            ],
            [
                "codigo"=>50,
                "nombre"=>"PRESTACION SERVICIOS PERSONAS NATURALES NO CPS."
            ],
            [
                "codigo"=>51,
                "nombre"=>"PRESTACIONES DE SERVICIOS EDUCATIVOS MUNICIPIO CERTIFICADO."
            ],
            [
                "codigo"=>52,
                "nombre"=>"PRESTACION SERVICIOS PERSONAS JURIDICAS."
            ],
            [
                "codigo"=>53,
                "nombre"=>"PRESTACION SERVICIOS DE TALENTO HUMANO PERSONAS NATURALES NO CPS."
            ],
            [
                "codigo"=>54,
                "nombre"=>"PRESTACION SERVICIOS TALENTO HUMANO PERSONAS NATURALES CPS QUE AGREMIEN PERSONAL DE SALUD."
            ],
            [
                "codigo"=>55,
                "nombre"=>"ARRENDAMIENTOS PERSONAS NATURALES."
            ],
            [
                "codigo"=>56,
                "nombre"=>"ARRENDAMIENTO PERSONAS NATURALES."
            ],
            [
                "codigo"=>57,
                "nombre"=>"COMPRA DE PREDIOS."
            ],
            [
                "codigo"=>58,
                "nombre"=>"CONSULTORIA PERSONA NATURAL."
            ],
            [
                "codigo"=>59,
                "nombre"=>"CONSULTORIA PERSONA JURIDICA."
            ],
            [
                "codigo"=>60,
                "nombre"=>"INTERVENTORIA PERSONA NATURAL."
            ],
            [
                "codigo"=>61,
                "nombre"=>"INTERVENTORIA PERSONA JURIDICA."
            ],
            [
                "codigo"=>62,
                "nombre"=>"OBRA PERSONA NATURAL."
            ],
            [
                "codigo"=>63,
                "nombre"=>"OBRA PERSONA JURIDICA."
            ],
            [
                "codigo"=>64,
                "nombre"=>"SEGUROS EN GENERAL."
            ],
            [
                "codigo"=>65,
                "nombre"=>"OTROS SUMINISTROS."
            ],
        ];

        foreach($datos as $d){
            $sql = "INSERT INTO ccp_contratos_gobernacion(codigo,nombre) VALUES(?,?)";
            $this->con->insert($sql,[$d["codigo"],$d["nombre"]]);
        }
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccp_contratos_gobernacion",[]);
    }
};
?>