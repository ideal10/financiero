<?php 
    class Menu{
        private $arrModulo;
        private $arrMenu;
        private $con;

        public function __construct($con){
            $this->con = $con;
        }

        /* public function sortModulos(array $data){
            $this->arrModulos = $data;
            foreach ($this->arrModulos as $modulo) {
                $sql = "UPDATE modulos SET orden = ? WHERE id_modulo = {$modulo['id']}";
                $this->con->update($sql,[$modulo['orden']]);
            }
        } */

        public function updateMenu(array $data,$seccion=false,$opcion=false){
            $this->arrMenu = $data['menu'];
            $this->arrModulo = $data;
            $excepciones = ["id_nivel","secciones"];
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

                $strColumnas = implode("=?,",$arrColumnas)."=?";
                $sql = "SELECT * FROM niveles 
                WHERE (id_nivel = {$menu['id_nivel']} AND id_modulo = {$this->arrModulo['id']}) 
                OR (nombre = '{$menu['nombre']}' AND id_modulo = {$this->arrModulo['id']})";
                $request = $this->con->select($sql);

                if(!empty($request)){
                    array_push($arrValores,$this->arrModulo['id']);
                    $sql = "UPDATE niveles SET $strColumnas,id_modulo =? WHERE id_nivel = {$menu['id_nivel']}";
                    $this->con->update($sql,$arrValores);
                }
            }
        }
    }
?>