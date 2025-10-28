<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL.'/Librerias/services/Navegacion/Utiles/Variables.php';

    class Navegacion{
        private $modulo;
        private $arrModulos;
        private $arrModulo;
        private $arrMenu;
        private $arrSeccion;
        private $intId;

        public function __construct($con){
            $this->con = $con;
        }

        public function setModulos(array $arrModulos){
            $this->arrModulos = $arrModulos;
        }

        public function getModulos(array $arrModulos){
            return $this->arrModulos;
        }

        public function update($menu=false,$seccion=false,$opcion=false){
            $this->updateModulos($this->arrModulos,$menu,$seccion,$opcion);
        }

        private function updateModulos(array $data,$menu=false,$seccion=false,$opcion=false){
            $this->arrModulos = $data;
            $excepciones = ["id","menu"];
            foreach ($this->arrModulos as $modulo) {
                $arrKeys = array_keys($modulo);
                $arrColumnas = [];
                $arrValores = [];

                foreach ($arrKeys as $key) {
                    if(isset($modulo[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$modulo[$key]);
                    }
                }

                $strColumnas = implode("=?,",$arrColumnas)."=?";
                $sql = "SELECT * FROM modulos WHERE id_modulo = {$modulo['id']} OR nombre = '{$modulo['nombre']}'";
                $request = $this->con->select($sql);
                
                if(!empty($request)){
                    $sql = "UPDATE modulos SET $strColumnas WHERE id_modulo = {$modulo['id']}";
                    $this->con->update($sql,$arrValores);
                }

                if($menu && isset($modulo['menu'])){
                    $this->updateMenu($modulo,$seccion,$opcion);
                }
            }
        }

        private function updateMenu(array $data,$seccion=false,$opcion=false){
            $this->arrMenu = $data['menu'];
            $this->arrModulo = $data;
            $excepciones = ["id","secciones"];
            foreach ($this->arrMenu as $menu) {
                $arrKeys = array_keys($menu);
                $arrColumnas = [];
                $arrValores = [];

                foreach ($arrKeys as $key) {
                    if(isset($menu[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$menu[$key]);
                    }
                }

                array_push($arrValores,$this->arrModulo['id']);
                $sql = "SELECT * FROM niveles 
                WHERE nombre = '{$menu['nombre']}' AND id_modulo = {$this->arrModulo['id']}";
                $request = $this->con->select($sql);
                $id = $request['id_nivel'];
                
                if(!empty($request)){
                    $strColumnas = implode("=?,",$arrColumnas)."=?";
                    $sql = "UPDATE niveles SET $strColumnas,id_modulo =? WHERE nombre = '{$menu['nombre']}' AND id_modulo = {$this->arrModulo['id']}";
                    $this->con->update($sql,$arrValores);
                }else{
                    $strColumnas = implode(",",$arrColumnas).",id_modulo";
                    $strValores = implode(",",array_fill(0,count($arrColumnas),"?")).",?";
                    $sql = "INSERT INTO niveles ($strColumnas) VALUES($strValores)";
                    $id = $this->con->insert($sql,$arrValores);
                    $this->con->update("UPDATE niveles SET id_nivel = ? WHERE id = $id",[$id]);
                }
                $menu['id'] = $id;

                if($seccion && isset($menu['secciones'])){
                    $this->updateSeccion($this->arrModulo['id'],$menu,$opcion);
                }
            }
        }

        private function updateSeccion($intId,array $data,$opcion=false){
            $this->intId = $intId;
            $this->arrSeccion = $data['secciones'];
            $this->arrMenu = $data;
            $excepciones = ["id","opciones"];

            foreach ($this->arrSeccion as $seccion) {
                $sql = "SELECT * FROM niveles 
                WHERE nombre = '{$seccion['nombre']}' AND id_modulo = {$this->arrMenu['id']}";
                $request = $this->con->select($sql);
                
                if(!empty($request)){
                    $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,tipo=? 
                    WHERE menu_principal = $this->arrMenu['id'] AND nom_opcion = '{$seccion['nombre']}' AND modulo = $this->intId";
                    $this->con->insert($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $this->intId,
                        $this->arrMenu['id'],
                        2
                    ]);
                }else{
                    $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,menu_principal,tipo) VALUES(?,?,?,?,?,?)";
                    $this->con->insert($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $this->intId,
                        $this->arrMenu['id'],
                        2
                    ]);
                }

                /* if($seccion && isset($menu['secciones'])){
                    $this->updateSeccion($this->arrModulo['id'],$menu,$opcion);
                } */
            }
        }
    }
?>