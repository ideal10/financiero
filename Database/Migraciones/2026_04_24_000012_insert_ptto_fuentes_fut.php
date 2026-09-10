<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $codigos = [
            [
                "codigo"=>"0",
                "nombre"=>"NO APLICA",
                "aplica"=>0,
            ],
            [
                "codigo"=>"280",
                "nombre"=>"SGP APSB SALDOS NO EJECUTADOS VIGENCIAS ANTERIORES",
                "aplica"=>1,
                "detalle"=>[
                    ["id"=>219]
                ],
            ],
            [
                "codigo"=>"290",
                "nombre"=>"SGP APSB ONCE DOCEAVAS VIGENCIA ACTUAL MAS ULTIMA DOCEAVA VIGENCIA",
                "aplica"=>1,
                "detalle"=>[
                    ["id"=>88]
                ],
            ],
            [
                "codigo"=>"300",
                "nombre"=>"SGP APSB RENDIMIENTOS FINANCIEROS",
                "aplica"=>1,
                "detalle"=>[
                    ["id"=>136]
                ],
            ],
        ];

        foreach ($codigos as $codigo) {
            $sql = "INSERT INTO ptto_fuentes_fut (codigo,nombre,aplica) VALUES(?,?,?)";
            $id = $this->con->insert($sql,[$codigo['codigo'],$codigo['nombre'],$codigo['aplica']]);
            $detalle = $codigo['detalle'];

            foreach ($detalle as $det) {
                $sql = "INSERT INTO ptto_fuentes_fut_det(cuipo,fuente_id) VALUES(?,?)";
                $this->con->insert($sql,[$det['id'],$id]);
            }
        }
    }

    public function down(){
        $this->con->update("TRUNCATE TABLE ptto_fuentes_fut_det",[]);
        $this->con->update("TRUNCATE TABLE ptto_fuentes_fut",[]);
    }
};
?>