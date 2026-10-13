    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $modulos = $this->con->select_all("SELECT * FROM modulos WHERE estado = 1");
        $niveles = $this->con->select_all("SELECT * FROM niveles WHERE estado = 1");
        $secciones = $this->con->select_all("SELECT * FROM opciones WHERE estado = 1 AND tipo = 2");
        $opciones = $this->con->select_all("SELECT * FROM opciones WHERE estado = 1 AND tipo = 1");
        
        $duplicados = [];
        foreach($modulos as $d){
            $key = $d["nombre"];
            if(isset($duplicados[$key])){
                $this->con->delete("DELETE FROM modulos WHERE id = " . $d["id"]);
            } else {
                $duplicados[$key] = true;
            }
        }

        $duplicados = [];
        foreach($niveles as $d){
            $key = $d["nombre"] . "_" . $d["id_modulo"];
            if(isset($duplicados[$key])){
                $this->con->delete("DELETE FROM niveles WHERE id = " . $d["id"]);
            } else {
                $duplicados[$key] = true;
            }
        }

        $duplicados = [];
        foreach($secciones as $d){
            $key = $d["nom_opcion"] . "_" . $d["niv_opcion"] . "_" . $d["modulo"] . "_" . $d["tipo"];
            if(isset($duplicados[$key])){
                $this->con->delete("DELETE FROM opciones WHERE id_opcion = " . $d["id_opcion"] . " AND tipo = 2");
            } else {
                $duplicados[$key] = true;
            }
        }

        $duplicados = [];
        foreach($opciones as $d){
            $key = $d["nom_opcion"] . "_" . $d["niv_opcion"] . "_" . $d["modulo"] . "_" . $d["tipo"];
            if(isset($duplicados[$key])){
                $this->con->delete("DELETE FROM opciones WHERE id_opcion = " . $d["id_opcion"] . " AND tipo = 1");
            } else {
                $duplicados[$key] = true;
            }
        }
    }

    public function down(){}
};
?>