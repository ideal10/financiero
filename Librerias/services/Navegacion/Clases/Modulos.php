<?php 
    class Modulos{
        private $arrModulos;
        private $menu;
        private $con;

        public function __construct($con){
            $this->con = $con;
            $this->menu = new Menu($this->con);
        }

        public function sortModulos(array $data){
            $this->arrModulos = $data;
            foreach ($this->arrModulos as $modulo) {
                $sql = "UPDATE modulos SET orden = ? WHERE id_modulo = {$modulo['id']}";
                $this->con->update($sql,[$modulo['orden']]);
            }
        }

        public function updateModulos(array $data,$menu=false,$seccion=false,$opcion=false){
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
                $sql = "SELECT * FROM modulos WHERE id_modulo = {$modulo['id']} OR nombre = {$modulo['nombre']}";
                $request = $this->con->select($sql);
                
                if(!empty($request)){
                    $sql = "UPDATE modulos SET $strColumnas WHERE id_modulo = {$modulo['id']}";
                    $this->con->update($sql,$arrValores);
                    
                    if($menu && isset($modulo['menu'])){
                        $this->menu->updateMenu($modulo,$seccion,$opcion);
                    }
                }
            }
        }
    }
?>