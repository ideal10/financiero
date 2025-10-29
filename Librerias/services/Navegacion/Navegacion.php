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
        private $arrOpcion;
        private $intIdModulo;
        private $intIdMenu;
        private $intIdSeccion;

        public function __construct($con){
            $this->con = $con;
        }

        public function setModulos(array $arrModulos){
            $this->arrModulos = $arrModulos;
        }

        public function getModulos(array $arrModulos){
            return $this->arrModulos;
        }

        public function update(){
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

                if(isset($modulo['menu'])){
                    $this->updateMenu($modulo);
                }
            }
        }

        private function updateMenu(array $data){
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
                if(isset($menu['secciones'])){
                    $this->updateSeccion($this->arrModulo['id'],$menu);
                }
            }
        }

        private function updateSeccion($intIdModulo,array $data){
            $this->intIdModulo = $intIdModulo;
            $this->arrSeccion = $data['secciones'];
            $this->arrMenu = $data;

            foreach ($this->arrSeccion as $seccion) {
                $sql = "SELECT * FROM opciones 
                WHERE nom_opcion = '{$seccion['nombre']}' AND modulo = {$this->intIdModulo} AND tipo = 2";
                $request = $this->con->select($sql);
                $id = $request['id_opcion'];

                if(!empty($request)){
                    $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,tipo=? 
                    WHERE menu_principal = {$this->arrMenu['id']} AND nom_opcion = '{$seccion['nombre']}' AND modulo = $this->intIdModulo";
                    $this->con->update($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $this->intIdModulo,
                        $this->arrMenu['id'],
                        2
                    ]);
                }else{
                    $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,menu_principal,tipo) VALUES(?,?,?,?,?,?)";
                    $id = $this->con->insert($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $this->intIdModulo,
                        $this->arrMenu['id'],
                        2
                    ]);
                }

                $seccion['id'] = $id;
                if(isset($seccion['opciones'])){
                    $this->updateOpcion($this->intIdModulo,$this->arrMenu['id'],$seccion);
                }
            }
        }

        private function updateOpcion($intIdModulo,$intIdMenu,array $data){
            $this->intIdModulo = $intIdModulo;
            $this->intIdMenu = $intIdMenu;
            $this->arrOpcion = $data['opciones'];
            $this->arrSeccion = $data;
            foreach ($this->arrOpcion as $opcion) {
                $sql = "SELECT * FROM opciones 
                WHERE nom_opcion = '{$opcion['nombre']}' AND modulo = {$this->intIdModulo}";
                $request = $this->con->select($sql);
                if(!empty($request)){
                    $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,orden_sub_menu=?,ruta_opcion=?,comando=?,tipo=?
                    WHERE menu_principal = $this->intIdMenu AND modulo = $this->intIdModulo";
                    $this->con->update($sql,[
                        $opcion['nombre'],
                        $opcion['orden'],
                        $opcion['estado'],
                        $this->intIdModulo,
                        $this->intIdMenu,
                        $this->arrSeccion['id'],
                        $opcion['ruta'],
                        $opcion['comando'],
                        1
                    ]);
                }else{
                    $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,niv_opcion,orden_sub_menu,ruta_opcion,comando,tipo) VALUES(?,?,?,?,?,?,?,?,?)";
                    $this->con->insert($sql,[
                        $opcion['nombre'],
                        $opcion['orden'],
                        $opcion['estado'],
                        $this->intIdModulo,
                        $this->intIdMenu,
                        $this->arrSeccion['id'],
                        $opcion['ruta'],
                        $opcion['comando'],
                        1
                    ]);
                }
            }
        }
    }
?>